<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExpertBooking;
use App\Models\ExpertSlot;
use App\Models\User;
use App\Services\AppProfile;
use App\Services\ExpertBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** F-110 expert booking for the apps. Behind the expert_booking flag and the adult rule (child accounts refused). */
class ExpertBookingController extends Controller
{
    public function __construct(private ExpertBookingService $bookings) {}

    public function experts(AppProfile $profile): JsonResponse
    {
        return response()->json(['data' => $this->bookings->experts(ExpertBookingService::appFor($profile))]);
    }

    public function slots(User $expert, AppProfile $profile): JsonResponse
    {
        return response()->json(['data' => $this->bookings->openSlots($expert, ExpertBookingService::appFor($profile))]);
    }

    public function book(Request $request, ExpertSlot $slot, AppProfile $profile): JsonResponse
    {
        $app = ExpertBookingService::appFor($profile);
        abort_if($app !== null && $slot->app !== null && $slot->app !== $app, 404);
        $data = $request->validate(['topic' => ['required', 'string', 'min:5', 'max:500']]);
        $booking = $this->bookings->request($request->user(), $slot, $data['topic']);

        return response()->json(['data' => $this->bookings->present($booking->load('slot.expert')), 'message' => __('Request sent. The expert will confirm or decline it.')], 201);
    }

    public function mine(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->bookings->forLearner($request->user())]);
    }

    public function cancel(Request $request, ExpertBooking $booking): JsonResponse
    {
        $this->bookings->cancel($request->user(), $booking);

        return response()->json(['data' => $this->bookings->present($booking->fresh(['slot.expert'])), 'message' => __('Booking cancelled.')]);
    }

    public function join(Request $request, ExpertBooking $booking): JsonResponse
    {
        return response()->json(['data' => ['join_url' => $this->bookings->joinUrl($request->user(), $booking)]]);
    }
}
