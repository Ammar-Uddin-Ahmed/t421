<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Services\ChildCourseService;
use App\Services\KidsHandoverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Kids hand-over on both websites: the parent's browser switches to the child, and back with the parent's password. */
class KidsHandoverController extends Controller
{
    public function __construct(private KidsHandoverService $handover) {}

    public function start(Request $request, ChildProfile $child): RedirectResponse
    {
        Gate::authorize('view', $child);
        $learner = $this->handover->start($request->user(), $child);

        Auth::guard('web')->login($learner);
        $request->session()->regenerate();

        return redirect()->route('kids.home');
    }

    /** ?then=add-course: after the password, the parent lands on the course picker; ?then=switch: on the child picker. */
    public function showExit(Request $request): View
    {
        $child = $this->handover->profileOf($request->user());
        abort_if($child === null, 404);
        $then = $request->query('then');

        return view('kids.grown-ups', ['child' => $child, 'then' => in_array($then, ['add-course', 'switch'], true) ? $then : null]);
    }

    /**
     * Switch child: the parent (already back on their own account, after their password) picks the child to hand the
     * device to. The child they just left is first and marked, so the last active child stays the default.
     */
    public function switchChild(Request $request): View
    {
        abort_if($request->user()->isMinor(), 403);
        $from = (int) $request->session()->get('kids_switch_from');
        $children = $request->user()->children()->orderBy('nickname')->get()->sortByDesc(fn (ChildProfile $c): bool => $c->id === $from)->values();

        return view('kids.switch', ['children' => $children, 'from' => $from]);
    }

    public function exit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'max:200'],
            'then' => ['nullable', 'in:add-course,switch'],
        ]);
        $child = $this->handover->profileOf($request->user());
        abort_if($child === null, 404);
        $guardian = $this->handover->exit($request->user(), $data['password']);

        Auth::guard('web')->login($guardian);
        $request->session()->regenerate();

        // Switch child (from the Qaida player's grown-ups gate): the parent picks which child opens next.
        if (($data['then'] ?? null) === 'switch') {
            return redirect()->route('kids.switch')->with('kids_switch_from', $child->id);
        }

        if (($data['then'] ?? null) === 'add-course' && app(ChildCourseService::class)->canAdd($child)) {
            return redirect()->route('parent.children.courses', $child);
        }

        return redirect()->route('parent.children.show', $child);
    }
}
