<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ExpertBooking;
use App\Models\ExpertSlot;
use App\Models\User;
use App\Services\AppProfile;
use App\Services\ExpertBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** F-110 expert booking on both websites. Behind the expert_booking flag; child accounts refused by the adult rule. */
class ExpertController extends Controller
{
    public function __construct(private ExpertBookingService $bookings) {}

    public function index(Request $request, AppProfile $profile): View
    {
        return view('experts.index', [
            'experts' => $this->bookings->experts(ExpertBookingService::appFor($profile)),
            'bookings' => $this->bookings->forLearner($request->user()),
        ]);
    }

    public function show(User $expert, AppProfile $profile): View
    {
        $slots = $this->bookings->openSlots($expert, ExpertBookingService::appFor($profile));
        abort_if($slots === [] && ! $expert->isTutor(), 404);

        return view('experts.show', ['expert' => $expert->load('tutorProfile'), 'slots' => $slots]);
    }

    public function book(Request $request, User $expert, AppProfile $profile): RedirectResponse
    {
        $data = $request->validate([
            'slot_id' => ['required', 'integer'],
            'topic' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $slot = ExpertSlot::query()->where('expert_id', $expert->id)->bookableIn(ExpertBookingService::appFor($profile))->find($data['slot_id']);
        if ($slot === null) {
            $alreadyMine = ExpertBooking::query()->where('expert_slot_id', $data['slot_id'])->where('learner_id', $request->user()->id)
                ->where('status', ExpertBooking::REQUESTED)->whereHas('slot', fn ($q) => $q->where('expert_id', $expert->id))->exists();
            if ($alreadyMine) {
                return redirect()->route('experts.index')->with('status', __('Request sent. The expert will confirm or decline it.'));
            }
            throw ValidationException::withMessages(['slot' => __('This time is no longer free. Please choose another.')]);
        }
        $this->bookings->request($request->user(), $slot, $data['topic']);

        return redirect()->route('experts.index')->with('status', __('Request sent. The expert will confirm or decline it.'));
    }

    public function cancel(Request $request, ExpertBooking $booking): RedirectResponse
    {
        $this->bookings->cancel($request->user(), $booking);

        return redirect()->route('experts.index')->with('status', __('Booking cancelled.'));
    }

    public function join(Request $request, ExpertBooking $booking): RedirectResponse
    {
        try {
            return redirect()->away($this->bookings->joinUrl($request->user(), $booking));
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }
    }
}
