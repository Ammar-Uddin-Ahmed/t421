<?php

namespace App\Filament\Resources\MessageReports;

use App\Enums\ReportReason;
use App\Filament\Resources\MessageReports\Pages\ListMessageReports;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\MessageReport;
use App\Services\ChatService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Chat moderation queue (F-101): every reported message, open reports first. Admins decide; each decision is recorded. */
class MessageReportResource extends Resource
{
    protected static ?string $model = MessageReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Safety;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Reported message');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Reported messages');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = MessageReport::query()->where('status', MessageReport::STATUS_PENDING)->count();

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
            ->modifyQueryUsing(fn ($query) => $query->with(['message.user', 'message.conversation', 'reporter', 'reviewer'])->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END"))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('Reported'))->dateTime()->sortable(),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        MessageReport::STATUS_PENDING => __('Open'),
                        MessageReport::STATUS_HIDDEN => __('Message hidden'),
                        default => __('Dismissed'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        MessageReport::STATUS_PENDING => 'danger',
                        MessageReport::STATUS_HIDDEN => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('reason')->label(__('Reason'))->badge()->color('gray'),
                TextColumn::make('message.body')->label(__('Message'))->limit(80)->wrap(),
                TextColumn::make('message.user.name')->label(__('Sender')),
                TextColumn::make('reporter.name')->label(__('Reported by')),
                TextColumn::make('note')->label(__('Note'))->limit(60)->placeholder('—'),
                TextColumn::make('reviewer.name')->label(__('Reviewed by'))->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->default(MessageReport::STATUS_PENDING)->options([
                    MessageReport::STATUS_PENDING => __('Open'),
                    MessageReport::STATUS_HIDDEN => __('Message hidden'),
                    MessageReport::STATUS_DISMISSED => __('Dismissed'),
                ]),
                SelectFilter::make('reason')->label(__('Reason'))->options(ReportReason::class),
            ])
            ->recordActions([
                Action::make('hide')
                    ->label(__('Hide message'))
                    ->color('danger')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->visible(fn (MessageReport $record): bool => $record->status === MessageReport::STATUS_PENDING)
                    ->requiresConfirmation()
                    ->schema([Textarea::make('note')->label(__('Decision note'))->maxLength(1000)])
                    ->action(function (MessageReport $record, array $data): void {
                        app(ChatService::class)->hideReported($record, auth()->user(), $data['note'] ?? null);
                        Notification::make()->success()->title(__('Message hidden for everyone.'))->send();
                    }),
                Action::make('dismiss')
                    ->label(__('Dismiss'))
                    ->color('gray')
                    ->visible(fn (MessageReport $record): bool => $record->status === MessageReport::STATUS_PENDING)
                    ->schema([Textarea::make('note')->label(__('Decision note'))->maxLength(1000)])
                    ->action(function (MessageReport $record, array $data): void {
                        app(ChatService::class)->dismissReport($record, auth()->user(), $data['note'] ?? null);
                        Notification::make()->success()->title(__('Report dismissed.'))->send();
                    }),
                Action::make('suspendSender')
                    ->label(__('Suspend sender'))
                    ->color('danger')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->visible(fn (MessageReport $record): bool => (bool) $record->message?->user?->is_active && ! $record->message->user->isAdmin())
                    ->requiresConfirmation()
                    ->modalDescription(__('The sender can no longer sign in until an administrator reactivates the account.'))
                    ->action(function (MessageReport $record): void {
                        $sender = $record->message->user;
                        $sender->forceFill(['is_active' => false])->save();
                        $sender->tokens()->delete();
                        Notification::make()->success()->title(__('Sender suspended.'))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMessageReports::route('/'),
        ];
    }
}
