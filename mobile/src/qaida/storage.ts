import AsyncStorage from '@react-native-async-storage/async-storage';

import type { KeyValueStore, ProgressRecord, ProgressStore } from '@qaida/engine';

/** AsyncStorage as the engine's key-value store. Storage errors never stop the player. */
export const asyncKeyValue: KeyValueStore = {
  async get(key) {
    try {
      return await AsyncStorage.getItem(key);
    } catch {
      return null;
    }
  },
  async set(key, value) {
    try {
      await AsyncStorage.setItem(key, value);
    } catch {
      // keep playing
    }
  },
  async remove(key) {
    try {
      await AsyncStorage.removeItem(key);
    } catch {
      // keep playing
    }
  },
};

/** Qaida progress in AsyncStorage, one record per child id. */
export class AsyncStorageProgressStore implements ProgressStore {
  constructor(private kv: KeyValueStore = asyncKeyValue) {}

  private key = (childId: string) => `lisan.qaida.progress.${childId}`;

  async load(childId: string): Promise<ProgressRecord | null> {
    const raw = await this.kv.get(this.key(childId));
    if (!raw) return null;
    try {
      const r = JSON.parse(raw) as ProgressRecord;
      return r.version === 1 && r.childId === childId ? r : null;
    } catch {
      return null;
    }
  }

  async save(record: ProgressRecord): Promise<void> {
    await this.kv.set(this.key(record.childId), JSON.stringify(record));
  }

  async clear(childId: string): Promise<void> {
    await this.kv.remove(this.key(childId));
  }
}
