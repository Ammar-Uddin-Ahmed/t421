import AsyncStorage from '@react-native-async-storage/async-storage';

import { Api } from '@/api/endpoints';
import type { OfflineEventResult, OfflinePack } from '@/api/types';

/**
 * Offline packs on the phone (F-096, design note file 23). Packs are course text and reviewed phrases (no video or
 * audio), kept per user and wiped on sign-out (privacy rule, file 23 section 8). Lessons finished offline go into an
 * outbox with a client id; sync sends them and the server applies each one once, by the same rules as online.
 * Stored in AsyncStorage (already a dependency): packs are small text and capped on the server (1 MB each).
 */
const PREFIX = 'lisan.offline.';
const indexKey = (userId: number) => `${PREFIX}${userId}.index`;
const packKey = (userId: number, enrollmentId: number) => `${PREFIX}${userId}.pack.${enrollmentId}`;
const outboxKey = (userId: number) => `${PREFIX}${userId}.outbox`;

export type SavedPackInfo = { enrollment_id: number; course: string; version: string; size_bytes: number; saved_at: string };

export type OutboxEvent = { id: string; type: 'lesson_complete'; enrollment_id: number; lesson_id: number; occurred_at: string };

async function readJson<T>(key: string, fallback: T): Promise<T> {
  try {
    const raw = await AsyncStorage.getItem(key);
    return raw ? (JSON.parse(raw) as T) : fallback;
  } catch {
    return fallback;
  }
}

/** A random RFC 4122 version 4 id: the idempotency key of an offline event (not a secret). */
export function newEventId(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (ch) => {
    const r = (Math.random() * 16) | 0;
    return (ch === 'x' ? r : (r & 0x3) | 0x8).toString(16);
  });
}

export async function savedPacks(userId: number): Promise<Record<number, SavedPackInfo>> {
  return readJson<Record<number, SavedPackInfo>>(indexKey(userId), {});
}

export async function savePack(userId: number, pack: OfflinePack): Promise<void> {
  await AsyncStorage.setItem(packKey(userId, pack.enrollment_id), JSON.stringify(pack));
  const index = await savedPacks(userId);
  index[pack.enrollment_id] = { enrollment_id: pack.enrollment_id, course: pack.course, version: pack.version, size_bytes: pack.size_bytes, saved_at: new Date().toISOString() };
  await AsyncStorage.setItem(indexKey(userId), JSON.stringify(index));
}

export async function loadPack(userId: number, enrollmentId: number): Promise<OfflinePack | null> {
  return readJson<OfflinePack | null>(packKey(userId, enrollmentId), null);
}

export async function deletePack(userId: number, enrollmentId: number): Promise<void> {
  await AsyncStorage.removeItem(packKey(userId, enrollmentId));
  const index = await savedPacks(userId);
  delete index[enrollmentId];
  await AsyncStorage.setItem(indexKey(userId), JSON.stringify(index));
}

export async function outbox(userId: number): Promise<OutboxEvent[]> {
  return readJson<OutboxEvent[]>(outboxKey(userId), []);
}

/** Records a lesson finished offline, and marks it done in the saved pack so the phone shows it at once. */
export async function finishLessonOffline(userId: number, enrollmentId: number, lessonId: number): Promise<void> {
  const events = await outbox(userId);
  if (!events.some((e) => e.enrollment_id === enrollmentId && e.lesson_id === lessonId)) {
    events.push({ id: newEventId(), type: 'lesson_complete', enrollment_id: enrollmentId, lesson_id: lessonId, occurred_at: new Date().toISOString() });
    await AsyncStorage.setItem(outboxKey(userId), JSON.stringify(events));
  }
  const pack = await loadPack(userId, enrollmentId);
  if (pack) {
    pack.lessons = pack.lessons.map((l) => (l.id === lessonId ? { ...l, completed: true } : l));
    await AsyncStorage.setItem(packKey(userId, enrollmentId), JSON.stringify(pack));
  }
}

/**
 * Sends the outbox. Every event the server answered is removed (applied, blocked or rejected); events stay queued when
 * the network fails. Returns the server's answers, or null when offline.
 */
export async function syncOutbox(userId: number): Promise<OfflineEventResult[] | null> {
  const events = await outbox(userId);
  if (events.length === 0) return [];
  let results: OfflineEventResult[];
  try {
    results = await Api.offlineSync(events.slice(0, 100));
  } catch {
    return null;
  }
  const answered = new Set(results.map((r) => r.id));
  const left = (await outbox(userId)).filter((e) => !answered.has(e.id));
  await AsyncStorage.setItem(outboxKey(userId), JSON.stringify(left));
  return results;
}

/** Removes every offline pack and queued event on this device (sign-out). */
export async function wipeOfflineData(): Promise<void> {
  try {
    const keys = (await AsyncStorage.getAllKeys()).filter((k) => k.startsWith(PREFIX));
    if (keys.length) await AsyncStorage.multiRemove(keys);
  } catch {
    // nothing stored
  }
}
