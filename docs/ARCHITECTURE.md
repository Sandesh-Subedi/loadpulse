# LoadPulse Architecture

Design decisions, the reasoning behind each, and what changes at scale.

## The shape

```
 driver app / ELD providers / simulator
        │  POST /api/v1/ingest/locations (batch, bearer device token)
        ▼
 ┌─────────────┐   validate + 202    ┌─────────────┐
 │  API (thin)  │ ──────────────────▶ │ Redis queue │
 └─────────────┘                     └──────┬──────┘
                                            │ ProcessLocationBatch
                                     ┌──────▼──────────────┐
                                     │ worker:              │
                                     │ LocationIngestService│
                                     └──┬───────┬───────┬───┘
                    history (append)    │       │       │  domain events
                 ┌──────────────────────▼─┐ ┌───▼────┐ ┌▼──────────────┐
                 │ MySQL location_events   │ │ Redis  │ │ listeners →   │
                 │ (dedup unique index,    │ │ hot    │ │ alerts table  │
                 │  (session,recorded_at)) │ │ store  │ │ (geofence,    │
                 └─────────────────────────┘ └────────┘ │ fraud, dark)  │
                                                        └───────────────┘
 scheduler: tracking:sweep-dark every 30s (index-only query)
 frontend: React + Leaflet, polls /dashboard/overview every 2s via nginx
```

## Decisions and why

### Ingest returns 202 and touches no database
The request path validates shape + auth, stamps `received_at`, queues, returns. Rationale: ingest availability is the product — pings lost during a DB incident are gone forever, while pings queued during one are just late. The queue also absorbs reconnect bursts (a truck uploading 3 hours of buffered pings).

### Redis queue now, Kafka later — and the trigger is written down
At demo/early scale (≤ ~5k events/s), Redis Streams/SQS-class queues give the same decoupling as Kafka with near-zero operational cost. Kafka earns its complexity when you need (a) multiple independent consumer groups replaying the same stream (fraud models, analytics, archival), or (b) sustained throughput beyond ~50k events/s. The producer/consumer seam already matches Kafka's shape, so the swap is contained.

### Two stores, one truth
- **MySQL `location_events`** — append-only source of truth. Immutable rows, `(tracking_session_id, recorded_at)` composite index for the dominant query ("trail for this load"), unique `(session, dedup_hash)` as the idempotency backstop.
- **Redis hot store** — latest position per truck, TTL'd, rebuildable. Dashboards and the overview API never scan history.
- **Denormalized `tracking_sessions.last_*`** — the dark sweep and load lists work off session rows alone; `(status, last_ping_at)` makes the sweep an index range scan.

### Dedup is layered, not clever
`sha1(truck|recorded_at|lat|lng)` computed in the DTO → batch-level in-memory check → `whereIn` lookup → `insertOrIgnore` against the unique index. Everything downstream assumes at-least-once delivery and stays idempotent (geofence transitions are state changes; a replayed ping can't re-fire an arrival).

### Out-of-order is normal, not an error
Devices buffer offline and upload late. `recorded_at` (device time) orders events; `received_at` measures pipeline lag. The hot store and session state only advance on strictly newer timestamps; older pings still land in history (backfill), and geofence evaluation runs over the chronological sequence — so an arrival that happened *while dark* is still recorded with the correct timestamp. That timestamp is detention money.

### Geofencing: hysteresis over precision
Circular fences + haversine is exact enough for 2.5 km stop radii. The hard problem is flapping — GPS jitter at a dock firing arrive/depart repeatedly — solved by requiring N consecutive agreeing pings (streak), state persisted per session between batches. Polygon fences would move this to PostGIS (`ST_Contains`, GiST index); the evaluator interface wouldn't change.

### Fraud: flag, don't block
Implied speed between consecutive accepted pings > threshold ⇒ `SuspiciousSpeedDetected` ⇒ alert with cooldown (one per session per 5 min — a spoofed device pings continuously; 300 alerts are noise). Real systems add corroboration (app GPS vs ELD position divergence — the classic double-brokering signal), OS mock-location flags, and route-snapping detection, feeding a per-session score rather than a binary.

### Gone dark: context-aware and honest
Sweep marks sessions dark after `TRACKING_DARK_AFTER_SECONDS` without a ping; the UI keeps showing the last known dot *with its age* — a stale dot beats a blank map. Recovery is detected in the ingest path (ping arrives for a dark session), and history backfills. Production would vary the threshold by geography (15 min in a city is odd; 45 min on I-80 in Wyoming is Tuesday).

### Polling, not WebSockets (deliberate)
A single-viewer demo gains nothing from Reverb except moving parts that can fail mid-interview. The 2s poll hits an endpoint served from session rows + Redis — cheap. Production path: Reverb private channels per load (`private-load.{id}`), channel auth enforcing tenancy, broadcasts throttled to ~1/3s per load, polling kept as the degraded fallback (the frontend hook already keeps last-good data and reports staleness).

### Monolith with one seam
Everything ships as one Laravel app deployed in four roles (api / worker / scheduler / simulator) — same image, different commands. That's the honest version of "modular monolith": the queue is the seam where ingest-processing would be extracted into a service when scale demands it, without a rewrite.

## What breaks at 10M trucks (and the plan)

Ordered by which bottleneck hits first:

1. **MySQL write throughput.** ~500k events/s is beyond any single master. Mitigations in order: threshold filtering (parked trucks — most of the fleet at any time — contribute almost nothing), larger batch inserts, then move `location_events` to a columnar/time-series store (ClickHouse or TimescaleDB: 10–20× compression, fast time-range scans) or shard by `truck_id`. The relational tables never get big; they stay put.
2. **Queue.** Kafka (managed), partitioned by `truck_id` to preserve per-truck ordering, consumer groups for processing / fraud / analytics / archival.
3. **Hot store.** Redis Cluster sharded by truck id; GEO sets per region if radius queries are needed.
4. **Read fan-out.** Dedicated WebSocket tier; CDN caching on polling endpoints (5s TTL) — broker TMS polling is the hidden read load.
5. **Retention.** Raw 30 days → 1-min downsample to 6 months → hourly + stop events to S3/Parquet (Athena-queryable for disputes) for 7 years.

## Security notes

Device tokens are scoped to one truck's ingest; dashboard reads would sit behind Sanctum + per-load policies (broker A must never see broker B's loads — enforced in policies/global scopes, not controllers). ELD webhooks get HMAC signature verification. Coordinates are validated at the edge; timestamps from the future are rejected in the DTO. Location history is PII-adjacent: encrypt at rest, audit reads, contractually-driven retention.
