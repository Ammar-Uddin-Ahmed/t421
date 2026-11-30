<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\StatusColor;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use App\Services\RefundService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Finance;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getModelLabel(): string
    {
        return __('Order');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Orders');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function refundAction(): Action
    {
        return Action::make('refund')
            ->label(__('Refund'))
            ->icon(Heroicon::OutlinedReceiptRefund)
            ->color('danger')
            ->visible(fn (Order $record): bool => $record->isPaid() && bccomp($record->refundableAmount(), '0', 2) > 0)
            ->modalHeading(fn (Order $record): string => __('Refund order :number', ['number' => $record->number]))
            ->modalDescription(__('The refund is sent to the original payment gateway and a credit note is issued automatically.'))
            ->modalSubmitActionLabel(__('Refund'))
            ->fillForm(fn (Order $record): array => [
                'amount' => $record->refundableAmount(),
            ])
            ->schema([
                TextInput::make('amount')
                    ->label(__('Amount (SAR, incl. VAT)'))
                    ->numeric()
                    ->minValue(0.01)
                    ->maxValue(fn (Order $record): float => (float) $record->refundableAmount())
                    ->step('0.01')
                    ->prefix('SAR')
                    ->required(),
                Textarea::make('reason')
                    ->label(__('Reason'))
                    ->maxLength(255)
                    ->rows(3),
            ])
            ->action(function (Order $record, array $data, Action $action): void {
                /** @var User $admin */
                $admin = auth()->user();

                try {
                    $refund = app(RefundService::class)->refund(
                        $record,
                        number_format((float) $data['amount'], 2, '.', ''),
                        $data['reason'] ?? null,
                        $admin,
                    );
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title(__('Refund failed'))
                        ->body(Arr::first(Arr::flatten($exception->errors())) ?? $exception->getMessage())
                        ->danger()
                        ->send();

                    $action->halt();

                    return;
                }

                Notification::make()
                    ->title(__('Refund of SAR :amount completed', ['amount' => $refund->amount]))
                    ->body($refund->creditNote ? __('Credit note :number issued.', ['number' => $refund->creditNote->number]) : null)
                    ->success()
                    ->send();
            });
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make(__('Order'))
                    ->columnSpan(['lg' => 2])
                    ->columns(3)
                    ->schema([
                        TextEntry::make('number')->label(__('Number'))->copyable()->weight('bold'),
                        TextEntry::make('status')->label(__('Status'))->badge()->color(fn ($state): string => StatusColor::for($state)),
                        TextEntry::make('paid_at')->label(__('Paid at'))->dateTime()->placeholder('—'),
                        TextEntry::make('user.name')->label(__('Customer')),
                        TextEntry::make('user.email')->label(__('Email'))->copyable(),
                        TextEntry::make('created_at')->label(__('Created at'))->dateTime(),
                        TextEntry::make('course.title_en')->label(__('Course')),
                        TextEntry::make('cohort.name')->label(__('Cohort')),
                        TextEntry::make('enrollment.status')->label(__('Enrollment'))->badge()->color(fn ($state): string => StatusColor::for($state))->placeholder('—'),
                    ]),
                Section::make(__('Totals'))
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('subtotal')->label(__('Subtotal'))->money('SAR'),
                        TextEntry::make('vat_amount')
                            ->label(fn (Order $record): string => __('VAT (:rate%)', ['rate' => rtrim(rtrim((string) $record->vat_rate, '0'), '.')]))
                            ->money('SAR'),
                        TextEntry::make('total')->label(__('Total'))->money('SAR')->weight('bold'),
                        TextEntry::make('refunded_amount')->label(__('Refunded'))->money('SAR')->color('danger'),
                        TextEntry::make('refundable')
                            ->label(__('Refundable'))
                            ->state(fn (Order $record): string => $record->refundableAmount())
                            ->money('SAR'),
                    ]),
                Section::make(__('Payments'))
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('payments')
                            ->hiddenLabel()
                            ->placeholder(__('No payments yet.'))
                            ->table([
                                RepeatableEntry\TableColumn::make(__('Gateway')),
                                RepeatableEntry\TableColumn::make(__('Reference')),
                                RepeatableEntry\TableColumn::make(__('Method')),
                                RepeatableEntry\TableColumn::make(__('Amount')),
                                RepeatableEntry\TableColumn::make(__('Status')),
                                RepeatableEntry\TableColumn::make(__('Paid at')),
                                RepeatableEntry\TableColumn::make(__('Reconciled')),
                            ])
                            ->schema([
                                TextEntry::make('gateway'),
                                TextEntry::make('gateway_reference')->placeholder('—'),
                                TextEntry::make('method')->placeholder('—'),
                                TextEntry::make('amount')->money('SAR'),
                                TextEntry::make('status')->badge()->color(fn ($state): string => StatusColor::for($state)),
                                TextEntry::make('paid_at')->dateTime()->placeholder('—'),
                                TextEntry::make('reconciled_at')->dateTime()->placeholder(__('No')),
                            ]),
                    ]),
                Grid::make(2)
                    ->columnSpanFull()
                    ->schema([
                        Section::make(__('Invoices & credit notes'))
                            ->schema([
                                RepeatableEntry::make('invoices')
                                    ->hiddenLabel()
                                    ->placeholder(__('No invoices yet.'))
                                    ->table([
                                        RepeatableEntry\TableColumn::make(__('Number')),
                                        RepeatableEntry\TableColumn::make(__('Type')),
                                        RepeatableEntry\TableColumn::make(__('Total')),
                                        RepeatableEntry\TableColumn::make(__('Issued at')),
                                    ])
                                    ->schema([
                                        TextEntry::make('number')
                                            ->url(fn (Invoice $record): string => InvoiceResource::getUrl('view', ['record' => $record])),
                                        TextEntry::make('type')->badge()->color(fn ($state): string => StatusColor::for($state)),
                                        TextEntry::make('total')->money('SAR'),
                                        TextEntry::make('issued_at')->dateTime(),
                                    ]),
                            ]),
                        Section::make(__('Refunds'))
                            ->schema([
                                RepeatableEntry::make('refunds')
                                    ->hiddenLabel()
                                    ->placeholder(__('No refunds.'))
                                    ->table([
                                        RepeatableEntry\TableColumn::make(__('Amount')),
                                        RepeatableEntry\TableColumn::make(__('Status')),
                                        RepeatableEntry\TableColumn::make(__('Reason')),
                                        RepeatableEntry\TableColumn::make(__('By')),
                                        RepeatableEntry\TableColumn::make(__('Processed at')),
                                    ])
                                    ->schema([
                                        TextEntry::make('amount')->money('SAR'),
                                        TextEntry::make('status')->badge()->color(fn ($state): string => StatusColor::for($state)),
                                        TextEntry::make('reason')->placeholder('—'),
                                        TextEntry::make('processor.name')->placeholder('—'),
                                        TextEntry::make('processed_at')->dateTime()->placeholder('—'),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'course']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label(__('Number'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('user.name')
                    ->label(__('Customer'))
                    ->description(fn (Order $record): ?string => $record->user?->email)
                    ->searchable(),
                TextColumn::make('course.title_en')
                    ->label(__('Course'))
                    ->toggleable(),
                TextColumn::make('total')
                    ->label(__('Total'))
                    ->money('SAR')
                    ->sortable(),
                TextColumn::make('refunded_amount')
                    ->label(__('Refunded'))
                    ->money('SAR')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('paid_at')
                    ->label(__('Paid at'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('Created at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(OrderStatus::class)
                    ->multiple(),
                Filter::make('paid_this_month')
                    ->label(__('Paid this month'))
                    ->query(fn (Builder $query): Builder => $query->where('paid_at', '>=', now()->startOfMonth())),
            ])
            ->recordActions([
                ViewAction::make(),
                static::refundAction(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
