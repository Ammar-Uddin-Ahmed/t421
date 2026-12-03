/**
 * Feature flags for the Lisan design v2 screens that are designed but have no backend yet (see
 * docs/design-v2/BACKEND_PROPOSALS_G1_G3.md). Every flag is OFF by default.
 *
 * This is the BUILD-TIME version: a flag turns on only when the build is made with the matching
 * EXPO_PUBLIC_FEATURE_<NAME>=1 (or "true") environment variable, for example EXPO_PUBLIC_FEATURE_QUIET_MODE_SETTINGS=1.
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

const on = (value: string | undefined): boolean => value === '1' || value?.toLowerCase() === 'true';

// Expo inlines process.env.EXPO_PUBLIC_* only for literal property access, so each variable is spelled out.
export const features: Readonly<Record<FeatureName, boolean>> = {
  voice_scoring: on(process.env.EXPO_PUBLIC_FEATURE_VOICE_SCORING),
  ai_tutor: on(process.env.EXPO_PUBLIC_FEATURE_AI_TUTOR),
  expert_booking: on(process.env.EXPO_PUBLIC_FEATURE_EXPERT_BOOKING),
  kids_mode: on(process.env.EXPO_PUBLIC_FEATURE_KIDS_MODE),
  quran_reader: on(process.env.EXPO_PUBLIC_FEATURE_QURAN_READER),
  daily_goal: on(process.env.EXPO_PUBLIC_FEATURE_DAILY_GOAL),
  quiet_mode_settings: on(process.env.EXPO_PUBLIC_FEATURE_QUIET_MODE_SETTINGS),
  grace_days: on(process.env.EXPO_PUBLIC_FEATURE_GRACE_DAYS),
  teacher_preference: on(process.env.EXPO_PUBLIC_FEATURE_TEACHER_PREFERENCE),
  offline_packs: on(process.env.EXPO_PUBLIC_FEATURE_OFFLINE_PACKS),
  voice_commands: on(process.env.EXPO_PUBLIC_FEATURE_VOICE_COMMANDS),
};
