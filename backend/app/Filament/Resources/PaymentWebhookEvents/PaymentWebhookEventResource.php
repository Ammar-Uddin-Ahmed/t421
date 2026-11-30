<?php

namespace App\Filament\Resources\PaymentWebhookEvents;

use App\Filament\Resources\PaymentWebhookEvents\Pages\ListPaymentWebhookEvents;
use App\Filament\Resources\PaymentWebhookEvents\Pages\ViewPaymentWebhookEvent;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\PaymentWebhookEvent;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\CodeEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class PaymentWebhookEventResource extends Resource
{
    protected static ?string $model = PaymentWebhookEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Finance;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('Webhook event');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Webhook events');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('gateway')->label(__('Gateway'))->badge(),
                        TextEntry::make('event_id')->label(__('Event ID'))->copyable(),
                        TextEntry::make('event_type')->label(__('Event type'))->placeholder('—'),
                        TextEntry::make('payment.gateway_reference')->label(__('Payment'))->placeholder('—'),
                        IconEntry::make('signature_valid')->label(__('Signature valid'))->boolean(),
                        TextEntry::make('processed_at')->label(__('Processed at'))->dateTime()->placeholder('—'),
                        TextEntry::make('error')->label(__('Error'))->placeholder('—')->color('danger')->columnSpanFull(),
                        CodeEntry::make('payload')
                            ->label(__('Payload'))
                            ->state(fn (PaymentWebhookEvent $record): string => (string) json_encode($record->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Received at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('gateway')
                    ->label(__('Gateway'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('event_id')
                    ->label(__('Event ID'))
                    ->searchable()
                    ->limit(24),
                TextColumn::make('event_type')
                    ->label(__('Event type'))
                    ->placeholder('—'),
                IconColumn::make('signature_valid')
                    ->label(__('Signature'))
                    ->boolean(),
                TextColumn::make('processed_at')
                    ->label(__('Processed at'))
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('error')
                    ->label(__('Error'))
                    ->limit(40)
                    ->color('danger')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('gateway')
                    ->label(__('Gateway'))
                    ->options(['sandbox' => 'Sandbox', 'alinma' => 'Alinma Pay']),
                TernaryFilter::make('signature_valid')
                    ->label(__('Signature valid')),
                TernaryFilter::make('processed_at')
                    ->label(__('Processed'))
                    ->nullable(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentWebhookEvents::route('/'),
            'view' => ViewPaymentWebhookEvent::route('/{record}'),
        ];
    }
}
