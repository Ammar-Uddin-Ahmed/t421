<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ScholarProfile;
use App\Models\ScholarQuestion;
use App\Models\User;
use BackedEnum;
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

    /**
     * Change a registered scholar's details (name, school, specialisations, qualifications, board role, publishing). The
     * reason and every changed field, old and new, go in the audit log. The verification status stays as it is: the
     * identity check does not change, and the reason should say how any new specialisation was confirmed.
     *
     * @param  array<string, mixed>  $profile
     */
    public function update(ScholarProfile $scholar, array $profile, User $admin, string $reason): ScholarProfile
    {
        $this->assertAdmin($admin);
        if (mb_strlen(trim($reason)) < 5) {
            throw ValidationException::withMessages(['reason' => __('Say why the details are changing.')]);
        }
        if (array_key_exists('specialisations', $profile) && array_values(array_filter((array) $profile['specialisations'])) === []) {
            throw ValidationException::withMessages(['specialisations' => __('Choose at least one specialisation.')]);
        }

        $editable = ['display_name', 'madhhab', 'specialisations', 'qualifications', 'institution', 'board_role', 'publish_profile'];

        return DB::transaction(function () use ($scholar, $profile, $admin, $reason, $editable): ScholarProfile {
            $before = collect($editable)->mapWithKeys(fn (string $field): array => [$field => $this->auditValue($scholar->{$field})])->all();
            $scholar->fill(array_intersect_key($profile, array_flip($editable)))->save();
            $after = collect($editable)->mapWithKeys(fn (string $field): array => [$field => $this->auditValue($scholar->{$field})])->all();

            $changes = collect($editable)
                ->filter(fn (string $field): bool => $before[$field] !== $after[$field])
                ->mapWithKeys(fn (string $field): array => [$field => ['from' => $before[$field], 'to' => $after[$field]]])
                ->all();
            AuditLog::record($admin, 'scholar.updated', $scholar, ['reason' => trim($reason), 'changes' => $changes]);

            return $scholar;
        });
    }

    private function auditValue(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            is_array($value) => collect($value)->sort()->values()->all(),
            default => $value,
        };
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
