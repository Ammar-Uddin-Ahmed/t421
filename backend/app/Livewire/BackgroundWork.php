<?php

namespace App\Livewire;

use App\Models\ContentDraftRequest;
use App\Models\ContentImport;
use App\Models\ContentItem;
use App\Services\Ai\StoryIllustrator;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * One toast for everything running in the background on the religious content screens: AI drafts, story pictures and
 * imports. It shows a spinner and what is being done, is updated in place, and ends with the result. It polls only while
 * something is running, so an idle page still reaches the staff session's idle limit.
 */
class BackgroundWork extends Component
{
    public const TOAST = 'background-work';

    /** Work queued longer ago than this is treated as stopped (for example, no queue worker is running). */
    private const STALE_MINUTES = 60;

    private const MAX_LINES = 5;

    /** @var list<string> keys of the work that was running at the last check */
    #[Locked]
    public array $tracked = [];

    /** @var list<array{ok: bool, text: string}> what has finished since the toast opened */
    #[Locked]
    public array $results = [];

    /** @var list<string> */
    #[Locked]
    public array $lines = [];

    /** The admin closed the toast: stay quiet until the work ends or new work starts. */
    #[Locked]
    public bool $dismissed = false;

    /**
     * Opens the toast from the action that started the work, and wakes this component.
     *
     * @param  list<string>  $keys  see draftKey(), picturesKey() and importKey()
     */
    public static function started(Component $livewire, string $title, array $keys): void
    {
        self::loadingToast($title)->send();
        $livewire->dispatch('background-work-started', keys: $keys);
    }

    public static function draftKey(ContentDraftRequest $request): string
    {
        return "draft:{$request->id}";
    }

    /** With the version the drawing started from: finished pictures are saved as a later one. */
    public static function picturesKey(ContentItem $item, ?int $version = null): string
    {
        return "pictures:{$item->id}:".($version ?? $item->version);
    }

    public static function importKey(ContentImport $import): string
    {
        return "import:{$import->id}";
    }

    /** @param  array<mixed>  $keys */
    #[On('background-work-started')]
    public function check(array $keys = []): void
    {
        abort_unless((bool) auth()->user()?->canAccessPanel(Filament::getPanel('admin')), 403);

        $keys = array_filter($keys, fn (mixed $key): bool => is_string($key) && preg_match('/^(draft:\d{1,18}|import:\d{1,18}|pictures:\d{1,18}:\d{1,9})$/', $key) === 1);
        $running = $this->running();
        $runningKeys = array_map(strval(...), array_keys($running));
        $finished = array_values(array_diff(array_unique([...$this->tracked, ...$keys]), $runningKeys));

        if ($keys !== [] || array_diff($runningKeys, $this->tracked) !== []) {
            $this->dismissed = false;
        }
        $this->results = [...$this->results, ...array_map($this->result(...), $finished)];
        $changed = $finished !== [] || $keys !== [] || array_values($running) !== $this->lines;
        $this->tracked = $runningKeys;
        $this->lines = array_values($running);

        if (! $changed) {
            return;
        }
        $this->dispatch('background-work-changed');

        if ($running !== []) {
            if (! $this->dismissed) {
                self::loadingToast(__('background_work.working'))->body(self::body($this->lines))->send();
            }

            return;
        }

        $failed = collect($this->results)->where('ok', false)->count();
        Notification::make(self::TOAST)
            ->status(match (true) {
                $failed === 0 => 'success',
                $failed === count($this->results) => 'danger',
                default => 'warning',
            })
            ->title(__($failed === 0 ? 'background_work.finished' : 'background_work.finished_with_problems'))
            // Problems first, so a long list never hides them.
            ->body(self::body(collect($this->results)->sortBy('ok')->pluck('text')->values()->all()))
            ->persistent()
            ->send();
        $this->results = [];
    }

    /** @param  array<mixed>  $ids */
    #[On('notificationsClosed')]
    public function toastClosed(array $ids = []): void
    {
        if (in_array(self::TOAST, $ids, true)) {
            $this->dismissed = true;
        }
    }

    public function render(): View
    {
        return view('livewire.background-work');
    }

    private static function loadingToast(string $title): Notification
    {
        // The loading status with the primary icon colour makes the icon spin (resources/css/filament/lisan/theme.css).
        return Notification::make(self::TOAST)->status('loading')->icon(Heroicon::OutlinedArrowPath)->iconColor('primary')->title($title)->persistent();
    }

    /** @return array<string, string> what is being done now, by key */
    private function running(): array
    {
        $since = now()->subMinutes(self::STALE_MINUTES);
        $work = [];

        foreach (ContentDraftRequest::query()->where('status', ContentDraftRequest::STATUS_QUEUED)->where('created_at', '>=', $since)->oldest('id')->get() as $request) {
            $work[self::draftKey($request)] = __("background_work.draft.{$request->kind}", ['title' => $request->topic]);
        }
        foreach (StoryIllustrator::drawings() as $drawing) {
            $work[self::picturesKey($drawing['item'], $drawing['version'])] = __('background_work.pictures.running', ['title' => $drawing['item']->title_en, 'n' => $drawing['n'], 'total' => $drawing['total']]);
        }
        foreach (ContentImport::query()->where('status', ContentImport::STATUS_QUEUED)->where('created_at', '>=', $since)->oldest('id')->get() as $import) {
            $work[self::importKey($import)] = __('background_work.import.running', ['title' => $import->file_name]);
        }

        return $work;
    }

    /** @return array{ok: bool, text: string} */
    private function result(string $key): array
    {
        [$type, $id, $version] = [...explode(':', $key), null];

        if ($type === 'pictures') {
            $item = ContentItem::query()->find($id);
            $ok = $item !== null && $item->version > (int) $version && filled($item->body['illustrations'] ?? null);

            return ['ok' => $ok, 'text' => __('background_work.pictures.'.($ok ? 'done' : 'failed'), ['title' => $item?->title_en ?? '—'])];
        }

        if ($type === 'import') {
            $import = ContentImport::query()->find($id);
            $ok = $import?->status === ContentImport::STATUS_DONE;

            return ['ok' => $ok, 'text' => __('background_work.import.'.($ok ? 'done' : 'failed'), ['title' => $import?->file_name ?? '—', 'count' => (int) $import?->created_count])];
        }

        $request = ContentDraftRequest::query()->with('contentItem')->find($id);
        $ok = $request?->status === ContentDraftRequest::STATUS_DONE;

        return ['ok' => $ok, 'text' => __('background_work.draft.'.($ok ? 'done' : 'failed'), ['title' => ($ok ? $request->contentItem?->title_en : null) ?? $request?->topic ?? '—'])];
    }

    /** @param  list<string>  $lines */
    private static function body(array $lines): string
    {
        $more = count($lines) - self::MAX_LINES;
        $shown = array_map(e(...), array_slice($lines, 0, self::MAX_LINES));

        return implode('<br>', $more > 0 ? [...$shown, e(__('background_work.more', ['count' => $more]))] : $shown);
    }
}
