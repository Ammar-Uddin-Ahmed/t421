<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LiveSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\LiveSessionResource;
use App\Models\LiveSession;
use App\Services\AppProfile;
use App\Services\LiveSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LiveSessionController extends Controller
{
    public function __construct(private LiveSessionService $live) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $scope = $request->query('scope', 'upcoming');

        if ($user->isMinor()) {
            return LiveSessionResource::collection(collect());
        }

        $cohortIds = $user->isTutor()
            ? $user->taughtCohorts()->pluck('id')
            : $user->activeEnrollments()->pluck('cohort_id');

        $sessions = LiveSession::query()
            ->whereIn('cohort_id', $cohortIds)
            ->with(['tutor', 'cohort.course.track'])
            ->when($scope === 'past',
                fn ($q) => $q->where(fn ($w) => $w->where('status', LiveSessionStatus::Ended)->orWhere('starts_at', '<', now()->subHours(2)))->latest('starts_at'),
                fn ($q) => $q->upcoming())
            ->limit(50)
            ->get()
            // F-104: each app lists the classes of the courses it shows.
            ->filter(fn (LiveSession $session): bool => app(AppProfile::class)->showsCourse($session->cohort?->course))
            ->values();

        return LiveSessionResource::collection($sessions);
    }

    public function join(Request $request, LiveSession $liveSession): JsonResponse
    {
        $user = $request->user();
        abort_if($user->isMinor(), 403, __('Live classes are not available for child accounts.'));

        $allowed = $user->isAdmin()
            || $liveSession->tutor_id === $user->id
            || $user->isEnrolledIn($liveSession->cohort);

        abort_unless($allowed, 403);

        if (! $liveSession->isJoinable() && $liveSession->tutor_id !== $user->id) {
            return response()->json(['message' => __('This session is not open yet. You can join 10 minutes before it starts.')], 409);
        }

        return response()->json(['join_url' => $this->live->joinUrlFor($liveSession, $user)]);
    }
}
