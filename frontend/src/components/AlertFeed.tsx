import type { AlertItem } from '../types';

const ICONS: Record<string, string> = {
  geofence_arrival: '📍',
  geofence_departure: '🚚',
  gone_dark: '🔇',
  recovered: '📡',
  fraud_signal: '⚠️',
};

export function AlertFeed({ alerts }: { alerts: AlertItem[] }) {
  return (
    <div className="alert-feed">
      <h2>Alerts</h2>
      {alerts.map((a) => (
        <div key={a.id} className={`alert alert-${a.type}`}>
          <span className="alert-icon">{ICONS[a.type] ?? '•'}</span>
          <div>
            <div className="alert-message">{a.message}</div>
            <div className="alert-time">
              {a.load_reference} · {new Date(a.created_at).toLocaleTimeString()}
            </div>
          </div>
        </div>
      ))}
      {alerts.length === 0 && <p className="empty">No alerts yet — they’ll appear live.</p>}
    </div>
  );
}
