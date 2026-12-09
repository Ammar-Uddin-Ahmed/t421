import Constants from 'expo-constants';

import { lightTokens } from './tokens';

export type AppVariant = 'pro' | 'quran' | 'combined';

export type AppProfile = { variant: AppVariant; name: string; accent: string };

const DEFAULT: AppProfile = { variant: 'combined', name: 'Lisan', accent: lightTokens.teal };

/** Reads `extra.appProfile` (set in app.config.js) with safe defaults. */
export function getAppProfile(): AppProfile {
  const raw = (Constants.expoConfig?.extra as { appProfile?: Partial<AppProfile> } | undefined)?.appProfile;
  if (!raw) return DEFAULT;
  const variant: AppVariant = raw.variant === 'pro' || raw.variant === 'quran' ? raw.variant : 'combined';
  return {
    variant,
    name: typeof raw.name === 'string' && raw.name ? raw.name : DEFAULT.name,
    accent: typeof raw.accent === 'string' && raw.accent ? raw.accent : DEFAULT.accent,
  };
}
