import type { KeyValueStore, ProgressRecord, ProgressStore } from '../engine';

/** localStorage as the engine's key-value store. Errors (private mode, full storage) never stop the player. */
export const localKeyValue: KeyValueStore = {
  async get(key) {
    try { return localStorage.getItem(key); } catch { return null; }
  },
  async set(key, value) {
    try { localStorage.setItem(key, value); } catch { /* keep playing */ }
  },
  async remove(key) {
    try { localStorage.removeItem(key); } catch { /* keep playing */ }
  },
};

/** Progress in localStorage, one record per child id. */
export class LocalStorageProgressStore implements ProgressStore {
  constructor(private kv: KeyValueStore = localKeyValue) {}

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
