<?php

namespace App\Filament\Resources\Scholarships;

use App\Filament\Resources\Scholarships\Pages\ListScholarships;
use App\Filament\Resources\TeacherProfiles\TeacherProfileResource;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\Scholarship;
use App\Services\ScholarshipService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Scholarship requests (F-098). An administrator awards a percentage off one course or declines with a reason; both
 * are recorded in the audit log. Who qualifies is the owner's decision (D-20); this screen only records it.
 */
class ScholarshipResource extends Resource
{
    protected static ?string $model = Scholarship::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Finance;

    protected static ?int $navigationSort = 20;

    public static function getModelLabel(): string
    {
        return __('Scholarship request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Scholarships');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'course', 'decider']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label(__('Learner'))->searchable(),
                TextColumn::make('course.title_en')->label(__('Course'))->formatStateUsing(fn ($state, Scholarship $record) => $record->course?->tr('title')),
                TextColumn::make('reason')->label(__('Reason'))->limit(80)->wrap(),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'awarded', 'used' => 'success', 'pending' => 'warning', default => 'gray'
                    }),
                TextColumn::make('percent')->label(__('Percent'))->suffix('%'),
                TextColumn::make('decider.name')->label(__('Decided by')),
                TextColumn::make('created_at')->label(__('Sent'))->date(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options([
                    'pending' => __('Pending'), 'awarded' => __('Awarded'), 'declined' => __('Declined'), 'used' => __('Used'), 'withdrawn' => __('Withdrawn'),
                ]),
            ])
            ->recordActions([
                Action::make('award')
                    ->label(__('Award'))
                    ->color('success')
                    ->visible(fn (Scholarship $record): bool => $record->status === Scholarship::PENDING)
                    ->schema([
                        TextInput::make('percent')->label(__('Percent off the course fee'))->numeric()->minValue(1)->maxValue(100)->required(),
                        Textarea::make('note')->label(__('Note (only staff see it)'))->maxLength(1000),
                    ])
                    ->action(fn (Scholarship $record, array $data) => TeacherProfileResource::run(fn () => app(ScholarshipService::class)->award($record, auth()->user(), (int) $data['percent'], $data['note'] ?? null))),
                Action::make('decline')
                    ->label(__('Decline'))
                    ->color('danger')
                    ->visible(fn (Scholarship $record): bool => $record->status === Scholarship::PENDING)
                    ->schema([Textarea::make('note')->label(__('Reason (the learner sees it)'))->required()->maxLength(1000)])
                    ->action(fn (Scholarship $record, array $data) => TeacherProfileResource::run(fn () => app(ScholarshipService::class)->decline($record, auth()->user(), $data['note']))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListScholarships::route('/')];
    }
}
