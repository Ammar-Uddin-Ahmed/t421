import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect, useRef } from 'react';
import { AppState } from 'react-native';

import { useAuth } from '@/auth/AuthProvider';
import { loadPack, outbox, savedPacks, syncOutbox } from '@/lib/offline';

/** Device-only queries: they read AsyncStorage, so they run with no network (networkMode 'always'). */
export const offlineKeys = {
  saved: (userId: number) => ['offline', 'saved', userId] as const,
  pack: (userId: number, enrollmentId: number) => ['offline', 'pack', userId, enrollmentId] as const,
  outbox: (userId: number) => ['offline', 'outbox', userId] as const,
};

export function useSavedPacks() {
  const { user } = useAuth();
  const id = user?.id ?? 0;
  return useQuery({ queryKey: offlineKeys.saved(id), queryFn: () => savedPacks(id), enabled: id > 0, networkMode: 'always', staleTime: 0 });
}

export function useSavedPack(enrollmentId: number) {
  const { user } = useAuth();
  const id = user?.id ?? 0;
  return useQuery({ queryKey: offlineKeys.pack(id, enrollmentId), queryFn: () => loadPack(id, enrollmentId), enabled: id > 0 && enrollmentId > 0, networkMode: 'always', staleTime: 0 });
}

export function useOutbox() {
  const { user } = useAuth();
  const id = user?.id ?? 0;
  return useQuery({ queryKey: offlineKeys.outbox(id), queryFn: () => outbox(id), enabled: id > 0, networkMode: 'always', staleTime: 0 });
}

/**
 * Sends lessons finished offline when the app starts and each time it comes back to the foreground. When the server
 * applied any, progress, points and the course lists are refreshed.
 */
export function useOfflineSync() {
  const { user } = useAuth();
  const qc = useQueryClient();
  const running = useRef(false);
  const id = user?.id ?? 0;

  useEffect(() => {
    if (id <= 0) return;
    const run = async () => {
      if (running.current) return;
      running.current = true;
      try {
        const results = await syncOutbox(id);
        if (results && results.length > 0) {
          void qc.invalidateQueries({ queryKey: offlineKeys.outbox(id) });
          if (results.some((r) => r.result === 'applied')) void qc.invalidateQueries({ predicate: (q) => q.queryKey[0] !== 'offline' });
        }
      } finally {
        running.current = false;
      }
    };
    void run();
    const sub = AppState.addEventListener('change', (s) => {
      if (s === 'active') void run();
    });
    return () => sub.remove();
  }, [id, qc]);
}
