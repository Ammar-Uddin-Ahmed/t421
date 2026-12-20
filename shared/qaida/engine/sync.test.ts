import { describe, expect, it } from 'vitest';
import realDoc from '../lessons.json';
import { ProgressSync, type KeyValueStore, type LessonsDoc, type ProgressRecord, type SyncBody } from './index';

const doc = realDoc as LessonsDoc;

function memoryKv(): KeyValueStore & { data: Map<string, string> } {
  const data = new Map<string, string>();
  return { data, get: async (k) => data.get(k) ?? null, set: async (k, v) => void data.set(k, v), remove: async (k) => void data.delete(k) };
}

const rec = (lessonId: string, stars = 0): ProgressRecord => ({ version: 1, childId: 'c1', lessonId, phase: 'intro', heard: [], stars, updatedAt: 't' });

function setup(opts: { online?: boolean; answerFails?: boolean; syncFails?: boolean; server?: { step: number; item: number } } = {}) {
  const state = { online: opts.online ?? true, answerFails: opts.answerFails ?? false, syncFails: opts.syncFails ?? false };
  const calls: string[] = [];
  const bodies: SyncBody[] = [];
  const server = opts.server ?? { step: 0, item: 0 };
  let n = 0;
  const kv = memoryKv();
  const sync = new ProgressSync(doc, 'c1', {
    answer: async (key) => { calls.push(`answer ${key}`); if (state.answerFails) throw new Error('422'); },
    sync: async (body) => { calls.push(`sync ${body.position.lesson_id}`); bodies.push(body); if (state.syncFails) throw new Error('offline'); return { ...server, stars: body.stars }; },
  }, kv, () => state.online, () => `id${++n}`);
  return { sync, state, calls, bodies, kv };
}

describe('ProgressSync', () => {
  it('online: answers use the normal answer call and nothing is queued', async () => {
    const { sync, calls } = setup();
    await sync.answer('letters.01', true);
    expect(calls).toEqual(['answer letters.01']);
    expect(await sync.queued()).toEqual([]);
  });

  it('offline: answers are queued, then sent with the position on reconnect', async () => {
    const t = setup({ online: false });
    await t.sync.answer('letters.01', true);
    await t.sync.answer('letters.02', false);
    await t.sync.push(rec('ba', 6));
    expect(t.calls).toEqual([]);

    t.state.online = true;
    await t.sync.push(rec('ta', 6));
    expect(t.bodies).toEqual([{ position: { lesson_id: 'ta' }, answers: [{ item_key: 'letters.01', correct: true }, { item_key: 'letters.02', correct: false }], stars: 6, sync_id: 'id1' }]);
    expect(await t.sync.queued()).toEqual([]);
  });

  it('an answer the server refuses (not reached yet) is queued for the next sync', async () => {
    const t = setup({ answerFails: true });
    await t.sync.answer('short_vowels.03', true);
    expect(await t.sync.queued()).toEqual([{ item_key: 'short_vowels.03', correct: true }]);
  });

  it('a failed sync is retried with the same id and the same answers, even if more were queued meanwhile', async () => {
    const t = setup({ online: false });
    await t.sync.answer('letters.01', true);
    t.state.online = true;
    t.state.syncFails = true;
    await t.sync.push(rec('ba'));
    t.state.online = false;
    await t.sync.answer('letters.02', true);
    t.state.online = true;
    t.state.syncFails = false;
    await t.sync.push(rec('ta'));
    expect(t.bodies.map((b) => [b.sync_id, b.answers.map((a) => a.item_key)])).toEqual([['id1', ['letters.01']], ['id1', ['letters.01']]]);
    // The later answer stays queued and goes in its own batch.
    expect(await t.sync.queued()).toEqual([{ item_key: 'letters.02', correct: true }]);
    await t.sync.push(rec('ta'));
    expect(t.bodies.at(-1)).toMatchObject({ sync_id: 'id2', answers: [{ item_key: 'letters.02' }] });
  });

  it('never sends a position behind the server’s', async () => {
    const t = setup({ server: { step: 0, item: 13 } });
    await t.sync.rememberServer({ step: 0, item: 13 }); // sad
    await t.sync.push(rec('ba'));
    expect(t.bodies[0].position.lesson_id).toBe('sad');
    await t.sync.push(rec('ta'));
    expect(t.bodies[1].position.lesson_id).toBe('sad');
  });

  it('runs calls in order: a position sync before a later answer', async () => {
    const t = setup();
    void t.sync.push(rec('ta'));
    await t.sync.answer('letters.03', true);
    expect(t.calls).toEqual(['sync ta', 'answer letters.03']);
  });
});
