<?php

/*
 * F-090: every third-party service the Lisan apps can contact, published on /third-parties (both websites) and in
 * docs/research/42. Keep this list true: ThirdPartyInventoryTest fails if a page links to a host not listed here.
 *
 * when = when the service is contacted; child = whether it can be reached in a child or parent flow.
 * The apps contain no advertising, analytics, tracking or crash-reporting SDK (checked 2026-12-10).
 */
return [
    'services' => [
        [
            'name' => 'Alinma Pay',
            'hosts' => ['alinmapay.com.sa'],
            'purpose' => 'Card payment for adult course orders (sandbox only today).',
            'when' => 'Only when an adult learner pays for a course.',
            'child' => false,
        ],
        [
            'name' => 'Jitsi Meet (meet.jit.si)',
            'hosts' => ['meet.jit.si'],
            'purpose' => 'Live video classes.',
            'when' => 'Switched off. Live classes stay off until a provider is chosen and its data agreement is reviewed by counsel. Child accounts can never join.',
            'child' => false,
        ],
        [
            'name' => 'YouTube (privacy-enhanced mode)',
            'hosts' => ['youtube-nocookie.com', 'youtube.com', 'youtu.be'],
            'purpose' => 'Lesson videos, when staff link a lesson to a YouTube video.',
            'when' => 'Only after the learner presses play on a lesson video hosted on YouTube. Never shown to child accounts.',
            'child' => false,
        ],
        [
            'name' => 'Vimeo',
            'hosts' => ['player.vimeo.com', 'vimeo.com'],
            'purpose' => 'Lesson videos, when staff link a lesson to a Vimeo video.',
            'when' => 'Only after the learner presses play on a lesson video hosted on Vimeo (do-not-track mode). Never shown to child accounts.',
            'child' => false,
        ],
        [
            'name' => 'Tanzil Project',
            'hosts' => ['tanzil.net'],
            'purpose' => 'Source of the Quran text. Only a link on the credits page; the text itself is stored on our servers.',
            'when' => 'Only if a visitor follows the link.',
            'child' => false,
        ],
        [
            'name' => 'OpenAI Whisper (speech-to-text)',
            'hosts' => ['api.openai.com'],
            'purpose' => 'Turns a learner\'s recording into text so the app can show which words were heard (speech practice, voice search and voice commands).',
            'when' => 'Switched off until the voice features are approved. Then only from our server, only for adult learners who turned on speech checking. Recordings from child accounts are never sent.',
            'child' => false,
        ],
    ],

    /* Hosts that appear in code but are never contacted by a visitor's browser or device (documentation, XML namespaces). */
    'not_contacted' => ['w3.org', 'example.test', 'example.com'],
];
