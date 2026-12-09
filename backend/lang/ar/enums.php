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
];
