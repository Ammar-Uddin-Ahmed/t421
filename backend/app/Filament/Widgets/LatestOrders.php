<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\StatusColor;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Latest orders'))
            ->description(__('The most recent checkouts, newest first.'))
            ->query(fn () => Order::query()->with(['user', 'course'])->latest())
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->emptyStateIcon('heroicon-o-shopping-cart')
            ->emptyStateHeading(__('No orders yet'))
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('number')
                    ->label(__('Number'))
                    ->weight('medium')
                    ->fontFamily('mono')
                    ->copyable(),
                TextColumn::make('user.name')
                    ->label(__('Customer'))
                    ->description(fn (Order $record): ?string => $record->user?->email),
                TextColumn::make('course.title_en')
                    ->label(__('Course'))
                    ->state(fn (Order $record): ?string => $record->course?->tr('title'))
                    ->limit(36),
                TextColumn::make('total')->label(__('Total'))->money('SAR')->weight('semibold')->alignEnd(),
                TextColumn::make('status')->label(__('Status'))->badge()->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('created_at')
                    ->label(__('Created at'))
                    ->since()
                    ->dateTimeTooltip('j M Y · H:i'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(__('View'))
                    ->icon('heroicon-o-eye')
                    ->url(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
