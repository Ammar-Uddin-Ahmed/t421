<?php

namespace App\Filament\Tutor\Pages;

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
use Livewire\WithFileUploads;

/**
 * Qaida recordings (F-013): the tutor records every Qaida item in the browser, in the established order, plays each back
 * and re-records as needed, then submits the set to the scholar board. Children hear it only after the board approves
 * it and an admin publishes it.
 */
class QaidaRecordings extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.tutor.pages.qaida-recordings';

    /** The clip being uploaded from the browser recorder. */
    public $clip = null;

    /** A whole step in one take: recorded in the browser or an audio file uploaded by the tutor. */
    public $take = null;

    /** The step a chosen file is for. */
    public ?string $takeStep = null;

    public static function getNavigationLabel(): string
    {
        return __('Qaida recordings');
    }

    public function getTitle(): string
    {
        return __('Qaida recordings');
    }

    /** @return list<array{key: string, title: string, intro: string, items: list<array{key: string, text: string, label: string}>}> */
    #[Computed]
    public function steps(): array
    {
        return Qaida::lessons();
    }

    /** @return array<string, string> item_key => short-lived link to play the tutor's clip */
    #[Computed]
    public function clips(): array
    {
        $disk = Storage::disk('local');

        return array_map(fn ($r): string => $disk->temporaryUrl($r->path, now()->addHours(2)), app(QaidaRecordingService::class)->recordings(auth()->user()));
    }

    /** @return Collection<int, QaidaRecordingSubmission> */
    #[Computed]
    public function submissions()
    {
        return QaidaRecordingSubmission::query()->with('source')->where('tutor_id', auth()->id())->latest()->get();
    }

    public function saveClip(string $key, ?int $ms = null): void
    {
        $this->validate(['clip' => ['required', 'file', 'max:5120']]);
        try {
            app(QaidaRecordingService::class)->save(auth()->user(), $key, $this->clip, $ms);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(__('Not saved'))->body(collect($e->errors())->flatten()->first())->persistent()->send();
        } finally {
            $this->reset('clip');
        }
        unset($this->clips);
    }

    public function saveTake(string $step): void
    {
        $this->validate(['take' => ['required', 'file', 'max:51200']]);
        try {
            $count = app(QaidaRecordingService::class)->saveTake(auth()->user(), $step, $this->take);
            Notification::make()->success()->title(__('Cut into :count recordings', ['count' => $count]))
                ->body(__('Play them below and record any single item again if it is not right.'))->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(__('Not saved'))->body(collect($e->errors())->flatten()->first())->persistent()->send();
        } finally {
            $this->reset('take', 'takeStep');
        }
        unset($this->clips);
    }

    public function deleteClip(string $key): void
    {
        app(QaidaRecordingService::class)->delete(auth()->user(), $key);
        unset($this->clips);
    }

    public function submit(): void
    {
        $submission = app(QaidaRecordingService::class)->submit(auth()->user());
        unset($this->submissions);
        Notification::make()->success()->title(__('Sent to the scholar board'))
            ->body(__(':count recordings were sent for review. Children hear them once the board approves them.', ['count' => $submission->item_count]))->send();
    }
}
