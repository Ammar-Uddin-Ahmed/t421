<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\StatusColor;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Finance;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Payment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Payments');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function markReconciledAction(): Action
    {
        return Action::make('markReconciled')
            ->label(__('Mark reconciled'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Payment $record): bool => $record->reconciled_at === null && $record->status === PaymentStatus::Captured)
            ->action(function (Payment $record): void {
                $record->update(['reconciled_at' => now()]);

                Notification::make()->title(__('Payment marked as reconciled'))->success()->send();
            });
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Payment'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('order.number')
                            ->label(__('Order'))
                            ->url(fn (Payment $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                        TextEntry::make('gateway')->label(__('Gateway'))->badge(),
                        TextEntry::make('gateway_reference')->label(__('Gateway reference'))->copyable()->placeholder('—'),
                        TextEntry::make('status')->label(__('Status'))->badge()->color(fn ($state): string => StatusColor::for($state)),
                        TextEntry::make('method')->label(__('Method'))->placeholder('—'),
                        TextEntry::make('card')
                            ->label(__('Card'))
                            ->state(fn (Payment $record): ?string => $record->card_last4 ? strtoupper((string) $record->card_brand).' •••• '.$record->card_last4 : null)
                            ->placeholder('—'),
                        TextEntry::make('amount')->label(__('Amount'))->money('SAR'),
                        TextEntry::make('paid_at')->label(__('Paid at'))->dateTime()->placeholder('—'),
                        IconEntry::make('is_reconciled')
                            ->label(__('Reconciled'))
                            ->state(fn (Payment $record): bool => $record->reconciled_at !== null)
                            ->boolean(),
                        TextEntry::make('reconciled_at')->label(__('Reconciled at'))->dateTime()->placeholder('—'),
                        TextEntry::make('failure_reason')->label(__('Failure reason'))->placeholder('—')->columnSpan(2),
                    ]),
                Section::make(__('Gateway response'))
                    ->collapsed()
                    ->columnSpanFull()
                    ->schema([
                        KeyValueEntry::make('raw_response')
                            ->hiddenLabel()
                            ->state(fn (Payment $record): array => collect($record->raw_response ?? [])
                                ->map(fn ($value): string => is_scalar($value) || $value === null ? (string) $value : json_encode($value))
                                ->all()),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('order.user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.number')
                    ->label(__('Order'))
                    ->description(fn (Payment $record): ?string => $record->order?->user?->name)
                    ->searchable(),
                TextColumn::make('gateway')
                    ->label(__('Gateway'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('gateway_reference')
                    ->label(__('Reference'))
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('method')
                    ->label(__('Method'))
                    ->placeholder('—'),
                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->money('SAR')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
                IconColumn::make('is_reconciled')
                    ->label(__('Reconciled'))
                    ->state(fn (Payment $record): bool => $record->reconciled_at !== null)
                    ->boolean()
                    ->tooltip(fn (Payment $record): ?string => $record->reconciled_at?->toDateTimeString()),
                TextColumn::make('paid_at')
                    ->label(__('Paid at'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('gateway')
                    ->label(__('Gateway'))
                    ->options(['sandbox' => 'Sandbox', 'alinma' => 'Alinma Pay']),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(PaymentStatus::class),
                SelectFilter::make('method')
                    ->label(__('Method'))
                    ->options(PaymentMethod::class),
                TernaryFilter::make('reconciled_at')
                    ->label(__('Reconciled'))
                    ->nullable(),
            ])
            ->recordActions([
                ViewAction::make(),
                static::markReconciledAction(),
            ])
            ->toolbarActions([
                BulkAction::make('markReconciledBulk')
                    ->label(__('Mark reconciled'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        $count = Payment::query()
                            ->whereKey($records->modelKeys())
                            ->whereNull('reconciled_at')
                            ->update(['reconciled_at' => now()]);

                        Notification::make()
                            ->title(__(':count payments marked as reconciled', ['count' => $count]))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'view' => ViewPayment::route('/{record}'),
        ];
    }
}
