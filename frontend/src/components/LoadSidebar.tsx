import type { SessionSummary } from '../types';

function staleness(seconds: number | null): string {
  if (seconds === null) return 'no pings yet';
  if (seconds < 10) return 'live';
  if (seconds < 60) return `${Math.round(seconds)}s ago`;
  return `${Math.round(seconds / 60)}m ago`;
}

interface Props {
  sessions: SessionSummary[];
  selectedLoadId: number | null;
  onSelect: (loadId: number) => void;
}

export function LoadSidebar({ sessions, selectedLoadId, onSelect }: Props) {
  return (
    <div className="sidebar">
      <h2>Loads in transit</h2>
      {sessions.map((s) => (
        <button
          key={s.session_id}
          className={`load-card status-${s.status}${
            s.load_id === selectedLoadId ? ' selected' : ''
          }`}
          onClick={() => onSelect(s.load_id)}
        >
          <div className="load-card-top">
            <span className="load-ref">{s.reference}</span>
            <span className={`badge badge-${s.status}`}>{s.status}</span>
          </div>
          <div className="load-route">
            {s.origin} → {s.destination}
          </div>
          <div className="load-meta">
            {s.truck}
            {s.driver ? ` · ${s.driver}` : ''} · {staleness(s.last_ping_ago_seconds)}
          </div>
          <div className="load-meta subtle">
            {s.position?.speed_mph != null
              ? `${Math.round(s.position.speed_mph)} mph · `
              : ''}
            {s.distance_traveled_mi} mi traveled
            {s.geofence_states?.delivery?.inside ? ' · AT DELIVERY' : ''}
            {s.geofence_states?.pickup?.inside ? ' · AT PICKUP' : ''}
          </div>
        </button>
      ))}
      {sessions.length === 0 && <p className="empty">Waiting for tracking sessions…</p>}
    </div>
  );
}
