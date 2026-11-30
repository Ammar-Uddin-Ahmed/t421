<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Order;

class EnrollmentService
{
    public function __construct(private ChatService $chat) {}

    /**
     * Activate the learner's seat after a successful payment and add them to the cohort chat.
     */
    public function activateFromOrder(Order $order): Enrollment
    {
        $enrollment = Enrollment::updateOrCreate(
            ['user_id' => $order->user_id, 'cohort_id' => $order->cohort_id],
            [
                'course_id' => $order->course_id,
                'order_id' => $order->id,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => now(),
            ],
        );

        $conversation = $this->chat->cohortConversation($order->cohort);
        $this->chat->addParticipant($conversation, $order->user, 'student');

        return $enrollment;
    }

    public function cancelForOrder(Order $order, EnrollmentStatus $status = EnrollmentStatus::Refunded): void
    {
        $order->enrollment?->update(['status' => $status]);
    }
}
