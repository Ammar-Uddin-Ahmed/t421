<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\TeacherRating;
use App\Services\TeacherRatingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** F-111 rate a teacher or scholar after a live class, a graded assignment or an expert session. */
class RatingController extends Controller
{
    public function index(Request $request, TeacherRatingService $ratings): View
    {
        return view('ratings', [
            'pending' => $ratings->pending($request->user()),
            'commentsAllowed' => ! $request->user()->isMinor(),
            'summary' => $request->user()->isTutor() || $request->user()->isScholar() ? $ratings->summaryFor($request->user()) : null,
        ]);
    }

    public function store(Request $request, TeacherRatingService $ratings): RedirectResponse
    {
        $data = $request->validate([
            'subject_type' => ['required', Rule::in(TeacherRating::SUBJECTS)],
            'subject_id' => ['required', 'integer'],
            'stars' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:'.TeacherRatingService::COMMENT_MAX],
        ]);

        $rating = $ratings->rate($request->user(), $data['subject_type'], (int) $data['subject_id'], (int) $data['stars'], $data['comment'] ?? null);

        return redirect()->route('ratings')->with('status', $rating->status === TeacherRating::PENDING
            ? __('Thank you. Your rating counts now; your comment is shown after a moderator checks it.')
            : __('Thank you for your rating.'));
    }
}
