<?php

return [
    'LearnerType' => ['professional' => 'Professional', 'child' => 'Child (via institute)', 'general' => 'General learner'],
    'OrderStatus' => ['partially_refunded' => 'Partially refunded'],
    'PaymentStatus' => ['captured' => 'Paid'],
    'PaymentMethod' => ['mada' => 'mada', 'visa' => 'Visa', 'mastercard' => 'Mastercard', 'applepay' => 'Apple Pay'],
    'InvoiceType' => ['invoice' => 'Invoice', 'credit_note' => 'Credit note'],
    'CohortAudience' => ['mixed' => 'Mixed', 'men' => 'men only', 'women' => 'women only'],
    'QuizKind' => ['practice' => 'Practice', 'exam' => 'Exam'],
    'CefrLevel' => [
        'A1' => 'Beginner',
        'A2' => 'Elementary',
        'B1' => 'Intermediate',
        'B2' => 'Upper intermediate',
        'C1' => 'Advanced',
        'C2' => 'Proficient',
    ],
    'CredentialStatus' => ['pending' => 'Waiting for check', 'verified' => 'Verified', 'rejected' => 'Not accepted'],
    'PayoutStatus' => ['pending' => 'Pending', 'approved' => 'Approved', 'paid' => 'Paid (test)'],
    'AppScope' => ['quran' => 'Lisan Quran', 'pro' => 'Lisan Pro', 'both' => 'Both apps'],
];
