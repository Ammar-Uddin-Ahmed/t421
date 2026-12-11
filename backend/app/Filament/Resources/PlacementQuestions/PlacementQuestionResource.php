<?php

namespace App\Filament\Resources\PlacementQuestions;

use App\Enums\CefrLevel;
use App\Filament\Resources\PlacementQuestions\Pages\CreatePlacementQuestion;
use App\Filament\Resources\PlacementQuestions\Pages\EditPlacementQuestion;
use App\Filament\Resources\PlacementQuestions\Pages\ListPlacementQuestions;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\PlacementQuestion;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** F-034: the placement test question bank, one CEFR level per question. Only published questions are asked. */
class PlacementQuestionResource extends Resource
{
    protected static ?string $model = PlacementQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('Placement question');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Placement questions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('cefr_level')->label(__('CEFR level'))->options(CefrLevel::class)->required(),
                    TextInput::make('sort')->label(__('Sort'))->numeric()->default(0),
                    Textarea::make('prompt_en')->label(__('Question (English)'))->required()->rows(2),
                    Textarea::make('prompt_ar')->label(__('Question (Arabic)'))->required()->rows(2)->extraInputAttributes(['dir' => 'rtl']),
                    Repeater::make('options')
                        ->label(__('Answers'))
                        ->schema([
                            TextInput::make('en')->label(__('English'))->required(),
                            TextInput::make('ar')->label(__('Arabic'))->required()->extraInputAttributes(['dir' => 'rtl']),
                        ])
                        ->columns(2)
                        ->minItems(2)
                        ->maxItems(6)
                        ->columnSpanFull(),
                    TextInput::make('correct_index')
                        ->label(__('Correct answer (1 = first)'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(6)
                        ->required()
                        ->formatStateUsing(fn ($state): ?int => $state === null ? null : (int) $state + 1)
                        ->dehydrateStateUsing(fn ($state): int => (int) $state - 1),
                    Toggle::make('is_published')->label(__('Published'))->helperText(__('Publish only after a second person has checked the question.')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('cefr_level')
            ->columns([
                TextColumn::make('cefr_level')->label(__('CEFR level'))->badge()->sortable(),
                TextColumn::make('prompt_en')->label(__('Question'))->limit(70)->searchable(),
                IconColumn::make('is_published')->label(__('Published'))->boolean(),
            ])
            ->filters([SelectFilter::make('cefr_level')->label(__('CEFR level'))->options(CefrLevel::class)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlacementQuestions::route('/'),
            'create' => CreatePlacementQuestion::route('/create'),
            'edit' => EditPlacementQuestion::route('/{record}/edit'),
        ];
    }
}
