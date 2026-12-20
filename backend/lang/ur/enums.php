<?php

return [
    'UserRole' => ['student' => 'طالب علم', 'parent' => 'والدین', 'tutor' => 'استاد', 'scholar' => 'عالم', 'admin' => 'منتظم'],
    'LearnerType' => ['professional' => 'پیشہ ور', 'child' => 'بچہ (ادارے کے ذریعے)', 'general' => 'عام طالب علم'],
    'CourseLevel' => ['beginner' => 'مبتدی', 'intermediate' => 'درمیانہ', 'advanced' => 'اعلیٰ'],
    'CohortStatus' => ['draft' => 'مسودہ', 'open' => 'کھلا', 'full' => 'بھرا ہوا', 'running' => 'جاری', 'completed' => 'مکمل', 'cancelled' => 'منسوخ'],
    'EnrollmentStatus' => ['pending' => 'زیرِ التوا', 'active' => 'فعال', 'completed' => 'مکمل', 'cancelled' => 'منسوخ', 'refunded' => 'رقم واپس'],
    'LiveSessionStatus' => ['scheduled' => 'طے شدہ', 'live' => 'براہِ راست', 'ended' => 'ختم', 'cancelled' => 'منسوخ'],
    'OrderStatus' => ['pending' => 'ادائیگی کا منتظر', 'paid' => 'ادا شدہ', 'failed' => 'ناکام', 'cancelled' => 'منسوخ', 'refunded' => 'رقم واپس', 'partially_refunded' => 'جزوی رقم واپس'],
    'PaymentStatus' => ['initiated' => 'شروع', 'pending' => 'زیرِ عمل', 'captured' => 'ادا شدہ', 'failed' => 'ناکام', 'cancelled' => 'منسوخ', 'refunded' => 'رقم واپس'],
    'PaymentMethod' => ['mada' => 'mada', 'visa' => 'Visa', 'mastercard' => 'Mastercard', 'applepay' => 'Apple Pay'],
    'RefundStatus' => ['requested' => 'درخواست شدہ', 'processing' => 'زیرِ عمل', 'completed' => 'مکمل', 'failed' => 'ناکام'],
    'InvoiceType' => ['invoice' => 'انوائس', 'credit_note' => 'کریڈٹ نوٹ'],
    'QuizKind' => ['practice' => 'مشق', 'exam' => 'امتحان'],
    'CohortAudience' => ['mixed' => 'مخلوط', 'men' => 'صرف مرد', 'women' => 'صرف خواتین'],
    'Gender' => ['male' => 'مرد', 'female' => 'عورت'],
    'CefrLevel' => [
        'A1' => 'مبتدی',
        'A2' => 'ابتدائی',
        'B1' => 'درمیانہ',
        'B2' => 'بالائی درمیانہ',
        'C1' => 'اعلیٰ',
        'C2' => 'ماہر',
    ],
    'CredentialStatus' => ['pending' => 'جانچ کا منتظر', 'verified' => 'تصدیق شدہ', 'rejected' => 'قبول نہیں'],
    'PayoutStatus' => ['pending' => 'زیرِ التوا', 'approved' => 'منظور شدہ', 'paid' => 'ادا شدہ (ٹیسٹ)'],
    'AppScope' => ['quran' => 'لسان قرآن', 'pro' => 'لسان پرو', 'both' => 'دونوں ایپس'],
];
