import { useQuery } from '@tanstack/react-query';

import { Api } from '@/api/endpoints';

import { features, type FeatureName } from './features';

/** Flags that exist only on the server (release gates). They have no build-time switch, so the server alone decides. */
export type ServerGate = 'live_sessions' | 'parent_registration' | 'religious_content' | 'scholar_questions' | 'verse_of_the_day' | 'expert_booking' | 'kids_mode' | 'offline_packs' | 'kids_handover';

const SERVER_ONLY: readonly ServerGate[] = ['live_sessions', 'parent_registration', 'religious_content', 'scholar_questions', 'verse_of_the_day', 'expert_booking', 'kids_mode', 'offline_packs', 'kids_handover'];

/** Server flags for this app, refreshed every 5 minutes. */
export function useServerFlags() {
  return useQuery({ queryKey: ['server-flags'], queryFn: Api.serverFlags, staleTime: 5 * 60_000, retry: 1 });
}

/**
 * True only when the build allows the feature AND the server reports it on for this app.
 * Fails closed: while loading, offline or on any error, the feature is treated as off.
 */
export function useFeature(name: FeatureName | ServerGate): boolean {
  const server = useServerFlags();
  const buildOn = (SERVER_ONLY as readonly string[]).includes(name) ? true : features[name as FeatureName];
  return buildOn && server.data?.flags?.[name] === true;
}

/** 'loading' until the server answers; then 'on' or 'off'. An error counts as 'off'. */
export function useFeatureState(name: FeatureName | ServerGate): 'loading' | 'on' | 'off' {
  const server = useServerFlags();
  const on = useFeature(name);
  if (server.isLoading) return 'loading';
  return on ? 'on' : 'off';
}
