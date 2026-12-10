<?php

namespace App\Http\Controllers\Web;

use App\Enums\LearnerType;
use App\Http\Controllers\Controller;
use App\Models\Dialect;
use App\Models\Invoice;
use App\Models\Track;
use App\Services\InvoiceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Support\Locales;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function locale(Request $request, string $locale): RedirectResponse
    {
        abort_unless(Locales::isOffered($locale), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return redirect()->to($this->previousWithoutLang($request));
    }

    /** The page the visitor came from on this site, without a ?lang= that would override the language just chosen. */
    private function previousWithoutLang(Request $request): string
    {
        $previous = url()->previous(route('home'));
        $parts = parse_url($previous);
        if (! is_array($parts) || ($parts['host'] ?? null) !== $request->getHost()) {
            return route('home');
        }
        parse_str($parts['query'] ?? '', $query);
        unset($query['lang']);

        return strtok($previous, '?').($query ? '?'.http_build_query($query) : '');
    }

    public function show(Request $request): View
    {
        $user = $request->user()->load('studentProfile');

        return view('account.show', [
            'user' => $user,
            'tracks' => Track::active()->get(),
            'dialects' => Dialect::active()->get(),
            'orders' => $user->orders()->with(['course.track', 'cohort', 'invoices'])->latest()->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'locale' => ['required', Rule::in(Locales::offered())],
            'timezone' => ['required', 'timezone'],
            'learner_type' => [$user->studentProfile?->learner_type === LearnerType::Child ? 'nullable' : 'required', Rule::in(LearnerType::selfSelectableValues())],
            'preferred_track_id' => ['nullable', 'exists:tracks,id'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'vat_number' => ['nullable', 'string', 'max:20'],
            'dialect_id' => ['nullable', Rule::exists('dialects', 'id')->where('is_active', true)],
            'show_on_leaderboard' => ['sometimes', 'boolean'],
            'quiet_mode' => ['sometimes', 'boolean'],
            'grace_days_enabled' => ['sometimes', 'boolean'],
            'teacher_gender_preference' => ['sometimes', Rule::in(['any', 'women', 'men'])],
            'daily_goal' => ['sometimes', 'integer', 'between:1,20'],
        ]);

        $user->update(collect($data)->only(['name', 'phone', 'locale', 'timezone'])->all());
        // D-5: an account marked as a child cannot switch itself to an adult type.
        if ($user->studentProfile?->learner_type === LearnerType::Child) {
            unset($data['learner_type']);
        }
        $user->studentProfile()->updateOrCreate(['user_id' => $user->id], collect($data)->only(['learner_type', 'preferred_track_id', 'company_name', 'vat_number', 'dialect_id', 'show_on_leaderboard', 'quiet_mode', 'grace_days_enabled', 'teacher_gender_preference', 'daily_goal'])->all());
        $request->session()->put('locale', $data['locale']);

        return back()->with('status', __('Profile updated.'));
    }

    public function signedInvoice(Invoice $invoice, InvoiceService $invoices): Response
    {
        return Storage::disk('local')->response($invoices->pdfPath($invoice), $invoice->number.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function invoice(Request $request, Invoice $invoice, InvoiceService $invoices): Response
    {
        abort_unless($invoice->user_id === $request->user()->id || $request->user()->isAdmin(), 404);

        return Storage::disk('local')->download($invoices->pdfPath($invoice), $invoice->number.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /** F-100: end every web session and delete every app token for this account, then return to the login page. */
    public function signOutEverywhere(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('You have been signed out on every device.'));
    }
}
