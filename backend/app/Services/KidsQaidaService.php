<?php

namespace App\Services;

use App\Enums\QuranDataKind;
use App\Models\KidQaidaCheck;
use App\Models\KidQaidaPosition;
use App\Models\User;
use App\Support\Qaida;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Guided Qaida in kids mode (F-013, F-117). The child does not choose lessons: the player takes them through the
 * existing Qaida steps in their established order (Qaida::lessons(), unchanged), one item at a time, and saves the place
 * after each item. The child can never skip ahead; going back to replay is allowed.
 *
 * Audio comes only from a board-approved, licensed Qaida audio edition (quran:import-qaida-audio), matched by item key.
 * Without one, or for an item it lacks, audio_url is null and the player paces itself silently, saying so.
 */
class KidsQaidaService
{
    /** Items in one sitting before the "well done" break. Short on purpose: the audience is 3 to 6 years old. */
    public const ROUND_SIZE = 5;

    /** Recognition questions after each round ("which one is this?"), drawn from the items just seen. */
    public const CHECK_SIZE = 3;

    /** Uploaded clips are served through signed links that last this long (one sitting, with room to spare). */
    private const AUDIO_URL_MINUTES = 60;

    public function __construct(private Features $features, private QuranStudyService $study) {}

    public function available(): bool
    {
        return $this->features->enabled('qaida');
    }

    /**
     * The child's current step with its items, and where they are in it.
     *
     * @return array{step: int, step_count: int, step_key: ?string, step_title: ?string, item: int, items: list<array{key: string, text: string, audio_url: ?string}>, items_seen: int, finished: bool, round_size: int, check_size: int, audio_pending: bool, audio_credit: ?string}
     */
    public function session(User $child): array
    {
        $this->assertChild($child);
        $lessons = Qaida::lessons();
        $position = KidQaidaPosition::query()->where('user_id', $child->id)->first();
        $step = min($position?->step ?? 0, count($lessons));
        $lesson = $lessons[$step] ?? null;
        $edition = $this->study->edition(QuranDataKind::QaidaAudio, null);
        $audio = $edition && $lesson
            ? DB::table('qaida_audio_files')->where('quran_edition_id', $edition->id)->whereIn('item_key', array_column($lesson['items'], 'key'))->pluck('url', 'item_key')->all()
            : [];

        return [
            'step' => $step,
            'step_count' => count($lessons),
            'step_key' => $lesson['key'] ?? null,
            'step_title' => $lesson['title'] ?? null,
            'item' => $lesson ? min($position?->item ?? 0, count($lesson['items']) - 1) : 0,
            // Arabic only for the child: the English letter names are for the grown-ups' Qaida page.
            'items' => $lesson ? array_map(fn (array $i): array => ['key' => $i['key'], 'text' => $i['text'], 'audio_url' => $this->playable($audio[$i['key']] ?? null)], $lesson['items']) : [],
            'items_seen' => $position?->items_seen ?? 0,
            'finished' => $lesson === null,
            'round_size' => self::ROUND_SIZE,
            'check_size' => self::CHECK_SIZE,
            'audio_pending' => $edition === null,
            'audio_credit' => $edition ? trim($edition->name.' · '.$edition->source->attribution, ' ·') : null,
        ];
    }

    /**
     * Save the child's place. The target may be any item up to the one right after the current place (in the fixed
     * order); stepping forward by one counts one more item seen. step = number of steps, item 0 means all done.
     */
    public function move(User $child, int $step, int $item): KidQaidaPosition
    {
        $this->assertChild($child);
        $lessons = Qaida::lessons();
        $target = $this->linear($lessons, $step, $item);
        abort_if($target === null, 422, __('That Qaida item does not exist.'));

        $position = KidQaidaPosition::query()->firstOrNew(['user_id' => $child->id]);
        $current = $this->linear($lessons, $position->step ?? 0, $position->item ?? 0) ?? 0;
        abort_if($target > $current + 1, 422, __('The Qaida goes in order, one item at a time.'));

        $position->fill(['step' => $step, 'item' => $item, 'items_seen' => ($position->items_seen ?? 0) + ($target === $current + 1 ? 1 : 0)])->save();

        return $position;
    }

    /** @param  list<array{items: list<mixed>}>  $lessons */
    private function linear(array $lessons, int $step, int $item): ?int
    {
        if ($step === count($lessons)) {
            return $item === 0 ? array_sum(array_map(fn (array $l): int => count($l['items']), $lessons)) : null;
        }
        if (! isset($lessons[$step]) || $item < 0 || $item >= count($lessons[$step]['items'])) {
            return null;
        }

        return array_sum(array_map(fn (array $l): int => count($l['items']), array_slice($lessons, 0, $step))) + $item;
    }

    private function assertChild(User $user): void
    {
        if (! $user->isMinor()) {
            throw new AuthorizationException(__('Kids mode is for child accounts.'));
        }
    }

    /**
     * Record one recognition answer: the child picked the right card for this item, or a wrong one. Only items the
     * child has already reached count, so answers can't be sent for the rest of the Qaida.
     */
    public function answer(User $child, string $key, bool $correct): void
    {
        $this->assertChild($child);
        $keys = Qaida::itemKeys();
        $index = array_search($key, $keys, true);
        abort_if($index === false, 422, __('That Qaida item does not exist.'));
        $lessons = Qaida::lessons();
        $position = KidQaidaPosition::query()->where('user_id', $child->id)->first();
        $reached = $this->linear($lessons, $position->step ?? 0, $position->item ?? 0) ?? 0;
        abort_if($index > $reached, 422, __('The Qaida goes in order, one item at a time.'));

        $check = KidQaidaCheck::query()->firstOrCreate(['user_id' => $child->id, 'item_key' => $key]);
        $check->increment($correct ? 'correct' : 'wrong');
    }

    /** An https link as it is; a clip uploaded in the admin panel as a short-lived signed link to the private file. */
    private function playable(?string $url): ?string
    {
        if ($url === null || ! str_starts_with($url, 'local:')) {
            return $url;
        }
        $path = substr($url, 6);
        $disk = Storage::disk('local');

        return $disk->exists($path) ? $disk->temporaryUrl($path, now()->addMinutes(self::AUDIO_URL_MINUTES)) : null;
    }
}
