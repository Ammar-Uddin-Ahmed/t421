<?php

namespace App\Filament\Resources\AiFlags;

use App\Filament\Resources\AiFlags\Pages\ListAiFlags;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\AiFlag;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * AI moderation queue (F-093, docs/research/43 s4): blocked learner messages, withheld AI answers and reported answers.
 * The chat queue (MessageReports) is tied to chat messages, so AI items have their own list under Safety. The text is
 * shown only on request and each opening is written to the audit log; it is erased when its retention period ends.
 */
class AiFlagResource extends Resource
{
    protected static ?string $model = AiFlag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Safety;

    protected static ?int $navigationSort = 3;

    /** Not "ai-...": AiChildSafetyTest treats such paths as learner AI routes. This is a staff page. */
    protected static ?string $slug = 'flagged-ai-content';

    public static function getModelLabel(): string
    {
        return __('ai.admin.flag');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ai.admin.flags');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = AiFlag::query()->where('status', AiFlag::STATUS_PENDING)->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'reviewer']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('Reported'))->dateTime()->sortable(),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        AiFlag::STATUS_PENDING => __('ai.admin.open'),
                        AiFlag::STATUS_ACTIONED => __('ai.admin.actioned'),
                        default => __('ai.admin.dismissed'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        AiFlag::STATUS_PENDING => 'danger',
                        AiFlag::STATUS_ACTIONED => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('stage')->label(__('ai.admin.stage'))->badge()->color('gray')
                    ->formatStateUsing(fn (string $state): string => __("ai.admin.stages.{$state}")),
                TextColumn::make('category')->label(__('ai.admin.category'))->badge()->color('gray'),
                TextColumn::make('mode')->label(__('ai.admin.mode'))->placeholder('—'),
                TextColumn::make('user.name')->label(__('ai.admin.learner'))->placeholder('—'),
                TextColumn::make('note')->label(__('Note'))->limit(60)->placeholder('—'),
                TextColumn::make('reviewer.name')->label(__('Reviewed by'))->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->default(AiFlag::STATUS_PENDING)->options([
                    AiFlag::STATUS_PENDING => __('ai.admin.open'),
                    AiFlag::STATUS_ACTIONED => __('ai.admin.actioned'),
                    AiFlag::STATUS_DISMISSED => __('ai.admin.dismissed'),
                ]),
                SelectFilter::make('stage')->label(__('ai.admin.stage'))->options(__('ai.admin.stages')),
            ])
            ->recordActions([
                Action::make('viewText')
                    ->label(__('ai.admin.view_text'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(__('ai.admin.text'))
                    ->modalDescription(__('ai.admin.access_logged'))
                    ->modalSubmitAction(false)
                    ->modalContent(function (AiFlag $record): HtmlString {
                        AuditLog::record(auth()->user(), 'ai_flag.text_viewed', $record);
                        $text = $record->text_purged_at !== null || $record->text === null ? __('ai.admin.text_purged') : $record->text;

                        return new HtmlString('<p dir="auto" style="white-space: pre-line">'.e($text).'</p>');
                    }),
                Action::make('actioned')
                    ->label(__('ai.admin.mark_actioned'))
                    ->color('warning')
                    ->visible(fn (AiFlag $record): bool => $record->status === AiFlag::STATUS_PENDING)
                    ->schema([Textarea::make('note')->label(__('ai.admin.decision_note'))->maxLength(1000)])
                    ->action(fn (AiFlag $record, array $data) => self::decide($record, AiFlag::STATUS_ACTIONED, $data['note'] ?? null)),
                Action::make('dismiss')
                    ->label(__('ai.admin.dismiss'))
                    ->color('gray')
                    ->visible(fn (AiFlag $record): bool => $record->status === AiFlag::STATUS_PENDING)
                    ->schema([Textarea::make('note')->label(__('ai.admin.decision_note'))->maxLength(1000)])
                    ->action(fn (AiFlag $record, array $data) => self::decide($record, AiFlag::STATUS_DISMISSED, $data['note'] ?? null)),
            ]);
    }

    public static function decide(AiFlag $flag, string $status, ?string $note): void
    {
        $flag->forceFill(['status' => $status, 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'review_note' => $note])->save();
        AuditLog::record(auth()->user(), "ai_flag.{$status}", $flag);
        Notification::make()->success()->title(__('Saved'))->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiFlags::route('/'),
        ];
    }
}
