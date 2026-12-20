<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ReviewItem;
use App\Services\ReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** F-040 spaced repetition on the websites: one card at a time, graded with a plain form. */
class ReviewController extends Controller
{
    public function show(Request $request, ReviewService $reviews): View
    {
        return view('review', ['session' => $reviews->session($request->user())]);
    }

    public function grade(Request $request, ReviewItem $item, ReviewService $reviews): RedirectResponse
    {
        $data = $request->validate(['grade' => ['required', Rule::in(array_keys(ReviewService::GRADES))]]);
        $reviews->grade($request->user(), $item, $data['grade']);

        return redirect()->route('review');
    }
}
