import AsyncStorage from '@react-native-async-storage/async-storage';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

const TOKEN_KEY = 'lisan.token';

/** Bearer token: Keychain/Keystore on device, AsyncStorage (localStorage) on web. */
export const tokenStorage = {
  async get(): Promise<string | null> {
    try {
      if (Platform.OS === 'web') return await AsyncStorage.getItem(TOKEN_KEY);
      return await SecureStore.getItemAsync(TOKEN_KEY);
    } catch {
      return null;
    }
  },
  async set(token: string): Promise<void> {
    if (Platform.OS === 'web') return AsyncStorage.setItem(TOKEN_KEY, token);
    return SecureStore.setItemAsync(TOKEN_KEY, token);
  },
  async clear(): Promise<void> {
    try {
      if (Platform.OS === 'web') return await AsyncStorage.removeItem(TOKEN_KEY);
      return await SecureStore.deleteItemAsync(TOKEN_KEY);
    } catch {
      // ignore
    }
  },
};

export type Prefs = {
  language?: 'en' | 'ar' | 'ur';
  track?: 'pro' | 'quran';
  learnerType?: 'professional' | 'general';
  onboardingStep?: number;
  /** D-5: time (ms) until which self sign-up stays closed on this device after an answer under the age cut-off. */
  ageGateUntil?: number;
};

const PREFS_KEY = 'lisan.prefs';

export const prefsStorage = {
  async get(): Promise<Prefs> {
    try {
      const raw = await AsyncStorage.getItem(PREFS_KEY);
      return raw ? (JSON.parse(raw) as Prefs) : {};
    } catch {
      return {};
    }
  },
  async merge(patch: Prefs): Promise<Prefs> {
    const next = { ...(await prefsStorage.get()), ...patch };
    try {
      await AsyncStorage.setItem(PREFS_KEY, JSON.stringify(next));
    } catch {
      // storage unavailable (private browsing) - keep going in memory
    }
    return next;
  },
};
