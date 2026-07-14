import { useState } from 'react';
import { fetchAlerts, fetchHistory, fetchOverview } from './api/client';
import { AlertFeed } from './components/AlertFeed';
import { LoadSidebar } from './components/LoadSidebar';
import { MapView } from './components/MapView';
import { usePolling } from './hooks/usePolling';

export default function App() {
  const [selectedLoadId, setSelectedLoadId] = useState<number | null>(null);

  const overview = usePolling(fetchOverview, 2000);
  const alerts = usePolling(() => fetchAlerts(50), 4000);
  const history = usePolling(
    () =>
      selectedLoadId !== null
        ? fetchHistory(selectedLoadId)
        : Promise.resolve({ points: [] }),
    5000,
    [selectedLoadId],
  );

  const sessions = overview.data?.sessions ?? [];
  const darkCount = sessions.filter((s) => s.status === 'dark').length;

  return (
    <div className="app">
      <header className="topbar">
        <div className="brand">
          <span className="brand-pulse" />
          LoadPulse
          <span className="brand-sub">live load tracking</span>
        </div>
        <div className="topbar-stats">
          <span>{sessions.length} tracked</span>
          {darkCount > 0 && <span className="stat-dark">{darkCount} dark</span>}
          {!overview.healthy && <span className="stat-degraded">API degraded — showing last data</span>}
        </div>
      </header>

      <main className="layout">
        <LoadSidebar
          sessions={sessions}
          selectedLoadId={selectedLoadId}
          onSelect={(id) => setSelectedLoadId(id === selectedLoadId ? null : id)}
        />
        <MapView
          sessions={sessions}
          selectedLoadId={selectedLoadId}
          history={history.data?.points ?? []}
          onSelect={setSelectedLoadId}
        />
        <AlertFeed alerts={alerts.data?.alerts ?? []} />
      </main>
    </div>
  );
}
