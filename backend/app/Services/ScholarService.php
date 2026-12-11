<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ScholarProfile;
use App\Models\ScholarQuestion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Scholar accounts and identity checks (F-094) and the question queue (F-061).
 * The owner appoints scholars; an administrator records the identity and qualification check. Nothing here chooses
 * scholars, and questions are only ever answered by a verified human scholar, never by AI.
 */
class ScholarService
{
    /** @param  array<string, mixed>  $profile */
    public function register(User $user, array $profile, User $admin): ScholarProfile
    {
        $this->assertAdmin($admin);

        return DB::transaction(function () use ($user, $profile, $admin): ScholarProfile {
            $user->forceFill(['role' => UserRole::Scholar])->save();
            $scholar = $user->scholarProfile()->create($profile);
            AuditLog::record($admin, 'scholar.registered', $scholar);

            return $scholar;
        });
    }

    /** Record the identity and qualification check. The evidence location is required; the documents stay off-system. */
    public function verify(ScholarProfile $scholar, User $admin, string $evidence, ?string $note = null): ScholarProfile
    {
        $this->assertAdmin($admin);
        if (mb_strlen(trim($evidence)) < 5) {
            throw ValidationException::withMessages(['evidence' => __('Say where the checked identity and qualification documents are kept.')]);
        }

        return $this->setStatus($scholar, $admin, ScholarProfile::VERIFIED, $note, $evidence);
    }

    public function reject(ScholarProfile $scholar, User $admin, string $note): ScholarProfile
    {
        $this->assertAdmin($admin);

        return $this->setStatus($scholar, $admin, ScholarProfile::REJECTED, $note);
    }

    public function suspend(ScholarProfile $scholar, User $admin, string $note): ScholarProfile
    {
        $this->assertAdmin($admin);

        return $this->setStatus($scholar, $admin, ScholarProfile::SUSPENDED, $note);
    }

    /** A learner asks a scholar. Child accounts cannot ask directly (a parent asks for them). */
    public function ask(User $asker, string $question, ?string $area = null, ?string $app = null): ScholarQuestion
    {
        if ($asker->isMinor()) {
            throw ValidationException::withMessages(['question' => __('Please ask a parent to send this question.')]);
        }

        $item = ScholarQuestion::query()->create([
            'asker_id' => $asker->id,
            'question' => trim($question),
            'area' => $area,
            'app' => $app,
            'language' => in_array($asker->locale, (array) config('lisan.locales'), true) ? $asker->locale : 'en',
        ]);
        AuditLog::record($asker, 'question.asked', $item);

        return $item;
    }

    public function answer(ScholarQuestion $question, User $scholarUser, string $answer): ScholarQuestion
    {
        $scholar = $this->verifiedScholar($scholarUser);
        if (in_array($question->status, ['answered', 'declined'], true)) {
            throw ValidationException::withMessages(['question' => __('This question is already closed.')]);
        }

        $question->forceFill(['status' => 'answered', 'scholar_profile_id' => $scholar->id, 'answer' => trim($answer), 'answered_at' => now()])->save();
        AuditLog::record($scholarUser, 'question.answered', $question);

        return $question;
    }

    public function decline(ScholarQuestion $question, User $scholarUser, string $reason): ScholarQuestion
    {
        $scholar = $this->verifiedScholar($scholarUser);
        $question->forceFill(['status' => 'declined', 'scholar_profile_id' => $scholar->id, 'declined_reason' => trim($reason)])->save();
        AuditLog::record($scholarUser, 'question.declined', $question);

        return $question;
    }

    private function setStatus(ScholarProfile $scholar, User $admin, string $status, ?string $note, ?string $evidence = null): ScholarProfile
    {
        $scholar->forceFill([
            'verification_status' => $status,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'verification_note' => $note,
            'verification_evidence' => $evidence ?? $scholar->verification_evidence,
        ])->save();
        AuditLog::record($admin, "scholar.{$status}", $scholar, ['note' => $note]);

        return $scholar;
    }

    private function verifiedScholar(User $user): ScholarProfile
    {
        $scholar = $user->scholarProfile;
        if (! $scholar?->isVerified()) {
            throw ValidationException::withMessages(['scholar' => __('Only a verified scholar can answer questions.')]);
        }

        return $scholar;
    }

    private function assertAdmin(User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['admin' => __('Only an administrator can manage scholar accounts.')]);
        }
    }
}
