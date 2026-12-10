<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TeacherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** An adult learner rates a teacher of one of their groups (F-062). Stars only. */
class TeacherRatingController extends Controller
{
    public function store(Request $request, User $tutor, TeacherService $teachers): RedirectResponse
    {
        $data = $request->validate(['stars' => ['required', 'integer', 'between:1,5']]);
        $teachers->rate($request->user(), $tutor, (int) $data['stars']);

        return back()->with('status', __('Thank you. Your rating is saved.'));
    }
}
