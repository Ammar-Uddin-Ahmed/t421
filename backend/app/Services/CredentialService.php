<?php

namespace App\Services;

use App\Enums\CredentialStatus;
use App\Enums\UserRole;
use App\Models\TutorCredential;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * F-062: tutors submit credentials; an admin checks each one against its document and marks it verified or rejected.
 * A tutor counts as verified while at least one verified credential has not expired.
 */
class CredentialService
{
    public function verify(TutorCredential $credential, User $reviewer, ?string $notes = null): TutorCredential
    {
        return $this->review($credential, $reviewer, CredentialStatus::Verified, $notes);
    }

    public function reject(TutorCredential $credential, User $reviewer, string $notes): TutorCredential
    {
        return $this->review($credential, $reviewer, CredentialStatus::Rejected, $notes);
    }

    public function isVerified(User $tutor): bool
    {
        return TutorCredential::query()->where('tutor_id', $tutor->id)->where('status', CredentialStatus::Verified)
            ->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>', now()->toDateString()))
            ->exists();
    }

    /**
     * Verified tutor ids among the given ones, in one query.
     *
     * @param  list<int>  $tutorIds
     * @return list<int>
     */
    public function verifiedAmong(array $tutorIds): array
    {
        return TutorCredential::query()->whereIn('tutor_id', $tutorIds)->where('status', CredentialStatus::Verified)
            ->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>', now()->toDateString()))
            ->distinct()->pluck('tutor_id')->map(fn ($id): int => (int) $id)->all();
    }

    private function review(TutorCredential $credential, User $reviewer, CredentialStatus $status, ?string $notes): TutorCredential
    {
        abort_unless($reviewer->role === UserRole::Admin, 403);
        abort_if($reviewer->id === $credential->tutor_id, 403);

        DB::table('tutor_credentials')->where('id', $credential->id)->update([
            'status' => $status->value,
            'review_notes' => $notes,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);

        return $credential->refresh();
    }
}
