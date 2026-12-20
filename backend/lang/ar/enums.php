<?php

return [
    'UserRole' => ['student' => 'طالب', 'parent' => 'وليّ أمر', 'tutor' => 'معلم', 'scholar' => 'عالِم', 'admin' => 'مدير'],
    'LearnerType' => ['professional' => 'مهني', 'child' => 'طفل', 'general' => 'متعلم عام'],
    'CourseLevel' => ['beginner' => 'مبتدئ', 'intermediate' => 'متوسط', 'advanced' => 'متقدم'],
    'CohortStatus' => ['draft' => 'مسودة', 'open' => 'مفتوحة', 'full' => 'مكتملة', 'running' => 'جارية', 'completed' => 'منتهية', 'cancelled' => 'ملغاة'],
    'EnrollmentStatus' => ['pending' => 'قيد الانتظار', 'active' => 'نشط', 'completed' => 'مكتمل', 'cancelled' => 'ملغى', 'refunded' => 'مسترد'],
    'LiveSessionStatus' => ['scheduled' => 'مجدولة', 'live' => 'مباشرة', 'ended' => 'انتهت', 'cancelled' => 'ملغاة'],
    'OrderStatus' => ['pending' => 'بانتظار الدفع', 'paid' => 'مدفوع', 'failed' => 'فشل', 'cancelled' => 'ملغى', 'refunded' => 'مسترد', 'partially_refunded' => 'مسترد جزئياً'],
    'PaymentStatus' => ['initiated' => 'بدأت', 'pending' => 'قيد المعالجة', 'captured' => 'مكتملة', 'failed' => 'فشلت', 'cancelled' => 'ملغاة', 'refunded' => 'مستردة'],
    'PaymentMethod' => ['mada' => 'مدى', 'visa' => 'فيزا', 'mastercard' => 'ماستركارد', 'applepay' => 'Apple Pay'],
    'RefundStatus' => ['requested' => 'مطلوب', 'processing' => 'قيد المعالجة', 'completed' => 'مكتمل', 'failed' => 'فشل'],
    'InvoiceType' => ['invoice' => 'فاتورة', 'credit_note' => 'إشعار دائن'],
    'QuizKind' => ['practice' => 'تدريب', 'exam' => 'اختبار'],
    'CohortAudience' => ['mixed' => 'مختلطة', 'men' => 'للرجال فقط', 'women' => 'للنساء فقط'],
    'Gender' => ['male' => 'ذكر', 'female' => 'أنثى'],
    'CefrLevel' => [
        'A1' => 'مبتدئ',
        'A2' => 'أساسي',
        'B1' => 'متوسط',
        'B2' => 'فوق المتوسط',
        'C1' => 'متقدم',
        'C2' => 'متمكّن',
    ],
    'CredentialStatus' => ['pending' => 'بانتظار المراجعة', 'verified' => 'موثّق', 'rejected' => 'غير مقبول'],
    'PayoutStatus' => ['pending' => 'قيد الانتظار', 'approved' => 'معتمد', 'paid' => 'مدفوع (تجريبي)'],
    'AppScope' => ['quran' => 'لسان القرآن', 'pro' => 'لسان المهني', 'both' => 'كلا التطبيقين'],
];
