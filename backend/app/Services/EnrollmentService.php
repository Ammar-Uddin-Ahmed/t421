<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Order;
use RuntimeException;

class EnrollmentService
{
    public function __construct(private ChatService $chat) {}

    /**
     * Activate the learner's seat after a successful payment and add them to the cohort chat. A parent's order for a
     * child seats the child's learner account; children never join the group chat.
     */
    public function activateFromOrder(Order $order): Enrollment
    {
        $learner = $order->learner() ?? throw new RuntimeException("Order {$order->number} has no learner to seat.");

        $enrollment = Enrollment::updateOrCreate(
            ['user_id' => $learner->id, 'cohort_id' => $order->cohort_id],
            [
                'course_id' => $order->course_id,
                'order_id' => $order->id,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => now(),
            ],
        );

        if (! $learner->isMinor()) {
            $conversation = $this->chat->cohortConversation($order->cohort);
            $this->chat->addParticipant($conversation, $learner, 'student');
        }

        return $enrollment;
    }

    public function cancelForOrder(Order $order, EnrollmentStatus $status = EnrollmentStatus::Refunded): void
    {
        $order->enrollment?->update(['status' => $status]);
    }
}
