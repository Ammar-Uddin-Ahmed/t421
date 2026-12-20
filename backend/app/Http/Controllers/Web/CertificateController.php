<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Public certificate check (F-074). Anyone with the number can confirm the course and date; the full name is shown
 * only to its owner and to admins, everyone else sees initials, so a number found online does not reveal a child.
 */
class CertificateController extends Controller
{
    public function show(Request $request, Certificate $certificate): View
    {
        $certificate->load('enrollment.user', 'enrollment.course.track');
        $owner = $certificate->enrollment->user;
        $isOwner = $request->user()?->id === $owner->id;
        $seesName = $isOwner || (bool) $request->user()?->isAdmin();

        return view('certificates.show', [
            'certificate' => $certificate,
            'isOwner' => $isOwner,
            'displayName' => $seesName ? $owner->name : $owner->initials(),
        ]);
    }
}
