# LoadPulse API

Base URL: `http://localhost:8000/api/v1`

## Ingest (device-authenticated)

### `POST /ingest/locations`
Headers: `Authorization: Bearer <device token>` (demo tokens: `demo-token-truck-1` … `demo-token-truck-6`)

```json
{
  "pings": [
    {
      "lat": 41.6512,
      "lng": -87.4201,
      "recorded_at": "2026-07-14T18:22:05Z",
      "speed_mph": 62.4,
      "heading": 274,
      "accuracy_m": 8.2,
      "source": "mobile"
    }
  ]
}
```

Responses:
- `202 {"accepted": 1}` — queued (processing is async; duplicates are discarded downstream)
- `401` — missing/invalid device token
- `422` — validation failure (coordinates out of range, missing fields, >500 pings)

Batches may be out of order and may contain duplicates; both are handled.

## Dashboard (demo: unauthenticated)

### `GET /dashboard/overview`
All trackable sessions with latest position, staleness, geofences, and status. One call powers the live map.

### `GET /loads/{load}/tracking`
Single load detail: session status, latest position, distance traveled, geofence states.

### `GET /loads/{load}/tracking/history?after=<ISO>&limit=<1..1000>`
Chronological breadcrumb trail, cursor-paginated by `recorded_at`. Returns `points` + `next_cursor`.

### `GET /alerts?after_id=<id>&limit=<1..100>`
Newest-first alert feed: `geofence_arrival`, `geofence_departure`, `gone_dark`, `recovered`, `fraud_signal`.

## Health

`GET /up` — Laravel health endpoint (used by container orchestration).
