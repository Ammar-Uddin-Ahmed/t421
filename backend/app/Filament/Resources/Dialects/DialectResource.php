<?php

namespace App\Filament\Resources\Dialects;

use App\Filament\Resources\Dialects\Pages\CreateDialect;
use App\Filament\Resources\Dialects\Pages\EditDialect;
use App\Filament\Resources\Dialects\Pages\ListDialects;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\Dialect;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DialectResource extends Resource
{
    protected static ?string $model = Dialect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name_en';

    public static function getModelLabel(): string
    {
        return __('Accent');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Accents');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('code')
                            ->label(__('Code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->maxLength(30),
                        TextInput::make('sort')
                            ->label(__('Sort'))
                            ->numeric()
                            ->default(0),
                        TextInput::make('name_en')->label(__('Name (English)'))->required(),
                        TextInput::make('name_ar')->label(__('Name (Arabic)'))->required()->extraInputAttributes(['dir' => 'rtl']),
                        TextInput::make('region_en')->label(__('Region (English)')),
                        TextInput::make('region_ar')->label(__('Region (Arabic)'))->extraInputAttributes(['dir' => 'rtl']),
                        Toggle::make('is_active')->label(__('Active'))->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('code')->label(__('Code'))->badge(),
                TextColumn::make('name_en')->label(__('Name (English)'))->searchable(),
                TextColumn::make('name_ar')->label(__('Name (Arabic)'))->searchable(),
                TextColumn::make('courses_count')->label(__('Courses'))->counts('courses'),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDialects::route('/'),
            'create' => CreateDialect::route('/create'),
            'edit' => EditDialect::route('/{record}/edit'),
        ];
    }
}
