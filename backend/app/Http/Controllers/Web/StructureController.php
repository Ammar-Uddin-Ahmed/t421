<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\PlacementService;
use App\Support\ArabicAlphabet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Arabic structure on the websites: alphabet (F-033), placement test (F-034) with CEFR-level course suggestions (F-035). */
class StructureController extends Controller
{
    public function alphabet(): View
    {
        return view('alphabet', ['letters' => ArabicAlphabet::letters()]);
    }

    public function placement(Request $request, PlacementService $placement): View
    {
        $latest = $placement->latest($request->user());

        return view('placement', [
            'available' => $placement->isAvailable(),
            'paper' => $placement->paper(),
            'latest' => $latest,
            'courses' => $latest ? $placement->coursesFor($latest->recommended_level) : collect(),
            'justTaken' => (bool) session('placement_done'),
        ]);
    }

    public function submitPlacement(Request $request, PlacementService $placement): RedirectResponse
    {
        $data = $request->validate(['answers' => ['present', 'array'], 'answers.*' => ['nullable', 'integer', 'min:0', 'max:5']]);
        $placement->grade($request->user(), $data['answers']);

        return redirect()->route('placement')->with('placement_done', true);
    }
}
