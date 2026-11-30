<?php

namespace App\Filament\Resources\Enrollments;

use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Enrollments\Pages\EditEnrollment;
use App\Filament\Resources\Enrollments\Pages\ListEnrollments;
use App\Filament\Resources\Enrollments\Pages\ViewEnrollment;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\StatusColor;
use App\Models\Enrollment;
use App\Models\Track;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EnrollmentResource extends Resource
{
    protected static ?string $model = Enrollment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Delivery;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Enrollment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Enrollments');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Only the status and progress are editable; enrollments are created by the checkout flow. */
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label(__('Status'))
                            ->options(EnrollmentStatus::class)
                            ->required(),
                        TextInput::make('progress_percent')
                            ->label(__('Progress (%)'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Enrollment'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('user.name')->label(__('Learner')),
                        TextEntry::make('user.email')->label(__('Email')),
                        TextEntry::make('status')->label(__('Status'))->badge()->color(fn ($state): string => StatusColor::for($state)),
                        TextEntry::make('course.title_en')->label(__('Course')),
                        TextEntry::make('cohort.name')->label(__('Cohort')),
                        TextEntry::make('cohort.tutor.name')->label(__('Tutor'))->placeholder('—'),
                        TextEntry::make('progress_percent')->label(__('Progress'))->suffix('%'),
                        TextEntry::make('enrolled_at')->label(__('Enrolled at'))->dateTime()->placeholder('—'),
                        TextEntry::make('completed_at')->label(__('Completed at'))->dateTime()->placeholder('—'),
                        TextEntry::make('order.number')->label(__('Order'))->placeholder('—'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'course.track', 'cohort']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('Learner'))
                    ->description(fn (Enrollment $record): ?string => $record->user?->email)
                    ->searchable(),
                TextColumn::make('course.title_en')
                    ->label(__('Course'))
                    ->searchable(),
                TextColumn::make('cohort.name')
                    ->label(__('Cohort')),
                TextColumn::make('course.track.name_en')
                    ->label(__('Track'))
                    ->badge()
                    ->color(fn (Enrollment $record): string => $record->course?->track?->code === 'quran' ? 'success' : 'info')
                    ->toggleable(),
                TextColumn::make('progress_percent')
                    ->label(__('Progress'))
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('enrolled_at')
                    ->label(__('Enrolled at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(EnrollmentStatus::class),
                SelectFilter::make('track')
                    ->label(__('Track'))
                    ->options(fn (): array => Track::query()->orderBy('sort')->pluck('name_en', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, $trackId): Builder => $query->whereHas('course', fn (Builder $course) => $course->where('track_id', $trackId)),
                    )),
                SelectFilter::make('cohort')
                    ->label(__('Cohort'))
                    ->relationship('cohort', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => $record->course?->title_en.' · '.$record->name)
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnrollments::route('/'),
            'view' => ViewEnrollment::route('/{record}'),
            'edit' => EditEnrollment::route('/{record}/edit'),
        ];
    }
}
