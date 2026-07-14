export interface Position {
  lat: number;
  lng: number;
  recorded_at: string | null;
  speed_mph: number | null;
  heading: number | null;
}

export interface Geofence {
  lat: number;
  lng: number;
  radius_m: number;
}

export interface GeofenceState {
  inside: boolean;
  streak: number;
}

export type SessionStatus = 'pending' | 'active' | 'dark' | 'completed';

export interface SessionSummary {
  session_id: number;
  load_id: number;
  reference: string;
  origin: string;
  destination: string;
  truck: string;
  driver: string | null;
  status: SessionStatus;
  position: Position | null;
  last_ping_ago_seconds: number | null;
  distance_traveled_mi: number;
  geofences: { pickup: Geofence; delivery: Geofence };
  geofence_states: { pickup?: GeofenceState; delivery?: GeofenceState } | null;
}

export interface HistoryPoint {
  lat: number;
  lng: number;
  speed_mph: number | null;
  heading: number | null;
  recorded_at: string;
}

export type AlertType =
  | 'geofence_arrival'
  | 'geofence_departure'
  | 'gone_dark'
  | 'recovered'
  | 'fraud_signal';

export interface AlertItem {
  id: number;
  type: AlertType;
  message: string;
  load_reference: string;
  created_at: string;
}
