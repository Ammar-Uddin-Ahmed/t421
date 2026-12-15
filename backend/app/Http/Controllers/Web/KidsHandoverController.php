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

    /** ?then=add-course: after the password, the parent lands on the course picker for this child. */
    public function showExit(Request $request): View
    {
        $child = $this->handover->profileOf($request->user());
        abort_if($child === null, 404);

        return view('kids.grown-ups', ['child' => $child, 'then' => $request->query('then') === 'add-course' ? 'add-course' : null]);
    }

    public function exit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'max:200'],
            'then' => ['nullable', 'in:add-course'],
        ]);
        $child = $this->handover->profileOf($request->user());
        abort_if($child === null, 404);
        $guardian = $this->handover->exit($request->user(), $data['password']);

        Auth::guard('web')->login($guardian);
        $request->session()->regenerate();

        if (($data['then'] ?? null) === 'add-course' && app(ChildCourseService::class)->canAdd($child)) {
            return redirect()->route('parent.children.courses', $child);
        }

        return redirect()->route('parent.children.show', $child);
    }
}
