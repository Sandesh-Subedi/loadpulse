import { useEffect, useMemo } from 'react';
import {
  Circle,
  MapContainer,
  Marker,
  Polyline,
  Popup,
  TileLayer,
  useMap,
} from 'react-leaflet';
import L from 'leaflet';
import type { HistoryPoint, SessionSummary } from '../types';

const STATUS_COLORS: Record<string, string> = {
  active: '#22c55e',
  dark: '#ef4444',
  pending: '#a3a3a3',
  completed: '#3b82f6',
};

function truckIcon(status: string, heading: number | null, selected: boolean): L.DivIcon {
  const color = STATUS_COLORS[status] ?? '#a3a3a3';
  const rotation = heading ?? 0;
  return L.divIcon({
    className: 'truck-marker',
    html: `
      <div class="truck-dot${selected ? ' selected' : ''}" style="--dot-color:${color}">
        <div class="truck-arrow" style="transform: rotate(${rotation}deg)">▲</div>
      </div>`,
    iconSize: [28, 28],
    iconAnchor: [14, 14],
  });
}

/** Fit the map to the fleet once, on first data. */
function FitOnce({ sessions }: { sessions: SessionSummary[] }) {
  const map = useMap();

  useEffect(() => {
    const points = sessions
      .filter((s) => s.position)
      .map((s) => [s.position!.lat, s.position!.lng] as [number, number]);
    if (points.length > 1) {
      map.fitBounds(L.latLngBounds(points).pad(0.2));
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [sessions.length > 0]);

  return null;
}

interface Props {
  sessions: SessionSummary[];
  selectedLoadId: number | null;
  history: HistoryPoint[];
  onSelect: (loadId: number) => void;
}

export function MapView({ sessions, selectedLoadId, history, onSelect }: Props) {
  const selected = useMemo(
    () => sessions.find((s) => s.load_id === selectedLoadId) ?? null,
    [sessions, selectedLoadId],
  );

  const trail = useMemo(
    () => history.map((p) => [p.lat, p.lng] as [number, number]),
    [history],
  );

  return (
    <MapContainer
      center={[39.5, -98.35]}
      zoom={5}
      className="map-root"
      preferCanvas
    >
      <TileLayer
        attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/">CARTO</a>'
        url="https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png"
      />
      <FitOnce sessions={sessions} />

      {selected && (
        <>
          {(['pickup', 'delivery'] as const).map((key) => (
            <Circle
              key={key}
              center={[selected.geofences[key].lat, selected.geofences[key].lng]}
              radius={selected.geofences[key].radius_m}
              pathOptions={{
                color: key === 'pickup' ? '#f59e0b' : '#3b82f6',
                fillOpacity: 0.12,
                weight: 2,
              }}
            />
          ))}
          {trail.length > 1 && (
            <Polyline
              positions={trail}
              pathOptions={{ color: '#22d3ee', weight: 3, opacity: 0.8 }}
            />
          )}
        </>
      )}

      {sessions.map((s) =>
        s.position ? (
          <Marker
            key={s.session_id}
            position={[s.position.lat, s.position.lng]}
            icon={truckIcon(s.status, s.position.heading, s.load_id === selectedLoadId)}
            eventHandlers={{ click: () => onSelect(s.load_id) }}
          >
            <Popup>
              <strong>{s.truck}</strong> — {s.reference}
              <br />
              {s.origin} → {s.destination}
              <br />
              {s.position.speed_mph != null && `${Math.round(s.position.speed_mph)} mph · `}
              {s.distance_traveled_mi} mi traveled
            </Popup>
          </Marker>
        ) : null,
      )}
    </MapContainer>
  );
}
