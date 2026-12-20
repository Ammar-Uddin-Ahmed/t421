import { fromServer } from './server';
import { syncLessonId } from './progress';
import type { LessonsDoc, ProgressRecord, ServerPosition } from './types';

/** A small string store: localStorage on the web, AsyncStorage on mobile. */
export interface KeyValueStore {
  get(key: string): Promise<string | null>;
  set(key: string, value: string): Promise<void>;
  remove(key: string): Promise<void>;
}

export interface QueuedAnswer {
  item_key: string;
  correct: boolean;
}

export interface SyncBody {
  position: { lesson_id: string | null };
  answers: QueuedAnswer[];
  stars: number;
  sync_id: string | null;
}

export interface SyncResult extends ServerPosition {
  stars: number;
}

/** The network calls. Each rejects when the request fails or the server says no. */
export interface SyncTransport {
  /** POST kids/qaida/answer, the normal online call. */
  answer(itemKey: string, correct: boolean): Promise<void>;
  /** POST kids/qaida/sync. */
  sync(body: SyncBody): Promise<SyncResult>;
}

/**
 * Keeps the server in step with the player.
 * - Online, an answer goes through the normal answer call. If that fails, or the device is offline, it is queued.
 * - After every save, the position, the queued answers and the stars go to kids/qaida/sync, with a sync id that stays
 *   the same until the server confirms, so a retried batch is not counted twice.
 * - The lesson sent is never behind the server's last known one (serverLessonId).
 * All calls run one after another, so the position always reaches the server before a later answer.
 */
export class ProgressSync {
  private chain: Promise<unknown> = Promise.resolve();
  private latest: ProgressRecord | null = null;

  constructor(
    private doc: LessonsDoc,
    private childId: string,
    private transport: SyncTransport,
    private kv: KeyValueStore,
    private isOnline: () => boolean,
    private newId: () => string = () => `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`,
  ) {}

  private key = (name: string) => `lisan.qaida.${name}.${this.childId}`;

  /** The server's furthest lesson, as last seen. */
  async serverLessonId(): Promise<string | null> {
    return this.kv.get(this.key('server-lesson'));
  }

  async rememberServer(pos: ServerPosition): Promise<void> {
    const id = fromServer(this.doc, pos, this.childId).lessonId;
    const known = await this.serverLessonId();
    const keep = syncLessonId(this.doc, { lessonId: id } as ProgressRecord, known);
    if (keep) await this.kv.set(this.key('server-lesson'), keep);
  }

  async queued(): Promise<QueuedAnswer[]> {
    return JSON.parse((await this.kv.get(this.key('queue'))) ?? '[]');
  }

  answer(itemKey: string, correct: boolean): Promise<void> {
    return this.run(async () => {
      if (this.isOnline()) {
        try {
          await this.transport.answer(itemKey, correct);
          return;
        } catch {
          // Offline after all, or not reached on the server yet: the sync call will carry it.
        }
      }
      await this.kv.set(this.key('queue'), JSON.stringify([...(await this.queued()), { item_key: itemKey, correct }]));
    });
  }

  /** Call after every save. Sends only the newest record when calls pile up. */
  push(record: ProgressRecord): Promise<void> {
    this.latest = record;
    return this.run(async () => {
      const rec = this.latest;
      if (!rec || !this.isOnline()) return;
      // A batch is frozen once it has an id: a retry resends exactly the same answers with the same id.
      const queue = await this.queued();
      let batch: { id: string; count: number } | null = JSON.parse((await this.kv.get(this.key('batch'))) ?? 'null');
      if (!batch && queue.length) {
        batch = { id: this.newId(), count: queue.length };
        await this.kv.set(this.key('batch'), JSON.stringify(batch));
      }
      const answers = batch ? queue.slice(0, batch.count) : [];
      const syncId = batch?.id ?? null;
      const body: SyncBody = {
        position: { lesson_id: syncLessonId(this.doc, rec, await this.serverLessonId()) },
        answers,
        stars: rec.stars,
        sync_id: answers.length ? syncId : null,
      };
      try {
        const result = await this.transport.sync(body);
        // Drop only what was sent: answers queued meanwhile stay for the next sync.
        const left = (await this.queued()).slice(answers.length);
        await this.kv.set(this.key('queue'), JSON.stringify(left));
        await this.kv.remove(this.key('batch'));
        await this.rememberServer(result);
      } catch {
        // Stay queued; the next save or reconnect tries again with the same sync id.
      }
    });
  }

  private run<T>(job: () => Promise<T>): Promise<T> {
    const next = this.chain.then(job, job);
    this.chain = next.catch(() => undefined);
    return next;
  }
}
