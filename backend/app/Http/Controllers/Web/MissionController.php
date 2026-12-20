<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Mission;
use App\Services\MissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** F-114 missions: learners and parents see theirs; teachers set them for a class, parents for the family. */
class MissionController extends Controller
{
    public function index(Request $request, MissionService $missions): View
    {
        return view('missions', ['missions' => $missions->forLearner($request->user()), 'canCreateFamily' => $request->user()->isParent()]);
    }

    public function storeForCohort(Request $request, Cohort $cohort, MissionService $missions): RedirectResponse
    {
        abort_unless($request->user()->isTutor() && $cohort->tutor_id === $request->user()->id, 403);

        $data = $this->validated($request);
        $request->validate([
            'team_names' => ['nullable', 'array', 'max:'.MissionService::MAX_TEAMS],
            'team_names.*' => ['nullable', 'string', 'max:40'],
            'team_of' => ['nullable', 'array'],
            'team_of.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $missions->createForCohort($request->user(), $cohort, $data, $this->teams($request));

        return redirect()->route('teach.cohort', $cohort)->with('status', __('Mission set.'));
    }

    public function storeForFamily(Request $request, MissionService $missions): RedirectResponse
    {
        $missions->createForFamily($request->user(), $this->validated($request));

        return redirect()->route('missions')->with('status', __('Mission set.'));
    }

    /** @return array{title: string, metric: string, goal: int, starts_at: string, ends_at: string, season: ?string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'metric' => ['required', Rule::in([Mission::METRIC_LESSONS, Mission::METRIC_ACTIVE_DAYS])],
            'goal' => ['required', 'integer', 'between:1,1000'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'season' => ['nullable', Rule::in(Mission::SEASONS)],
        ]);

        return [
            'title' => $data['title'], 'metric' => $data['metric'], 'goal' => (int) $data['goal'], 'season' => $data['season'] ?? null,
            'starts_at' => $data['starts_on'].' 00:00:00', 'ends_at' => $data['ends_on'].' 23:59:59',
        ];
    }

    /**
     * Teams from the form: team_names[i] and team_of[user_id] = i (empty = no team).
     *
     * @return list<array{name: string, user_ids: list<int>}>
     */
    private function teams(Request $request): array
    {
        $names = array_values(array_filter((array) $request->input('team_names', []), fn ($n): bool => filled($n)));
        if ($names === []) {
            return [];
        }

        $teams = array_map(fn (string $name): array => ['name' => $name, 'user_ids' => []], $names);
        foreach ((array) $request->input('team_of', []) as $userId => $index) {
            if ($index !== null && $index !== '' && isset($teams[(int) $index])) {
                $teams[(int) $index]['user_ids'][] = (int) $userId;
            }
        }

        return $teams;
    }
}
