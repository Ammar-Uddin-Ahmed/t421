<?php

namespace App\Filament\Tutor\Resources\VoiceSubmissions;

use App\Filament\Tutor\Resources\VoiceSubmissions\Pages\ListVoiceSubmissions;
use App\Filament\Tutor\TutorScope;
use App\Models\VoiceSubmission;
use App\Services\Speech\VoiceRecordingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * F-016 teacher inbox: recordings learners sent to this tutor. The tutor listens, scores (tajweed for a recitation,
 * pronunciation for a phrase, 0-100) and comments; the learner sees it on the web and in the apps. The automatic
 * "recitation accuracy" is shown as a hint only: it counts words heard and says nothing about tajweed.
 */
class VoiceSubmissionResource extends Resource
{
    protected static ?string $model = VoiceSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('Recording');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Recordings inbox');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', VoiceSubmission::STATUS_SUBMITTED)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('user', 'recording', 'cohort');

        return TutorScope::seesEverything() ? $query : $query->where('tutor_id', TutorScope::user()->id);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label(__('Learner'))->searchable(),
                TextColumn::make('kind')->label(__('Type'))->formatStateUsing(fn (string $state): string => $state === 'recitation' ? __('Recitation') : __('Phrase')),
                TextColumn::make('reference')->label(__('What'))->wrap(),
                TextColumn::make('recording.accuracy_score')->label(__('Word accuracy (automatic)'))->suffix('%')->placeholder('—'),
                TextColumn::make('teacher_score')->label(__('Your score'))->suffix(' / 100')->placeholder(__('Not scored')),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (string $state): string => $state === VoiceSubmission::STATUS_REVIEWED ? __('Reviewed') : __('Waiting'))
                    ->color(fn (string $state): string => $state === VoiceSubmission::STATUS_REVIEWED ? 'success' : 'warning'),
                TextColumn::make('created_at')->label(__('Sent'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options([
                    VoiceSubmission::STATUS_SUBMITTED => __('Waiting'),
                    VoiceSubmission::STATUS_REVIEWED => __('Reviewed'),
                ]),
            ])
            ->recordActions([
                Action::make('review')
                    ->label(fn (VoiceSubmission $record): string => $record->isReviewed() ? __('Change feedback') : __('Listen and review'))
                    ->icon(Heroicon::OutlinedPlay)
                    ->modalHeading(fn (VoiceSubmission $record): string => __('Recording from :name', ['name' => $record->user->name]))
                    ->modalContent(fn (VoiceSubmission $record) => view('filament.tutor.voice-submission', [
                        'submission' => $record,
                        'recording' => $record->recording,
                        'expected' => $record->recording ? app(VoiceRecordingService::class)->expectedText($record->recording) : null,
                    ]))
                    ->fillForm(fn (VoiceSubmission $record): array => ['teacher_score' => $record->teacher_score, 'feedback' => $record->feedback])
                    ->schema(fn (VoiceSubmission $record): array => [
                        TextInput::make('teacher_score')
                            ->label($record->kind === 'recitation' ? __('Tajweed score') : __('Pronunciation score'))
                            ->numeric()->minValue(0)->maxValue(100)->suffix('/ 100'),
                        Textarea::make('feedback')->label(__('Feedback'))->rows(4)->maxLength(5000),
                    ])
                    ->action(function (VoiceSubmission $record, array $data): void {
                        app(VoiceRecordingService::class)->review(
                            TutorScope::user(),
                            $record,
                            filled($data['teacher_score'] ?? null) ? (int) $data['teacher_score'] : null,
                            $data['feedback'] ?? null,
                        );
                        Notification::make()->title(__('Feedback saved'))->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListVoiceSubmissions::route('/')];
    }
}
