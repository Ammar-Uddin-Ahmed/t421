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
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Latest orders'))
            ->query(fn () => Order::query()->with(['user', 'course'])->latest())
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->columns([
                TextColumn::make('number')->label(__('Number')),
                TextColumn::make('user.name')->label(__('Customer')),
                TextColumn::make('course.title_en')->label(__('Course')),
                TextColumn::make('total')->label(__('Total'))->money('SAR'),
                TextColumn::make('status')->label(__('Status'))->badge()->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('created_at')->label(__('Created at'))->since(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(__('View'))
                    ->icon('heroicon-o-eye')
                    ->url(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
