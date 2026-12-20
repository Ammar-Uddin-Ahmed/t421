import AsyncStorage from '@react-native-async-storage/async-storage';

const KEY = 'lisan.onboarding.dialect';

/** Accent picked during onboarding, kept until the account exists (then written to the profile as dialect_id). */
export const accentPref = {
  async get(): Promise<number | null> {
    try {
      const raw = await AsyncStorage.getItem(KEY);
      const n = raw ? Number(raw) : NaN;
      return Number.isFinite(n) ? n : null;
    } catch {
      return null;
    }
  },
  async set(id: number | null): Promise<void> {
    try {
      if (id === null) await AsyncStorage.removeItem(KEY);
      else await AsyncStorage.setItem(KEY, String(id));
    } catch {
      // storage unavailable: the learner can still pick an accent in Me
    }
  },
};
