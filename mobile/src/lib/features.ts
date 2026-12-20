/**
 * Feature flags for the Lisan design v2 screens. Flags for designs that still have no backend are OFF by default.
 * daily_goal, grace_days, quiet_mode_settings and teacher_preference now have a backend (G2/G3) and are ON by default.
 *
 * This is the BUILD-TIME version: a flag is set by the matching EXPO_PUBLIC_FEATURE_<NAME> environment variable
 * ("1"/"true" turns it on, "0"/"false" turns an on-by-default flag off), for example EXPO_PUBLIC_FEATURE_QUIET_MODE_SETTINGS=0.
 * A server-driven version (flags per user or per tenant, fetched from the API) is pending decision G and is NOT built.
 * Never turn a flag on to show sample data: each flag guards UI that must be wired to a real endpoint first.
 */
export type FeatureName =
  | 'voice_scoring'
  | 'ai_tutor'
  | 'expert_booking'
  | 'kids_mode'
  | 'quran_reader'
  | 'daily_goal'
  | 'quiet_mode_settings'
  | 'grace_days'
  | 'teacher_preference'
  | 'offline_packs'
  | 'voice_commands';

const on = (value: string | undefined, fallback = false): boolean => {
  if (value === undefined || value === '') return fallback;
  return value === '1' || value.toLowerCase() === 'true';
};

// Expo inlines process.env.EXPO_PUBLIC_* only for literal property access, so each variable is spelled out.
export const features: Readonly<Record<FeatureName, boolean>> = {
  voice_scoring: on(process.env.EXPO_PUBLIC_FEATURE_VOICE_SCORING),
  ai_tutor: on(process.env.EXPO_PUBLIC_FEATURE_AI_TUTOR),
  expert_booking: on(process.env.EXPO_PUBLIC_FEATURE_EXPERT_BOOKING),
  kids_mode: on(process.env.EXPO_PUBLIC_FEATURE_KIDS_MODE),
  quran_reader: on(process.env.EXPO_PUBLIC_FEATURE_QURAN_READER),
  daily_goal: on(process.env.EXPO_PUBLIC_FEATURE_DAILY_GOAL, true),
  quiet_mode_settings: on(process.env.EXPO_PUBLIC_FEATURE_QUIET_MODE_SETTINGS, true),
  grace_days: on(process.env.EXPO_PUBLIC_FEATURE_GRACE_DAYS, true),
  teacher_preference: on(process.env.EXPO_PUBLIC_FEATURE_TEACHER_PREFERENCE, true),
  offline_packs: on(process.env.EXPO_PUBLIC_FEATURE_OFFLINE_PACKS),
  voice_commands: on(process.env.EXPO_PUBLIC_FEATURE_VOICE_COMMANDS),
};
