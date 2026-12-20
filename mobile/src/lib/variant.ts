import Constants from 'expo-constants';

import type { TrackCode } from '@/api/types';

/** Set by app.config.js when APP_VARIANT builds a single-track app (Lisan Pro or Lisan Quran); null for the combined app. */
const raw = (Constants.expoConfig?.extra as { lockedTrack?: string } | undefined)?.lockedTrack;
export const LOCKED_TRACK: TrackCode | null = raw === 'pro' || raw === 'quran' ? raw : null;
