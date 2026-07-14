# 5-Minute Interview Demo Script

What to show, what to say, and the questions each beat is designed to invite.

## 0. Before the interview
`docker compose up --build` ~10 minutes early (image build takes a few minutes the first time). Verify http://localhost:5173 shows moving trucks. Keep one terminal on `docker compose logs -f worker simulator`.

## 1. The live map (30s)
> "Six simulated trucks on real freight lanes — Columbus→Chicago, Dallas→Atlanta. The simulator posts through the public API, not into the database, so everything you see ran the full pipeline: device auth, validation, queue, worker, history, hot store, alert engine."

Click a load: route trail, pickup/delivery geofence circles.

## 2. The pipeline (90s) — open the code
Trace one ping end to end, fast:
1. `routes/api.php` → `IngestController` — *"202, no DB writes on the request path; the queue absorbs bursts and DB incidents."*
2. `ProcessLocationBatch` → `LocationIngestService` — *"validate, dedupe, sort by device time, persist, update hot store, evaluate geofences, emit events. All collaborators are interfaces — here's the test that runs it against sqlite and an array cache."*
3. `EloquentLocationRepository` — *"dedup is a hash check plus a unique index backstop, because at-least-once delivery is a fact of life."*

## 3. The failure demos (2min) — this is the wow section
- **Gone dark:** Unit 105 (Newark→Boston) goes silent ~every 8 min. Status flips to `dark` (red), alert fires, last-known dot stays with its age — *"an honest stale dot beats a blank map. Detection is an index range scan on `(status, last_ping_at)`, never a history scan."* Then it recovers and history backfills.
- **Fraud:** Unit 106 (Denver→KC) teleports ~125 mi every ~7 min → fraud alert with implied mph. *"Flag, don't block — real GPS is noisy. And there's a cooldown: one alert per burst, not three hundred."*
- **Dedup/out-of-order:** Units 103/104 send duplicate and shuffled batches continuously. *"Row counts don't double, and the map never jumps backwards — the hot store only advances on strictly newer device timestamps."*

## 4. Tests (30s)
`docker compose run --rm --no-deps -e DB_CONNECTION=sqlite -e DB_DATABASE=":memory:" -e CACHE_STORE=array -e QUEUE_CONNECTION=sync api php artisan test`

Point at `GeofenceEvaluatorTest::test_gps_flapping_does_not_fire_repeated_transitions` — *"the test encodes the business rule, not the happy path."*

## 5. The scaling story (60s)
> "At 10M trucks the first thing that breaks is MySQL write throughput, so: threshold-filter parked trucks, then move the event table to ClickHouse or shard by truck_id — the relational tables never get big. The queue seam is where Kafka slots in, partitioned by truck for ordering. It's all in ARCHITECTURE.md with the trigger conditions."

## Questions this demo invites (be ready)
- Why polling instead of WebSockets? → deliberate; Reverb plan + fan-out throttling documented.
- Why is the fraud threshold 800 mph in compose? → simulator runs 10× time-compressed; documented, configurable, tests use 90.
- What if the worker dies mid-batch? → at-least-once + idempotent inserts + idempotent state transitions = safe retry.
- Where's multi-tenancy? → designed (policies/global scopes), deliberately not built; explain the broker A/B test you'd write first.
