<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceType;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\StatusColor;
use App\Models\Invoice;
use App\Services\InvoiceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Finance;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getModelLabel(): string
    {
        return __('Invoice');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Invoices');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function downloadPdfAction(): Action
    {
        return Action::make('downloadPdf')
            ->label(__('Download PDF'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(fn (Invoice $record): StreamedResponse => Storage::disk('local')->download(
                app(InvoiceService::class)->pdfPath($record),
                $record->number.'.pdf',
            ));
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make(__('Invoice'))
                    ->columnSpan(['lg' => 2])
                    ->columns(3)
                    ->schema([
                        TextEntry::make('number')->label(__('Number'))->weight('bold')->copyable(),
                        TextEntry::make('type')->label(__('Type'))->badge()->color(fn ($state): string => StatusColor::for($state)),
                        TextEntry::make('issued_at')->label(__('Issued at'))->dateTime(),
                        TextEntry::make('order.number')
                            ->label(__('Order'))
                            ->url(fn (Invoice $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                        TextEntry::make('relatedInvoice.number')->label(__('Related invoice'))->placeholder('—'),
                        TextEntry::make('uuid')->label('UUID')->copyable(),
                        TextEntry::make('buyer_name')->label(__('Buyer')),
                        TextEntry::make('buyer_email')->label(__('Buyer email'))->placeholder('—'),
                        TextEntry::make('buyer_vat_number')->label(__('Buyer VAT no.'))->placeholder('—'),
                        TextEntry::make('seller_name')->label(__('Seller')),
                        TextEntry::make('seller_vat_number')->label(__('Seller VAT no.')),
                    ]),
                Section::make(__('Totals'))
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('subtotal')->label(__('Subtotal'))->money('SAR'),
                        TextEntry::make('vat_amount')->label(__('VAT'))->money('SAR'),
                        TextEntry::make('total')->label(__('Total'))->money('SAR')->weight('bold'),
                    ]),
                Section::make(__('Lines'))
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('lines')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make(__('Description')),
                                TableColumn::make(__('Qty')),
                                TableColumn::make(__('Unit price')),
                                TableColumn::make(__('VAT')),
                                TableColumn::make(__('Line total')),
                            ])
                            ->schema([
                                TextEntry::make('description_en'),
                                TextEntry::make('quantity'),
                                TextEntry::make('unit_price')->money('SAR'),
                                TextEntry::make('vat_amount')->money('SAR'),
                                TextEntry::make('line_total')->money('SAR'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('order'))
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label(__('Number'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('order.number')
                    ->label(__('Order'))
                    ->searchable(),
                TextColumn::make('buyer_name')
                    ->label(__('Buyer'))
                    ->searchable(),
                TextColumn::make('total')
                    ->label(__('Total'))
                    ->money('SAR')
                    ->sortable(),
                TextColumn::make('issued_at')
                    ->label(__('Issued at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('Type'))
                    ->options(InvoiceType::class),
            ])
            ->recordActions([
                ViewAction::make(),
                static::downloadPdfAction(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'view' => ViewInvoice::route('/{record}'),
        ];
    }
}
