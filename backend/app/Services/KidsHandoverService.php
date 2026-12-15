<?php

namespace App\Services;

use App\Enums\LearnerType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Parent hand-over to kids mode (owner decision 2026-12-12). A parent who has given consent for a child profile opens
 * kids mode for that child on their own device; leaving it needs the parent's password. The child gets a learner
 * account linked to the profile, with no email of its own and no usable password, so it can only be opened this way
 * (or by staff linking a real child account, F-071). Behind the kids_handover flag. Every step is audited.
 */
class KidsHandoverService
{
    public function __construct(private ConsentService $consents) {}

    /** The child learner account to sign in as. Created and linked the first time; needs active consent. */
    public function start(User $guardian, ChildProfile $child): User
    {
        $learner = $this->learnerFor($guardian, $child);
        AuditLog::record($guardian, 'kids_handover.started', $child, ['learner_id' => $learner->id]);

        return $learner;
    }

    /**
     * The child's learner account (kids hand-over, or a course the parent pays for). Created and linked the first time.
     * Only the child's own parent, with active consent, for a child age band.
     */
    public function learnerFor(User $guardian, ChildProfile $child): User
    {
        if ($child->guardian_id !== $guardian->id) {
            throw new AuthorizationException;
        }
        if ($this->consents->activeFor($child) === null) {
            throw new AuthorizationException(__('Give consent for this child first.'));
        }
        if (! $child->age_band?->isChild()) {
            throw new AuthorizationException(__('Kids mode is for child accounts.'));
        }

        $learner = DB::transaction(function () use ($guardian, $child): User {
            $child->refresh();
            if ($child->learner_id !== null && ($existing = User::query()->find($child->learner_id))) {
                return $existing;
            }

            $learner = User::query()->create([
                'name' => $child->nickname,
                'email' => 'child-'.$child->id.'-'.Str::lower(Str::random(12)).'@children.lisan.invalid',
                'password' => Str::random(64),
                'role' => UserRole::Student,
                'locale' => $child->locale ?? 'en',
                'email_verified_at' => now(),
            ]);
            $learner->studentProfile()->create(['age_band' => $child->age_band, 'learner_type' => LearnerType::Child]);
            $child->forceFill(['learner_id' => $learner->id])->save();
            AuditLog::record($guardian, 'child_profile.learner_created', $child, ['learner_id' => $learner->id]);

            return $learner;
        });

        if (! $learner->isMinor()) {
            throw new AuthorizationException(__('Kids mode is for child accounts.'));
        }

        return $learner;
    }

    /** The parent to switch back to, once their password checks out. */
    public function exit(User $learner, string $password): User
    {
        $child = $this->profileOf($learner);
        $guardian = $child?->guardian;
        if ($guardian === null || ! Hash::check($password, $guardian->password)) {
            throw ValidationException::withMessages(['password' => __('That password is not right.')]);
        }
        AuditLog::record($guardian, 'kids_handover.ended', $child, ['learner_id' => $learner->id]);

        return $guardian;
    }

    /** The child profile this learner account belongs to, if a parent manages it. */
    public function profileOf(User $learner): ?ChildProfile
    {
        return ChildProfile::query()->where('learner_id', $learner->id)->first();
    }

    /** A child account a parent opened through kids hand-over: it stays inside kids mode on the websites. */
    public function isHandedOver(User $user): bool
    {
        return $user->isMinor() && ChildProfile::query()->where('learner_id', $user->id)->exists();
    }

    /** False when a parent manages this account and their consent is not active (withdrawn or out of date). */
    public function consentAllows(User $learner): bool
    {
        $child = $this->profileOf($learner);

        return $child === null || $this->consents->activeFor($child) !== null;
    }

    /** Ends every session of the child's account (consent withdrawn or profile deleted). */
    public function endSessions(ChildProfile $child): void
    {
        if ($child->learner_id !== null) {
            User::query()->find($child->learner_id)?->tokens()->delete();
        }
    }
}
