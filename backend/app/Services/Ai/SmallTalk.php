<?php

namespace App\Services\Ai;

/**
 * Recognises messages to the Islamic teacher that are not questions about Islam: a greeting, "ok" or "thank you",
 * and questions about the tutor itself ("can I ask you anything?", "what is approved?"). They get a fixed reply that
 * lists the approved topics instead of the "nothing approved covers this" refusal. No model call, no generated text.
 *
 * Only used after retrieval found no approved source, so a real question that matches approved content is always
 * answered from it, even if it also contains one of these words.
 */
class SmallTalk
{
    public const SALAM = 'salam';

    public const GREETING = 'greeting';

    public const THANKS = 'thanks';

    public const HELP = 'help';

    private const SALAM_PATTERN = '/^(as+[\s-]?salam|assalam|salam|السلام عليكم|سلام)/u';

    private const GREETING_PATTERN = '/^(hi|hello|hey|good (morning|afternoon|evening)|مرحبا|اهلا|صباح الخير|مساء الخير)\b/u';

    private const THANKS_PATTERN = '/^(ok|okay|k|fine|alright|cool|great|nice|thanks?|thank you|thx|jazak ?allah\w*|jzk|شكرا|جزاك الله\w*|حسنا|طيب|تمام|ٹھیک ہے|شکریہ|اچھا)\b/u';

    private const HELP_PATTERN = '/(can i ask|what can you|what do you (know|cover|teach)|what (topics|lessons|subjects)|which (topics|lessons)|list (of )?(the )?(topics|lessons)|approved|who are you|what are you|how do(es)? (this|you|it) work|ماذا تعرف|ما المواضيع|ماذا يمكنك|من انت|كيف تعمل|کیا پوچھ|آپ کون|کون سے موضوعات)/u';

    public function __construct(private SourceRetriever $retriever) {}

    /** @return self::SALAM|self::GREETING|self::THANKS|self::HELP|null */
    public function detect(string $text): ?string
    {
        $normalised = trim((string) preg_replace('/[^\p{L}\p{N}\s-]+/u', ' ', $this->retriever->normalise($text)));
        $words = count(preg_split('/\s+/u', $normalised, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        if ($words === 0 || $words > 25) {
            return null;
        }
        if (preg_match(self::HELP_PATTERN, $normalised)) {
            return self::HELP;
        }
        if ($words <= 6 && preg_match(self::SALAM_PATTERN, $normalised)) {
            return self::SALAM;
        }
        if ($words <= 6 && preg_match(self::GREETING_PATTERN, $normalised)) {
            return self::GREETING;
        }
        if ($words <= 5 && preg_match(self::THANKS_PATTERN, $normalised)) {
            return self::THANKS;
        }

        return null;
    }
}
