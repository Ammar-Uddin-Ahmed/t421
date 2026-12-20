<?php

namespace App\Services\Speech;

use App\Models\User;
use App\Models\VoiceConsent;

/**
 * F-091 voice data rules, in one place (release gate). The defaults in config lisan.speech are the decision:
 * - Adults may record. A recording is sent to the speech service only after the adult opted in (consent "transcription").
 * - Child accounts (User::isMinor) may keep a recording only when a parent's consent for that account is recorded
 *   (consent "recording" with a guardian). It then goes to the teacher only. It is sent to the speech service only when
 *   lisan.speech.child_third_party_transcription is on AND the parent's consent covers transcription.
 *   Child learner accounts have no link to a parent account yet, so no such consent can be given: today children get
 *   on-device practice only (repeat after, played back on the device, never uploaded).
 */
class VoicePolicy
{
    public function canRecord(User $user): bool
    {
        return $user->isMinor() ? $this->hasParentConsent($user, VoiceConsent::SCOPE_RECORDING) : true;
    }

    /** May this account's audio be sent to the third-party speech service? */
    public function canTranscribe(User $user): bool
    {
        if ($user->isMinor()) {
            return (bool) config('lisan.speech.child_third_party_transcription')
                && $this->hasParentConsent($user, VoiceConsent::SCOPE_RECORDING)
                && $this->hasParentConsent($user, VoiceConsent::SCOPE_TRANSCRIPTION);
        }

        return $this->hasOptedIn($user);
    }

    public function hasOptedIn(User $user): bool
    {
        return VoiceConsent::query()->active()
            ->where('user_id', $user->id)->whereNull('guardian_id')
            ->where('scope', VoiceConsent::SCOPE_TRANSCRIPTION)->exists();
    }

    /** An adult opts in to (or out of) the speech service. Children cannot opt themselves in. */
    public function setOptIn(User $user, bool $optIn): void
    {
        abort_if($user->isMinor(), 403, __('A parent must give consent for a child account.'));

        if (! $optIn) {
            VoiceConsent::query()->active()->where('user_id', $user->id)->whereNull('guardian_id')
                ->where('scope', VoiceConsent::SCOPE_TRANSCRIPTION)->update(['withdrawn_at' => now()]);

            return;
        }

        if (! $this->hasOptedIn($user)) {
            VoiceConsent::query()->create(['user_id' => $user->id, 'scope' => VoiceConsent::SCOPE_TRANSCRIPTION, 'given_at' => now()]);
        }
    }

    /** Why this account may not record, or null when it may. */
    public function recordRefusal(User $user): ?string
    {
        if ($this->canRecord($user)) {
            return null;
        }

        return __('Recordings from a child account need a parent’s consent. You can still practise: repeat after the audio and hear yourself on this device.');
    }

    /** @return array{can_record: bool, can_check: bool, opted_in: bool, is_minor: bool, retention_days: int, service: string, notice: ?string} */
    public function status(User $user, bool $serviceConfigured): array
    {
        return [
            'can_record' => $this->canRecord($user),
            'can_check' => $serviceConfigured && $this->canTranscribe($user),
            'opted_in' => ! $user->isMinor() && $this->hasOptedIn($user),
            'is_minor' => $user->isMinor(),
            'retention_days' => (int) config('lisan.speech.retention_days'),
            'service' => 'OpenAI Whisper',
            'notice' => $this->recordRefusal($user),
        ];
    }

    private function hasParentConsent(User $user, string $scope): bool
    {
        return VoiceConsent::query()->active()
            ->where('user_id', $user->id)->whereNotNull('guardian_id')
            ->where('scope', $scope)->exists();
    }
}
