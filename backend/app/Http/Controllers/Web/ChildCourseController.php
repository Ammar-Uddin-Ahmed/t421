<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\Cohort;
use App\Services\ChildCourseService;
use App\Services\Payments\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** A parent adds a course for their child: pick a course and group here, then pay at the usual checkout. */
class ChildCourseController extends Controller
{
    public function __construct(private ChildCourseService $courses) {}

    public function index(ChildProfile $child): View
    {
        Gate::authorize('view', $child);
        abort_unless($this->courses->canAdd($child), 404);

        return view('parent.child-courses', [
            'child' => $child,
            'courses' => $this->courses->available($child),
        ]);
    }

    public function store(Request $request, ChildProfile $child, PaymentService $payments): RedirectResponse
    {
        Gate::authorize('view', $child);
        abort_unless($this->courses->canAdd($child), 404);
        $data = $request->validate(['cohort_id' => ['required', 'integer', 'exists:cohorts,id']]);

        $order = $payments->createOrder($request->user(), Cohort::query()->findOrFail($data['cohort_id']), $child);

        return redirect()->route('checkout.show', $order);
    }
}
