<?php

namespace App\Filament\Scholar\Pages;

use App\Models\QaidaItemReview;
use App\Models\QaidaRecordingSubmission;
use App\Services\QaidaRecordingService;
use App\Support\Qaida;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

/**
 * Qaida reviews (F-013): a scholar plays each recorded Qaida item and marks it pass, minor or fail, ticking the
 * problems heard. Failed items go back to the reader to record again; a set is published only when every item is
 * marked and none failed.
 */
class QaidaReviews extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSpeakerWave;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.scholar.pages.qaida-reviews';

    #[Url(as: 'set')]
    public ?int $submissionId = null;

    public static function getNavigationLabel(): string
    {
        return __('Qaida reviews');
    }

    public function getTitle(): string
    {
        return __('Qaida reviews');
    }

    /** @return Collection<int, QaidaRecordingSubmission> sets waiting for publishing, newest first */
    #[Computed]
    public function submissions(): Collection
    {
        return QaidaRecordingSubmission::query()->with('tutor')->whereNull('published_at')->latest()->get();
    }

    #[Computed]
    public function submission(): ?QaidaRecordingSubmission
    {
        return $this->submissionId === null ? null : $this->submissions->firstWhere('id', $this->submissionId);
    }

    /** @return list<array{key: string, title: string, intro: string, items: list<array{key: string, text: string, label: string}>}> */
    #[Computed]
    public function steps(): array
    {
        return Qaida::lessons();
    }

    /** @return array<string, string> item_key => short-lived link to the frozen clip */
    #[Computed]
    public function clips(): array
    {
        $disk = Storage::disk('local');

        return collect($this->submission?->clips ?? [])->map(fn (string $p): string => $disk->temporaryUrl($p, now()->addHours(2)))->all();
    }

    /** @return array<string, array{verdict: string, problems: list<string>, note: ?string}> this scholar's own marks */
    #[Computed]
    public function marks(): array
    {
        return $this->submission?->reviews()->where('scholar_id', auth()->id())->get()
            ->mapWithKeys(fn (QaidaItemReview $r): array => [$r->item_key => ['verdict' => $r->verdict, 'problems' => (array) $r->problems, 'note' => $r->note]])
            ->all() ?? [];
    }

    public function open(int $id): void
    {
        $this->submissionId = $id;
        unset($this->submission, $this->clips, $this->marks);
    }

    /** @param  list<string>  $problems */
    public function mark(string $key, string $verdict, array $problems = [], ?string $note = null): void
    {
        abort_if($this->submission === null, 404);
        try {
            app(QaidaRecordingService::class)->review(auth()->user(), $this->submission, $key, $verdict, $problems, $note);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
        }
        unset($this->marks);
    }

    /** @return array<string, string> */
    public function problemLabels(): array
    {
        return QaidaItemReview::problemLabels();
    }
}
