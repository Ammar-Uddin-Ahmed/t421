<?php

namespace App\Http\Resources;

use App\Models\PhraseVariant;
use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * A phrase as shown in one accent. Wraps a PUBLISHED PhraseVariant (phrase, dialect, reviewer, words loaded).
 *
 * @mixin PhraseVariant
 */
class PhraseResource extends JsonResource
{
    public const AUDIO_URL_MINUTES = 15;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $phrase = $this->phrase;
        $credential = $this->{'reviewer_credential_'.app()->getLocale()};
        $reader = $request->user();

        return [
            'id' => $phrase->id,
            'meaning' => $phrase->tr('meaning'),
            'text_ar' => ArabicText::forReader($this->text_ar, $reader),                          // F-045
            'transliteration' => ArabicText::transliterationFor($this->transliteration, $reader),  // F-044
            'audio_url' => $this->audioUrl(),
            'tip' => $phrase->tr('tip'),
            'reviewer' => [
                'name' => $this->reviewer ? User::shortDisplayName($this->reviewer->name) : null,
                'credential' => filled($credential) ? $credential : $this->reviewer_credential_en,
                'reviewed_at' => $this->reviewed_at?->toDateString(),
            ],
            'words' => $this->words->map(fn ($word): array => [
                'position' => $word->position,
                'text_ar' => ArabicText::forReader($word->text_ar, $reader),
                'gloss' => $word->tr('gloss'),
            ])->all(),
            'accent_used' => $this->dialect->code,
        ];
    }

    /** Private disk file served through a short-lived signed URL; null when no recording exists. */
    private function audioUrl(): ?string
    {
        $disk = Storage::disk('local');

        if (blank($this->audio_path) || ! $disk->exists($this->audio_path)) {
            return null;
        }

        return $disk->temporaryUrl($this->audio_path, now()->addMinutes(self::AUDIO_URL_MINUTES));
    }
}
