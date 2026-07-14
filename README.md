# LoadPulse 🛰️

**Real-time freight load tracking** — a working slice of a "Where is my truck?" visibility platform, built with the stack of the DAT/Trucker Tools Load Tracking Team: **Laravel 11 · MySQL 8 · Redis 7 · TypeScript · React · Docker**.

Six simulated trucks drive real US freight lanes and post GPS pings through the public API. The pipeline validates, deduplicates, orders, and stores every ping; detects geofence arrivals, gone-dark trucks, and fraud signals; and streams it all to a live map dashboard.

![stack](https://img.shields.io/badge/Laravel-11-red) ![stack](https://img.shields.io/badge/PHP-8.3-blue) ![stack](https://img.shields.io/badge/TypeScript-strict-blue) ![stack](https://img.shields.io/badge/React-18-cyan)

## Quick start

Requires Docker Desktop. One command:

```bash
docker compose up --build
```

Then open **http://localhost:5173**. Within ~30 seconds you'll see six trucks moving. Within a few minutes: a geofence arrival (Unit 101 is close to Chicago), a gone-dark event (Unit 105 goes silent every ~8 min), and a fraud flag (Unit 106 teleports every ~7 min).

The API itself is at http://localhost:8000 (`GET /api/v1/dashboard/overview`).

## What it demonstrates

| Capability | Where |
|---|---|
| Queue-buffered ingest (202, no DB writes on request path) | `IngestController` → `ProcessLocationBatch` |
| Validation & device-token auth | `StoreLocationBatchRequest`, `AuthenticateDevice` |
| Deduplication (Redis-free, unique-index backstopped) | `EloquentLocationRepository`, `LocationPing::dedupHash()` |
| Out-of-order handling (never overwrite newer with older) | `LocationIngestService`, `CacheHotLocationStore` |
| Hot store vs history separation | Redis latest-position cache vs `location_events` table |
| Geofencing with hysteresis (no dock flapping) | `GeofenceEvaluator` + unit tests |
| Fraud signals (impossible implied speed) | `LocationIngestService` → `RecordFraudAlert` (with cooldown) |
| Gone-dark detection & recovery | `tracking:sweep-dark` (scheduled), recovery in ingest |
| Domain events & listeners | `app/Domain/Tracking/Events`, `app/Listeners` |
| Interfaces + DI (swap storage without touching domain) | `AppServiceProvider` bindings |
| Type-safe React dashboard, graceful degradation | `frontend/src` (`usePolling` keeps last good data) |

## Architecture (short version)

```
simulator ──HTTP──▶ API (thin, 202) ──▶ Redis queue ──▶ worker
                                                          │ LocationIngestService
                                     ┌────────────────────┼─────────────────┐
                                     ▼                    ▼                 ▼
                              MySQL history         Redis hot store    events → alerts
scheduler ──▶ dark sweep (30s)
frontend (React + Leaflet, polls every 2s) ◀── nginx proxy ◀── dashboard API
```

Full rationale, tradeoffs, and the 100k→10M-truck scaling story: **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)**. API reference: **[docs/API.md](docs/API.md)**. Interview walkthrough: **[docs/DEMO_SCRIPT.md](docs/DEMO_SCRIPT.md)**. Build plan: **[PLAN.md](PLAN.md)**.

## Running tests

```bash
# Backend: unit (haversine, geofence hysteresis) + feature (ingest API
# contract, dedup idempotency, out-of-order, fraud, dark sweep) on sqlite.
docker compose run --rm --no-deps -e DB_CONNECTION=sqlite -e DB_DATABASE=":memory:" \
  -e CACHE_STORE=array -e QUEUE_CONNECTION=sync api php artisan test

# Frontend: strict TypeScript + production build.
cd frontend && npm install && npm run build
```

CI runs both on every push (`.github/workflows/ci.yml`).

## Poking the API by hand

```bash
# Ingest a ping as truck 1 (fixed demo token):
curl -X POST http://localhost:8000/api/v1/ingest/locations \
  -H "Authorization: Bearer demo-token-truck-1" \
  -H "Content-Type: application/json" \
  -d '{"pings":[{"lat":41.6,"lng":-87.4,"recorded_at":"'"$(date -u +%Y-%m-%dT%H:%M:%SZ)"'","speed_mph":62}]}'

# Watch it appear:
curl http://localhost:8000/api/v1/dashboard/overview | jq
```

## Honest scope notes (ask me about these)

- **Polling, not WebSockets:** right call for a single-viewer demo; the production path is Laravel Reverb private channels — documented in ARCHITECTURE.md with the fan-out math.
- **Dashboard reads are unauthenticated:** ingest is token-authed per device; multi-tenant read authorization (Sanctum + policies) is designed but deliberately not built.
- **No Kafka, no partitioning:** wrong at demo scale. The seams exist (queue boundary, time-indexed event table); the growth path is written down.

Deliberate scope-cutting with documented reasoning — that's the engineering judgment this project is meant to show.
