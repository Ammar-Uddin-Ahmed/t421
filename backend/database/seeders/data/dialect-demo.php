<?php

/**
 * DEMO everyday phrases for the variety course skeletons (lisan:seed-dialect-demo; F-030, F-031, F-032).
 *
 * Arabic language only: greetings, thanks, directions and shopping. No religious content, no Quran, no du'a.
 * Written by software, so every phrase is saved as an unreviewed DRAFT: learners see nothing until a qualified
 * native reviewer per accent publishes it in the admin.
 *
 * varieties: dialect code => [English name, Arabic name] (the dialect rows come from DialectSeeder).
 * a1: modules => lessons => phrases; each phrase has its meaning [en, ar] and one [text, transliteration] per variety.
 * outline: the later CEFR levels, structure only (module titles [en, ar]); their lessons are placeholders.
 */
return [
    'varieties' => [
        'msa' => ['Modern Standard Arabic', 'العربية الفصحى'],
        'gulf' => ['Gulf Arabic', 'العربية الخليجية'],
        'levantine' => ['Levantine Arabic', 'العربية الشامية'],
        'egyptian' => ['Egyptian Arabic', 'العربية المصرية'],
        'maghrebi' => ['Maghrebi Arabic', 'العربية المغاربية'],
    ],

    'a1' => [
        [
            'title' => ['Greetings', 'التحيات'],
            'lessons' => [
                [
                    'title' => ['Hello and how are you', 'مرحبًا وكيف حالك'],
                    'phrases' => [
                        [
                            'meaning' => ['Hello', 'مرحبًا'],
                            'msa' => ['مرحبًا', 'marḥaban'],
                            'gulf' => ['هلا', 'hala'],
                            'levantine' => ['مرحبا', 'marḥaba'],
                            'egyptian' => ['أهلًا', 'ahlan'],
                            'maghrebi' => ['أهلا', 'ahlan'],
                        ],
                        [
                            'meaning' => ['How are you?', 'كيف حالك؟'],
                            'msa' => ['كيف حالك؟', 'kayfa ḥāluk?'],
                            'gulf' => ['شلونك؟', 'shlōnak?'],
                            'levantine' => ['كيفك؟', 'kīfak?'],
                            'egyptian' => ['إزيك؟', 'izzayyak?'],
                            'maghrebi' => ['كي داير؟', 'kī dāyer?'],
                        ],
                    ],
                ],
                [
                    'title' => ['Saying thank you', 'الشكر'],
                    'phrases' => [
                        [
                            'meaning' => ['Thank you', 'شكرًا'],
                            'msa' => ['شكرًا', 'shukran'],
                            'gulf' => ['مشكور', 'mashkūr'],
                            'levantine' => ['يسلمو', 'yislamu'],
                            'egyptian' => ['متشكر', 'mutashakkir'],
                            'maghrebi' => ['شكرا بزاف', 'shukran bezzāf'],
                        ],
                    ],
                ],
            ],
        ],
        [
            'title' => ['Getting around', 'التنقل'],
            'lessons' => [
                [
                    'title' => ['Asking the way', 'السؤال عن الطريق'],
                    'phrases' => [
                        [
                            'meaning' => ['Where is the market?', 'أين السوق؟'],
                            'msa' => ['أين السوق؟', 'ayna as-sūq?'],
                            'gulf' => ['وين السوق؟', 'wēn as-sūg?'],
                            'levantine' => ['وين السوق؟', 'wēn es-sū’?'],
                            'egyptian' => ['فين السوق؟', 'fēn es-sū’?'],
                            'maghrebi' => ['فين السوق؟', 'fīn s-sūq?'],
                        ],
                    ],
                ],
                [
                    'title' => ['Shopping and numbers', 'التسوق والأرقام'],
                    'phrases' => [
                        [
                            'meaning' => ['How much is this?', 'بكم هذا؟'],
                            'msa' => ['بكم هذا؟', 'bikam hādhā?'],
                            'gulf' => ['بكم هذا؟', 'bikam hādha?'],
                            'levantine' => ['قديش هاد؟', '’addēsh hād?'],
                            'egyptian' => ['بكام ده؟', 'bikām da?'],
                            'maghrebi' => ['بشحال هادا؟', 'bshḥāl hāda?'],
                        ],
                        [
                            'meaning' => ['I would like three, please', 'أريد ثلاثة من فضلك'],
                            'msa' => ['أريد ثلاثة من فضلك', 'urīdu thalāthatan min faḍlik'],
                            'gulf' => ['أبي ثلاثة لو سمحت', 'abī thalātha law samaḥt'],
                            'levantine' => ['بدي تلاتة لو سمحت', 'biddi tlēte law samaḥt'],
                            'egyptian' => ['عايز تلاتة لو سمحت', '‘āyez talāta law samaḥt'],
                            'maghrebi' => ['بغيت تلاتة عافاك', 'bghīt tlāta ‘afāk'],
                        ],
                    ],
                ],
            ],
        ],
    ],

    'outline' => [
        'A2' => [
            ['Daily routines', 'الروتين اليومي'],
            ['Work and study', 'العمل والدراسة'],
        ],
    ],
];
