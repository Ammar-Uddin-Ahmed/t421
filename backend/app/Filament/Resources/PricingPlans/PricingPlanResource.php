<?php

namespace App\Filament\Resources\PricingPlans;

use App\Filament\Resources\PricingPlans\Pages\EditPricingPlan;
use App\Filament\Resources\PricingPlans\Pages\ListPricingPlans;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\PricingPlan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Plan tiers (F-098): individual, family and school. Structure only. Every plan starts with no price and switched
 * off; prices are the owner's decision (D-20), and a plan cannot be switched on without one.
 */
class PricingPlanResource extends Resource
{
    protected static ?string $model = PricingPlan::class;

    protected static ?string $slug = 'plans';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Finance;

    protected static ?int $navigationSort = 21;

    public static function getModelLabel(): string
    {
        return __('Plan');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Plans');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name_en')->label(__('Name (English)'))->required()->maxLength(80),
            TextInput::make('name_ar')->label(__('Name (Arabic)'))->required()->maxLength(80),
            TextInput::make('seats')->label(__('Learners included'))->numeric()->minValue(1)->maxValue(10000)->required(),
            Select::make('billing_period')->label(__('Billing period'))->required()
                ->options(['month' => __('Monthly'), 'year' => __('Yearly'), 'once' => __('One payment')]),
            TextInput::make('price')->label(__('Price before VAT (SAR)'))->numeric()->minValue(0)->helperText(__('Empty until the owner sets it.')),
            Toggle::make('is_active')->label(__('On sale'))->helperText(__('Needs a price.')),
            Textarea::make('notes')->label(__('Notes'))->maxLength(1000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(__('Code')),
                TextColumn::make('name_en')->label(__('Name'))->formatStateUsing(fn ($state, PricingPlan $record) => $record->name()),
                TextColumn::make('seats')->label(__('Learners included')),
                TextColumn::make('billing_period')->label(__('Billing period')),
                TextColumn::make('price')->label(__('Price before VAT (SAR)'))->placeholder(__('Not set')),
                IconColumn::make('is_active')->label(__('On sale'))->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPricingPlans::route('/'),
            'edit' => EditPricingPlan::route('/{record}/edit'),
        ];
    }
}
