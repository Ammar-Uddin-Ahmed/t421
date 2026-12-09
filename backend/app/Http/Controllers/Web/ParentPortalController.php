<?php

namespace App\Http\Controllers\Web;

use App\Enums\AgeBand;
use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\ChildProgressEvent;
use App\Services\ConsentService;
use App\Services\Features;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Parent portal: child profiles, consent management and progress. Parents only (role middleware) and only their own children (policy). */
class ParentPortalController extends Controller
{
    public function index(Request $request): View
    {
        return view('parent.index', [
            'children' => $request->user()->children()->orderBy('nickname')->get(),
            'bands' => AgeBand::childBands(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ChildProfile::class);

        $data = $request->validate([
            'nickname' => ['required', 'string', 'max:30'],
            'age_band' => ['required', Rule::in(AgeBand::childValues())],
        ]);

        $child = $request->user()->children()->create($data + ['locale' => app()->getLocale()]);

        return redirect()->route('parent.children.show', $child)->with('status', __('Child profile created. Please review consent below.'));
    }

    public function show(ChildProfile $child, ConsentService $consents): View
    {
        Gate::authorize('view', $child);

        return view('parent.child', [
            'child' => $child,
            'consent' => $consents->status($child),
            'policyVersion' => config('lisan.consent.version'),
            'position' => $child->readingPosition,
            'ayatRead' => (int) $child->progressEvents()->where('type', ChildProgressEvent::TYPE_QURAN_READ)->sum(DB::raw('ayah_to - ayah_from + 1')),
            'events' => $child->progressEvents()->latest('occurred_at')->limit(10)->get(),
            'readerEnabled' => app(Features::class)->enabled('quran_reader'),
        ]);
    }

    public function giveConsent(Request $request, ChildProfile $child, ConsentService $consents): RedirectResponse
    {
        Gate::authorize('update', $child);

        $request->validate(['guardian_declaration' => ['accepted'], 'special_category_notice' => ['accepted']]);

        if (! $request->user()->hasVerifiedEmail()) {
            return back()->withErrors(['consent' => __('Confirm your email address before giving consent.')]);
        }

        $consents->give($child, $request->user(), config('lisan.consent.version'));

        return back()->with('status', __('Consent recorded.'));
    }

    public function withdrawConsent(ChildProfile $child, ConsentService $consents): RedirectResponse
    {
        Gate::authorize('update', $child);
        $consents->withdraw($child);

        return back()->with('status', __('Consent withdrawn.'));
    }

    public function destroy(ChildProfile $child): RedirectResponse
    {
        Gate::authorize('delete', $child);
        $child->delete();

        return redirect()->route('parent.home')->with('status', __('Child profile deleted.'));
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', __('Confirmation email sent.'));
    }
}
