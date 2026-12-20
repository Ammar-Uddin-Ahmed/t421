/**
 * Child-only routing on mobile: while it is live, a child account sees only the Qaida lesson player, and the player's
 * grown-ups gate is the only way out. Same two-part switch as the player:
 * - build time: EXPO_PUBLIC_QAIDA_CHILD_ONLY=1, together with EXPO_PUBLIC_QAIDA_PLAYER_V2=1;
 * - server: child_only from GET kids/qaida (on only while the server's player is on too), remembered for offline launches.
 * With either off, routing stays exactly as it is today.
 */
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useQuery } from '@tanstack/react-query';
import { useEffect, useState } from 'react';

import { Api } from '@/api/endpoints';
import { useAuth } from '@/auth/AuthProvider';

const truthy = (v: string | undefined) => ['1', 'true'].includes(String(v ?? '').toLowerCase());
export const PLAYER_V2_BUILD = truthy(process.env.EXPO_PUBLIC_QAIDA_PLAYER_V2);
export const CHILD_ONLY_BUILD = PLAYER_V2_BUILD && truthy(process.env.EXPO_PUBLIC_QAIDA_CHILD_ONLY);
const KEY = 'lisan.qaida.child-only';

/** The Qaida session query the player screen also uses: read once, never refetched under a lesson. */
export const qaidaSessionQuery = {
  queryKey: ['kids-qaida-v2'],
  queryFn: Api.kidsQaida,
  retry: false,
  networkMode: 'always',
  staleTime: Infinity,
  refetchOnWindowFocus: false,
  refetchOnReconnect: false,
  refetchOnMount: false,
} as const;

/** active: keep this child on the player. ready: false until the answer is known (show nothing meanwhile). */
export function useChildOnly(): { active: boolean; ready: boolean } {
  const { user } = useAuth();
  const minor = !!user?.is_minor;
  const enabled = CHILD_ONLY_BUILD && minor;
  const q = useQuery({ ...qaidaSessionQuery, enabled });
  const [remembered, setRemembered] = useState<boolean | null>(null);

  useEffect(() => {
    if (!enabled) return;
    AsyncStorage.getItem(KEY).then((v) => setRemembered(v === '1'), () => setRemembered(false));
  }, [enabled]);
  useEffect(() => {
    if (enabled && q.data) void AsyncStorage.setItem(KEY, q.data.child_only ? '1' : '0');
  }, [enabled, q.data]);

  if (!enabled) return { active: false, ready: true };
  // Remembered first, so an offline cold start goes straight to the player; the server's answer wins once it arrives.
  if (q.data) return { active: !!q.data.child_only, ready: true };
  if (remembered === null) return { active: false, ready: false };
  if (q.isPending && !remembered) return { active: false, ready: false };
  return { active: remembered, ready: true };
}
