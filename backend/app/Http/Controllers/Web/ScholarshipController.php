<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Scholarship;
use App\Services\ScholarshipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F-098: an adult learner asks for a scholarship for one course and sees the decision. Behind the scholarships flag. */
class ScholarshipController extends Controller
{
    public function __construct(private ScholarshipService $scholarships) {}

    public function show(Request $request, Course $course): View
    {
        abort_unless($course->is_published, 404);

        return view('scholarships.show', [
            'course' => $course,
            'requests' => Scholarship::where('user_id', $request->user()->id)->where('course_id', $course->id)->latest()->get(),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_published, 404);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:600']]);
        $this->scholarships->apply($request->user(), $course, $data['reason'] ?? null);

        return redirect()->route('scholarships.show', $course)->with('status', __('Your request is sent. We will tell you the decision here.'));
    }

    public function withdraw(Request $request, Scholarship $scholarship): RedirectResponse
    {
        $this->scholarships->withdraw($scholarship, $request->user());

        return redirect()->route('scholarships.show', $scholarship->course)->with('status', __('Your request is withdrawn.'));
    }
}
