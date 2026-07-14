# LoadPulse — Project Plan

A real-time freight load tracking system (a working, demo-able slice of what Trucker Tools builds), built on the Load Tracking Team's actual stack: **Laravel 11 + MySQL 8 + Redis 7** backend, **TypeScript + React** frontend, Docker Compose for one-command startup.

## 1. Goal

A professional, runnable application that demonstrates, live, in an interview:

1. GPS ping ingestion at volume (simulated fleet posting real HTTP requests to the API)
2. Validation, deduplication, and out-of-order handling
3. Hot current-location store (Redis) separated from history (MySQL)
4. Geofence arrival/departure detection with hysteresis (no flapping)
5. Fraud signal detection (impossible speed / teleporting)
6. Gone-dark detection and recovery
7. A live map dashboard with moving trucks, alerts feed, and history trails
8. Clean architecture: thin controllers, service layer, repository interfaces, queued jobs, domain events

## 2. Non-goals (and why — say these in the interview)

- **WebSockets (Reverb):** the dashboard polls every 2s. For a single-viewer demo, polling is simpler and has fewer failure modes; the production path (Reverb private channels) is documented in ARCHITECTURE.md.
- **Multi-tenancy auth on read endpoints:** ingest is token-authenticated per truck; dashboard reads are open for the demo. Policy-based tenancy is documented, not built.
- **Kafka / table partitioning:** wrong at this scale; the seams for both exist (queue between ingest and processing; time-indexed event table). Documented as the growth path.

Deliberate scope-cutting with documented rationale demonstrates more judgment than building everything badly.

## 3. Architecture (demo-scale)

```
simulator (artisan cmd, own container)
   │  HTTP POST /api/v1/ingest/locations  (batches, dupes, out-of-order, bursts)
   ▼
backend api (Laravel) ── 202 + dispatch job ──▶ Redis queue
                                                  │
                                        worker (queue:work)
                                                  │  LocationIngestService
                              ┌───────────────────┼───────────────────┐
                              ▼                   ▼                   ▼
                       MySQL history        Redis hot store     Domain events →
                       (location_events)    (latest per truck)  geofence/fraud/alerts
scheduler (schedule:work) ─▶ gone-dark sweep every minute
frontend (React+Leaflet behind nginx) ─▶ polls dashboard API every 2s
```

## 4. Data model

`companies` (broker/carrier) → `trucks` (with device api_token) → `loads` (pickup/delivery geofences, windows) → `tracking_sessions` (status: active/dark/completed; denormalized last position) → `location_events` (append-only history, dedup hash, indexed `(session, recorded_at)`) → `alerts` (geofence_arrival, geofence_departure, gone_dark, fraud_signal, recovered).

## 5. Simulated fleet (what makes the demo alive)

Six trucks on real US routes (waypoint polylines): Columbus→Chicago, Dallas→Atlanta, LA→Phoenix, Seattle→Portland, Newark→Boston, Denver→Kansas City. The simulator:

- moves each truck along its route at realistic speed with jitter
- posts batches every ~2s per truck **through the public API** (not seeded into the DB — the whole pipeline runs)
- re-sends ~5% of pings (dedup demo), shuffles some batches (out-of-order demo)
- truck #5 goes silent for 3 minutes every ~10 minutes (gone-dark demo)
- truck #6 teleports 300 miles once every ~8 minutes (fraud demo)
- trucks entering pickup/delivery radii fire geofence alerts (arrival demo)

## 6. Milestones

| # | Milestone | Verification |
|---|-----------|--------------|
| 1 | Plan + repo structure | this document |
| 2 | Laravel skeleton + migrations + models + seeders | PHP syntax lint (all files) |
| 3 | Domain: ingest service, geofence evaluator, haversine, dedup, hot store, events, alerts | unit tests written |
| 4 | API: ingest endpoint, dashboard endpoints, device-token middleware | feature tests written |
| 5 | Simulator command + routes data | code review |
| 6 | Frontend: map dashboard, sidebar, alert feed, history trail | `npm run build` passes in CI sandbox |
| 7 | Docker Compose (mysql, redis, api, worker, scheduler, simulator, frontend) + entrypoint (migrate+seed) | boots locally with `docker compose up` |
| 8 | Docs: README, ARCHITECTURE, API, DEMO_SCRIPT | review |
| 9 | Push to GitHub | repo link |

## 7. Test strategy

- **Unit (no framework boot):** Haversine known distances, geofence enter/exit/hysteresis, ingest service dedup/ordering/fraud with in-memory fakes.
- **Feature (Laravel + sqlite :memory:):** ingest API contract (202/422/401), duplicate batch idempotency, tracking + history endpoints.
- Run: `docker compose run --rm api php artisan test` (documented in README).

## 8. Demo script (5 minutes)

1. `docker compose up` → open http://localhost:5173 — six trucks moving live
2. Click a load → route line, geofence circles, breadcrumb trail
3. Wait for a pickup arrival → geofence alert appears in the feed
4. Point out truck #5 going dark → status flips, alert fires, then recovers
5. Point out truck #6 fraud flag → impossible-speed alert
6. Open code: controller → job → service → show the dedup test
7. Close with the scaling story (ARCHITECTURE.md §Scaling)
