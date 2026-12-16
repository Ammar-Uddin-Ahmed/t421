<?php

namespace App\Filament\Scholar\Resources\Questions;

use App\Filament\Scholar\Resources\Questions\Pages\ListQuestions;
use App\Models\ScholarQuestion;
use App\Services\ScholarService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

/** Learners' questions for a scholar (F-061). Answered only by verified scholars; never by AI. */
class QuestionResource extends Resource
{
    protected static ?string $model = ScholarQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Question');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Questions');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ScholarQuestion::query()->where('status', 'open')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('created_at')->label(__('Asked'))->dateTime(),
                TextColumn::make('language')->label(__('Language'))->badge(),
                TextColumn::make('question')->label(__('Question'))->wrap()->limit(200),
                TextColumn::make('status')->label(__('Status'))->badge(),
                TextColumn::make('answer')->label(__('Answer'))->limit(80)->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->default('open')->options(['open' => __('Open'), 'answered' => __('Answered'), 'declined' => __('Declined')]),
            ])
            ->recordActions([
                Action::make('answer')
                    ->label(__('Answer'))
                    ->visible(fn (ScholarQuestion $record): bool => $record->status === 'open')
                    ->schema([Textarea::make('answer')->label(__('Your answer'))->required()->maxLength(5000)])
                    ->action(fn (ScholarQuestion $record, array $data) => static::run(fn () => app(ScholarService::class)->answer($record, auth()->user(), $data['answer']))),
                Action::make('decline')
                    ->label(__('Decline'))
                    ->color('gray')
                    ->visible(fn (ScholarQuestion $record): bool => $record->status === 'open')
                    ->schema([Textarea::make('reason')->label(__('Reason (shown to the learner)'))->required()->maxLength(1000)])
                    ->action(fn (ScholarQuestion $record, array $data) => static::run(fn () => app(ScholarService::class)->decline($record, auth()->user(), $data['reason']))),
            ]);
    }

    private static function run(callable $action): void
    {
        try {
            $action();
            Notification::make()->success()->title(__('Saved.'))->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestions::route('/')];
    }
}
