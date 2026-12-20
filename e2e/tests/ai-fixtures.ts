import { setFlag, tinker } from './support';

/**
 * Fixtures for the AI tutor (F-060, F-037, F-093). The e2e backend runs with LISAN_AI_DRIVER=fake, so answers come
 * from App\Services\Ai\FakeAiClient and no model is called. Every text is fake E2E text: no religious wording is typed.
 */

/** A question the fake answers from source [1] once a matching item is published. */
export const AI_TOPIC = 'Zephyrine';

/** A published E2E content item whose title matches AI_TOPIC (no source, area akhlaq). Returns its id. */
export function publishedAiItem(): number {
  const out = tinker(
    `App\\Models\\ContentItem::where('title_en','like','E2E AI ITEM%')->delete();` +
      `$i=App\\Models\\ContentItem::create(['area'=>'akhlaq','title_en'=>'E2E AI ITEM ${AI_TOPIC}','body'=>['en'=>'E2E TEST BODY about ${AI_TOPIC}, not religious text'],'audience'=>'all','depicts'=>'none']);` +
      `$i->forceFill(['status'=>'published','published_at'=>now()])->save();echo $i->id;`,
  );
  return Number(out.split(/\s+/).pop());
}

export function aiOn(): void {
  setFlag('ai_tutor', true);
}

export function cleanUpAi(): void {
  tinker(`App\\Models\\ContentItem::where('title_en','like','E2E AI ITEM%')->delete();`);
  setFlag('ai_tutor', false);
  setFlag('scholar_questions', false);
}
