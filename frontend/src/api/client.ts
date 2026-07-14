import type { AlertItem, HistoryPoint, SessionSummary } from '../types';

const BASE = '/api/v1';

async function get<T>(path: string): Promise<T> {
  const res = await fetch(`${BASE}${path}`, {
    headers: { Accept: 'application/json' },
  });
  if (!res.ok) {
    throw new Error(`API ${res.status}: ${path}`);
  }
  return res.json() as Promise<T>;
}

export function fetchOverview(): Promise<{ sessions: SessionSummary[] }> {
  return get('/dashboard/overview');
}

export function fetchAlerts(limit = 50): Promise<{ alerts: AlertItem[] }> {
  return get(`/alerts?limit=${limit}`);
}

export function fetchHistory(
  loadId: number,
  limit = 1000,
): Promise<{ points: HistoryPoint[] }> {
  return get(`/loads/${loadId}/tracking/history?limit=${limit}`);
}
