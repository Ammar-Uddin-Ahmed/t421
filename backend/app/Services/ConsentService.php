<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\GuardianConsent;
use App\Models\User;

/**
 * Records and withdraws parent consent. Phase 1 method: a verified parent account (email confirmed) plus explicit
 * declarations, stored with timestamp and policy version. FLAGGED FOR COUNSEL: file 13 s3 doubts that email-only
 * verification is enough in the EU (under 16), KSA, UAE and for any sharing in the US.
 */
class ConsentService
{
    public const METHOD_EMAIL_VERIFIED_PARENT = 'email_verified_parent';

    /** Consent is active when a record exists for the CURRENT policy version and has not been withdrawn. */
    public function activeFor(ChildProfile $child): ?GuardianConsent
    {
        return $child->consents()
            ->whereNull('withdrawn_at')
            ->where('policy_version', config('lisan.consent.version'))
            ->latest('consented_at')
            ->first();
    }

    public function give(ChildProfile $child, User $guardian, string $version): GuardianConsent
    {
        if ($existing = $this->activeFor($child)) {
            return $existing;
        }

        return $child->consents()->create([
            'guardian_id' => $guardian->id,
            'policy_version' => $version,
            'method' => self::METHOD_EMAIL_VERIFIED_PARENT,
            'declarations' => ['guardian_declaration', 'special_category_notice'],
            'guardian_email_verified_at' => $guardian->email_verified_at,
            'consented_at' => now(),
        ]);
    }

    /** Withdraws every open consent for the child. Access that needs consent stops at once. */
    public function withdraw(ChildProfile $child): void
    {
        $child->consents()->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]);
        // Kids hand-over: the child's app sessions end at once (web sessions end on their next request).
        $child->learner?->tokens()->delete();
    }

    /** @return array<string, mixed> */
    public function status(ChildProfile $child): array
    {
        $active = $this->activeFor($child);
        $latest = $child->consents()->latest('consented_at')->first();

        return [
            'current_version' => config('lisan.consent.version'),
            'has_consent' => $active !== null,
            'method' => $active?->method,
            'consented_at' => $active?->consented_at?->toIso8601String(),
            'withdrawn_at' => $active === null ? $latest?->withdrawn_at?->toIso8601String() : null,
            'needs_new_version' => $active === null && $latest !== null && $latest->withdrawn_at === null,
        ];
    }
}
