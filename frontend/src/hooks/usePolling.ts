import { useEffect, useRef, useState } from 'react';

/**
 * Poll an async fetcher on an interval. Keeps the last good value on
 * transient errors (a blip in the API shouldn't blank the map) and
 * reports connection state so the UI can show honesty about staleness.
 */
export function usePolling<T>(
  fetcher: () => Promise<T>,
  intervalMs: number,
  deps: unknown[] = [],
): { data: T | null; healthy: boolean } {
  const [data, setData] = useState<T | null>(null);
  const [healthy, setHealthy] = useState(true);
  const fetcherRef = useRef(fetcher);
  fetcherRef.current = fetcher;

  useEffect(() => {
    let cancelled = false;

    const tick = async () => {
      try {
        const result = await fetcherRef.current();
        if (!cancelled) {
          setData(result);
          setHealthy(true);
        }
      } catch {
        if (!cancelled) setHealthy(false); // keep last good data
      }
    };

    void tick();
    const timer = setInterval(tick, intervalMs);

    return () => {
      cancelled = true;
      clearInterval(timer);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [intervalMs, ...deps]);

  return { data, healthy };
}
