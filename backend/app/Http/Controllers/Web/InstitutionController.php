<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Services\InstitutionService;
use App\Services\Standards\OneRosterExport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** F-072 institution portal for an institution's staff, with the F-075 OneRoster export. */
class InstitutionController extends Controller
{
    public function show(Request $request, InstitutionService $institutions, ?Institution $institution = null): View
    {
        $mine = $institutions->forUser($request->user());
        abort_if($mine->isEmpty(), 403);
        $institution ??= $mine->first();
        abort_unless($mine->contains('id', $institution->id), 403);

        return view('institution', [
            'institution' => $institution,
            'others' => $mine->reject(fn (Institution $i): bool => $i->id === $institution->id)->values(),
            'report' => $institutions->report($institution),
        ]);
    }

    public function oneRoster(Request $request, Institution $institution, InstitutionService $institutions, OneRosterExport $export): BinaryFileResponse
    {
        abort_unless($institutions->canView($request->user(), $institution), 403);

        return response()->download($export->zip($institution), $export->filename($institution))->deleteFileAfterSend();
    }
}
