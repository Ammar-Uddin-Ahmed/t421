<?php

namespace App\Services;

use App\Enums\QuranDataKind;
use App\Models\KidQaidaCheck;
use App\Models\KidQaidaPosition;
use App\Models\User;
use App\Support\Qaida;
use App\Support\QaidaPlayerLessons;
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

    /** Validation for kids/qaida/sync (web and API). */
    public const SYNC_RULES = [
        'position' => ['nullable', 'array'],
        'position.lesson_id' => ['nullable', 'string', 'max:40'],
        'answers' => ['nullable', 'array', 'max:500'],
        'answers.*.item_key' => ['required', 'string', 'max:40'],
        'answers.*.correct' => ['required', 'boolean'],
        'stars' => ['nullable', 'integer', 'min:0', 'max:100000'],
        'sync_id' => ['nullable', 'string', 'max:64'],
    ];

    /** Uploaded clips are served through signed links that last this long (one sitting, with room to spare). */
    private const AUDIO_URL_MINUTES = 60;

    public function __construct(private Features $features, private QuranStudyService $study, private QaidaPlayerLessons $playerLessons) {}

    public function available(): bool
    {
        return $this->features->enabled('qaida');
    }

    /**
     * Child-only routing (LISAN_QAIDA_CHILD_ONLY): a child account sees only the lesson player. Live only together with the
     * new player, the Qaida and kids mode; with any of them off, routing stays as it was.
     */
    public function childOnly(): bool
    {
        return (bool) config('lisan.learning.qaida_child_only') && $this->playerV2() && $this->available() && $this->features->enabled('kids_mode');
    }

    /** The new lesson player (website and mobile) is switched on for this deployment (LISAN_QAIDA_PLAYER_V2). */
    public function playerV2(): bool
    {
        return (bool) config('lisan.learning.qaida_player_v2');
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
            'stars' => $position?->stars ?? 0,
            // The mobile app shows the new lesson player only while this is on, and remembers it for offline launches.
            'player_v2' => $this->playerV2(),
            // The mobile app keeps a child on the player only while this is on (and remembers it for offline launches).
            'child_only' => $this->childOnly(),
            'player_audio' => $this->playerV2() ? (object) $this->playerAudio() : (object) [],
            'finished' => $lesson === null,
            'round_size' => self::ROUND_SIZE,
            'check_size' => self::CHECK_SIZE,
            'audio_pending' => $edition === null,
            'audio_credit' => $edition ? trim($edition->name.' · '.$edition->source->attribution, ' ·') : null,
        ];
    }

    /**
     * Scholar-approved recordings the lesson player may use instead of its bundled files, keyed by player file name. They
     * come from the same published edition as session() (a set is published only when scholars have marked every item and
     * none failed). Only "letters" items match a player file one to one (letters.02 => ba.mp3); the other steps record
     * several sounds in one clip, so the player keeps its own reviewed files for those.
     *
     * @return array<string, array{url: string, version: string}>
     */
    public function playerAudio(): array
    {
        $edition = $this->study->edition(QuranDataKind::QaidaAudio, null);
        if ($edition === null) {
            return [];
        }
        $letters = $this->playerLessons->letterIds();
        $out = [];
        $rows = DB::table('qaida_audio_files')->where('quran_edition_id', $edition->id)->where('item_key', 'like', 'letters.%')->get(['id', 'item_key', 'url', 'checksum']);
        foreach ($rows as $row) {
            $letter = $letters[(int) substr($row->item_key, strlen('letters.')) - 1] ?? null;
            $url = $this->playable($row->url);
            if ($letter !== null && $url !== null) {
                $out["{$letter}.mp3"] = ['url' => $url, 'version' => $row->checksum ?? "{$edition->id}-{$row->id}"];
            }
        }

        return $out;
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

    /**
     * The lesson player's catch-up after offline use. The normal move and answer calls keep their one-item-at-a-time
     * checks; this call is the player's only way to jump ahead, and it is careful about it:
     * - The position is taken only if it is a real lesson in a stage enabled for release, and only forward: a position
     *   behind the server's is ignored, so a child is never moved back.
     * - Each queued answer is stored once per question key, the same way answer() stores it, and only for items the
     *   child has reached. A batch sent again with the same sync id (a retry after a lost response) is not counted twice.
     * - Stars never exceed 3 for every answer stored for the child, and never go down.
     *
     * @param  list<array{item_key: string, correct: bool}>  $answers
     * @return array{step: int, item: int, items_seen: int, stars: int, position_accepted: bool, answers_saved: int}
     */
    public function sync(User $child, ?string $lessonId, array $answers, int $stars, ?string $syncId): array
    {
        $this->assertChild($child);
        $lessons = Qaida::lessons();
        $target = $lessonId === null ? null : $this->playerLessons->serverPosition($lessonId);

        return DB::transaction(function () use ($child, $lessons, $target, $answers, $stars, $syncId): array {
            $position = KidQaidaPosition::query()->lockForUpdate()->firstOrNew(['user_id' => $child->id]);
            if (! $position->exists) {
                $position->fill(['step' => 0, 'item' => 0, 'items_seen' => 0, 'stars' => 0]);
            }
            $current = $this->linear($lessons, $position->step, $position->item) ?? 0;

            $targetIndex = $target === null ? null : $this->linear($lessons, $target['step'], $target['item']);
            if ($targetIndex !== null && $targetIndex > $current) {
                $position->fill(['step' => $target['step'], 'item' => $target['item'], 'items_seen' => $position->items_seen + ($targetIndex - $current)]);
                $current = $targetIndex;
            }

            $saved = 0;
            if ($syncId === null || $syncId !== $position->last_sync_id) {
                $keys = Qaida::itemKeys();
                foreach (collect($answers)->unique('item_key') as $answer) {
                    $index = array_search($answer['item_key'], $keys, true);
                    if ($index === false || $index > $current) {
                        continue;
                    }
                    KidQaidaCheck::query()->firstOrCreate(['user_id' => $child->id, 'item_key' => $answer['item_key']])->increment($answer['correct'] ? 'correct' : 'wrong');
                    $saved++;
                }
                $position->last_sync_id = $syncId;
            }

            $answered = (int) KidQaidaCheck::query()->where('user_id', $child->id)->sum(DB::raw('correct + wrong'));
            $position->stars = max($position->stars, min($stars, 3 * $answered));
            $position->save();

            return [
                'step' => $position->step,
                'item' => $position->item,
                'items_seen' => $position->items_seen,
                'stars' => $position->stars,
                'position_accepted' => $targetIndex !== null,
                'answers_saved' => $saved,
            ];
        });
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
