<?php

namespace App\Filament\Resources\Refunds;

use App\Enums\RefundStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Refunds\Pages\ListRefunds;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\StatusColor;
use App\Models\Refund;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RefundResource extends Resource
{
    protected static ?string $model = Refund::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Finance;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('Refund');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Refunds');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['order.user', 'processor', 'creditNote', 'payment']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.number')
                    ->label(__('Order'))
                    ->description(fn (Refund $record): ?string => $record->order?->user?->name)
                    ->url(fn (Refund $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null)
                    ->searchable(),
                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->money('SAR')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('reason')
                    ->label(__('Reason'))
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('payment.gateway')
                    ->label(__('Gateway'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('gateway_reference')
                    ->label(__('Gateway reference'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('creditNote.number')
                    ->label(__('Credit note'))
                    ->url(fn (Refund $record): ?string => $record->creditNote ? InvoiceResource::getUrl('view', ['record' => $record->creditNote]) : null)
                    ->placeholder('—'),
                TextColumn::make('processor.name')
                    ->label(__('Processed by'))
                    ->placeholder('—'),
                TextColumn::make('processed_at')
                    ->label(__('Processed at'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(RefundStatus::class),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRefunds::route('/'),
        ];
    }
}
