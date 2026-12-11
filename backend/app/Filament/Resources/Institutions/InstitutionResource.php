<?php

namespace App\Filament\Resources\Institutions;

use App\Filament\Resources\Institutions\Pages\CreateInstitution;
use App\Filament\Resources\Institutions\Pages\EditInstitution;
use App\Filament\Resources\Institutions\Pages\ListInstitutions;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\Institution;
use App\Services\Standards\OneRosterExport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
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

/** F-072 institutions and their portal staff; F-075 OneRoster export of their cohorts. */
class InstitutionResource extends Resource
{
    protected static ?string $model = Institution::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::People;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('Institution');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Institutions');
    }

    /** @return array<string, string> */
    public static function boardOptions(): array
    {
        return array_map(fn (string $label): string => __($label), config('lisan.curriculum_boards'));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name_en')->label(__('Name (English)'))->required()->maxLength(255),
                    TextInput::make('name_ar')->label(__('Name (Arabic)'))->required()->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                    TextInput::make('country')->label(__('Country code (ISO, 2 letters)'))->required()->length(2)->regex('/^[A-Za-z]{2}$/')
                        ->dehydrateStateUsing(fn (?string $state): string => strtoupper((string) $state))->placeholder('SA'),
                    Select::make('curriculum_board')->label(__('Curriculum board'))->options(static::boardOptions())->placeholder(__('None')),
                    Select::make('staff')->label(__('Portal staff'))->relationship('staff', 'name')->multiple()->searchable()->preload()
                        ->helperText(__('These people see the institution portal: its cohorts, progress and exports.'))->columnSpanFull(),
                    Toggle::make('is_active')->label(__('Active'))->default(true),
                ]),
            // F-112: academic years and the grade programmes learners progress through (in this order).
            Section::make(__('Academic structure'))
                ->columnSpanFull()
                ->schema([
                    Repeater::make('academicYears')->label(__('Academic years'))->relationship()
                        ->schema([
                            TextInput::make('name')->label(__('Name'))->required()->maxLength(40)->placeholder('2026-2027'),
                            DatePicker::make('starts_on')->label(__('Starts'))->required(),
                            DatePicker::make('ends_on')->label(__('Ends'))->required()->after('starts_on'),
                            Toggle::make('is_current')->label(__('Current year')),
                        ])->columns(4)->defaultItems(0)->addActionLabel(__('Add academic year')),
                    Repeater::make('gradeProgrammes')->label(__('Grades and programmes'))->relationship()->orderColumn('sort')
                        ->schema([
                            TextInput::make('name_en')->label(__('Name (English)'))->required()->maxLength(255),
                            TextInput::make('name_ar')->label(__('Name (Arabic)'))->required()->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                        ])->columns(2)->defaultItems(0)->addActionLabel(__('Add grade or programme')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['cohorts', 'staff']))
            ->columns([
                TextColumn::make('name_en')->label(__('Name'))->description(fn (Institution $r): string => $r->name_ar)->searchable(['name_en', 'name_ar']),
                TextColumn::make('country')->label(__('Country')),
                TextColumn::make('curriculum_board')->label(__('Curriculum board'))->formatStateUsing(fn (?string $state): string => static::boardOptions()[$state] ?? '—'),
                TextColumn::make('cohorts_count')->label(__('Cohorts')),
                TextColumn::make('staff_count')->label(__('Portal staff')),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('oneRoster')
                    ->label(__('Export OneRoster'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (Institution $record) {
                        $export = app(OneRosterExport::class);

                        return response()->download($export->zip($record), $export->filename($record))->deleteFileAfterSend();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstitutions::route('/'),
            'create' => CreateInstitution::route('/create'),
            'edit' => EditInstitution::route('/{record}/edit'),
        ];
    }
}
