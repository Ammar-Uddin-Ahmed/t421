<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\TutorCredential;
use App\Models\TutorProfile;
use App\Models\TutorRating;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Expert registry (F-062): an administrator records a teacher's credentials, checks each one (saying where the
 * checked document is kept), and verifies the teacher only once at least one credential is checked. Every step is in
 * the audit log. Adult learners rate a teacher who taught them, with stars only; the average is shown only once
 * there are enough ratings to mean something.
 */
class TeacherService
{
    /**
     * @param  array{kind: string, title: string, issuer?: ?string, year?: ?int, expires_on?: ?string}  $data
     */
    public function addCredential(TutorProfile $profile, array $data, User $admin): TutorCredential
    {
        $this->assertAdmin($admin);
        if (! in_array($data['kind'], TutorCredential::KINDS, true)) {
            throw ValidationException::withMessages(['kind' => __('Choose the kind of credential.')]);
        }

        $credential = $profile->credentials()->create([
            'kind' => $data['kind'], 'title' => $data['title'], 'issuer' => $data['issuer'] ?? null, 'year' => $data['year'] ?? null,
            'expires_on' => $data['expires_on'] ?? null,
        ]);
        AuditLog::record($admin, 'teacher.credential.added', $profile, ['credential' => $credential->id]);

        return $credential;
    }

    public function checkCredential(TutorCredential $credential, User $admin, bool $accepted, ?string $evidence, ?string $note = null): TutorCredential
    {
        $this->assertAdmin($admin);
        if ($accepted && mb_strlen(trim((string) $evidence)) < 5) {
            throw ValidationException::withMessages(['evidence' => __('Say where the checked document is kept.')]);
        }
        if ($accepted && $credential->isExpired()) {
            throw ValidationException::withMessages(['evidence' => __('This credential has expired. Add the renewed one instead.')]);
        }
        if (! $accepted && blank($note)) {
            throw ValidationException::withMessages(['note' => __('Give the reason.')]);
        }

        $credential->forceFill([
            'status' => $accepted ? 'verified' : 'rejected',
            'evidence_location' => $accepted ? trim((string) $evidence) : $credential->evidence_location,
            'checked_by' => $admin->id, 'checked_at' => now(), 'note' => $note,
        ])->save();
        AuditLog::record($admin, 'teacher.credential.'.($accepted ? 'verified' : 'rejected'), $credential->tutorProfile, ['credential' => $credential->id, 'note' => $note]);

        return $credential;
    }

    public function verify(TutorProfile $profile, User $admin, ?string $note = null): TutorProfile
    {
        $this->assertAdmin($admin);
        if (! $profile->credentials()->valid()->exists()) {
            throw ValidationException::withMessages(['credentials' => __('Check at least one credential that has not expired before verifying the teacher.')]);
        }

        return $this->setStatus($profile, $admin, TutorProfile::VERIFIED, $note);
    }

    public function reject(TutorProfile $profile, User $admin, string $note): TutorProfile
    {
        $this->assertAdmin($admin);

        return $this->setStatus($profile, $admin, TutorProfile::REJECTED, $note);
    }

    /** A suspended teacher keeps existing groups (an admin moves them) but cannot be given new ones or review content. */
    public function suspend(TutorProfile $profile, User $admin, string $note): TutorProfile
    {
        $this->assertAdmin($admin);

        return $this->setStatus($profile, $admin, TutorProfile::SUSPENDED, $note);
    }

    /**
     * The daily job: verified teachers whose checked credentials have all expired become lapsed, with an audit entry.
     * Returns how many lapsed.
     */
    public function lapseExpired(): int
    {
        $count = 0;
        TutorProfile::query()->where('verification_status', TutorProfile::VERIFIED)
            ->whereHas('credentials', fn ($q) => $q->where('status', 'verified'))
            ->whereDoesntHave('credentials', fn ($q) => $q->valid())
            ->each(function (TutorProfile $profile) use (&$count): void {
                $profile->forceFill(['verification_status' => TutorProfile::LAPSED, 'verification_note' => 'Every checked credential has expired.'])->save();
                AuditLog::record(null, 'teacher.lapsed', $profile, ['reason' => 'credentials expired']);
                $count++;
            });

        return $count;
    }

    /** An adult learner rates a verified teacher who teaches or taught one of their groups. One rating each, changeable. */
    public function rate(User $learner, User $tutor, int $stars): TutorRating
    {
        if ($learner->isMinor()) {
            throw ValidationException::withMessages(['stars' => __('Child accounts cannot rate teachers.')]);
        }
        if ($stars < 1 || $stars > 5) {
            throw ValidationException::withMessages(['stars' => __('Choose from 1 to 5 stars.')]);
        }
        if (! $tutor->tutorProfile?->isVerified() || ! self::taught($tutor, $learner)) {
            throw ValidationException::withMessages(['stars' => __('You can rate only a teacher of one of your groups.')]);
        }

        return TutorRating::query()->updateOrCreate(['tutor_id' => $tutor->id, 'learner_id' => $learner->id], ['stars' => $stars]);
    }

    public static function taught(User $tutor, User $learner): bool
    {
        return Enrollment::query()
            ->where('user_id', $learner->id)
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->whereHas('cohort', fn ($q) => $q->where('tutor_id', $tutor->id))
            ->exists();
    }

    /**
     * The teacher's public trust details: verified or not, and the rating once enough learners have rated.
     *
     * @return array{verified: bool, rating: array{average: float, count: int}|null}
     */
    public static function trust(?User $tutor): array
    {
        $count = $tutor ? TutorRating::query()->where('tutor_id', $tutor->id)->count() : 0;

        return [
            'verified' => (bool) $tutor?->tutorProfile?->isVerified(),
            'rating' => $count >= (int) config('lisan.experts.min_ratings_shown', 3)
                ? ['average' => round((float) TutorRating::query()->where('tutor_id', $tutor->id)->avg('stars'), 1), 'count' => $count]
                : null,
        ];
    }

    private function setStatus(TutorProfile $profile, User $admin, string $status, ?string $note): TutorProfile
    {
        $profile->forceFill(['verification_status' => $status, 'verified_by' => $admin->id, 'verified_at' => now(), 'verification_note' => $note])->save();
        AuditLog::record($admin, "teacher.{$status}", $profile, ['note' => $note]);

        return $profile;
    }

    private function assertAdmin(User $user): void
    {
        abort_unless($user->isAdmin(), 403);
    }
}
