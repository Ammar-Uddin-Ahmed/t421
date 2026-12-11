<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\TranscriptService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TranscriptController extends Controller
{
    public function __invoke(Request $request, TranscriptService $transcripts): View
    {
        return view('transcript', [
            'user' => $request->user(),
            'courses' => $transcripts->forUser($request->user()),
        ]);
    }
}
