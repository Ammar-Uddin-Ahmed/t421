<?php

namespace App\Filament\Resources\Tracks;

use App\Filament\Resources\Tracks\Pages\CreateTrack;
use App\Filament\Resources\Tracks\Pages\EditTrack;
use App\Filament\Resources\Tracks\Pages\ListTracks;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\Track;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TrackResource extends Resource
{
    protected static ?string $model = Track::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name_en';

    public static function getModelLabel(): string
    {
        return __('Track');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Tracks');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Identity'))
                    ->columns(3)
                    ->schema([
                        TextInput::make('code')
                            ->label(__('Code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        TextInput::make('slug')
                            ->label(__('Slug'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->alphaDash(),
                        ColorPicker::make('color')
                            ->label(__('Colour'))
                            ->required()
                            ->default('#0E5E6F'),
                        TextInput::make('sort')
                            ->label(__('Sort'))
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label(__('Active'))
                            ->default(true),
                    ]),
                Section::make(__('Content'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name_en')->label(__('Name (English)'))->required(),
                        TextInput::make('name_ar')->label(__('Name (Arabic)'))->required()->extraInputAttributes(['dir' => 'rtl']),
                        TextInput::make('tagline_en')->label(__('Tagline (English)')),
                        TextInput::make('tagline_ar')->label(__('Tagline (Arabic)'))->extraInputAttributes(['dir' => 'rtl']),
                        Textarea::make('description_en')->label(__('Description (English)'))->rows(4),
                        Textarea::make('description_ar')->label(__('Description (Arabic)'))->rows(4)->extraInputAttributes(['dir' => 'rtl']),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                ColorColumn::make('color')->label(''),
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
            'index' => ListTracks::route('/'),
            'create' => CreateTrack::route('/create'),
            'edit' => EditTrack::route('/{record}/edit'),
        ];
    }
}
