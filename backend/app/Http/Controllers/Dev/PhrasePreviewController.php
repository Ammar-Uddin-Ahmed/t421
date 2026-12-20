<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Local-only preview of the speaking lesson section with fixture data (nothing is read from or written to the database).
 */
class PhrasePreviewController extends Controller
{
    public function __invoke(): View
    {
        $ar = app()->getLocale() === 'ar';
        $reviewer = ['name' => 'Layla K.', 'credential' => $ar ? 'متحدثة خليجية أصلية' : 'native Gulf speaker'];

        $practice = [
            'accents' => [
                ['code' => 'gulf', 'label' => $ar ? 'الخليجية' : 'Gulf (Khaleeji)'],
                ['code' => 'egyptian', 'label' => $ar ? 'المصرية' : 'Egyptian'],
                ['code' => 'levantine', 'label' => $ar ? 'الشامية' : 'Levantine'],
            ],
            'default' => 'gulf',
            'phrases' => [
                [
                    'id' => 1, 'meaning' => $ar ? 'كم ثمن هذا؟' : 'How much is this?', 'fallback' => 'gulf',
                    'tip' => $ar ? 'في اللهجة الخليجية يمكنك استخدام كم وحدها للسؤال عن السعر.' : 'In Gulf Arabic you can use كم alone for the price.',
                    'variants' => [
                        'gulf' => [
                            'text_ar' => 'بكم هذا؟', 'transliteration' => 'bikam haatha?', 'audio_url' => null, 'reviewer' => $reviewer,
                            'words' => [['text_ar' => 'بكم', 'gloss' => $ar ? 'كم' : 'how much'], ['text_ar' => 'هذا', 'gloss' => $ar ? 'هذا (مذكر)' : 'this (masculine)']],
                        ],
                        'egyptian' => ['text_ar' => 'بكام ده؟', 'transliteration' => 'bikaam da?', 'audio_url' => null, 'reviewer' => $reviewer, 'words' => []],
                        'levantine' => ['text_ar' => 'بقديش هاد؟', 'transliteration' => 'bi-addaysh haad?', 'audio_url' => null, 'reviewer' => $reviewer, 'words' => []],
                    ],
                ],
                [
                    'id' => 2, 'meaning' => $ar ? 'أين السوق؟' : 'Where is the market?', 'fallback' => 'gulf', 'tip' => null,
                    'variants' => [
                        'gulf' => ['text_ar' => 'وين السوق؟', 'transliteration' => 'wayn as-sooq?', 'audio_url' => null, 'reviewer' => $reviewer, 'words' => []],
                    ],
                ],
            ],
        ];

        return view('dev.phrases', ['practice' => $practice]);
    }
}
