<?php

namespace App\Filament\Resources\TeacherRatings;

use App\Filament\Resources\TeacherRatings\Pages\ListTeacherRatings;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\TeacherRating;
use App\Services\TeacherRatingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * F-111: learners' ratings of teachers and scholars. Comments stay hidden from the teacher until approved here; a rating
 * can be hidden (it then stops counting in averages). Averages per teacher are shown above the table.
 */
class TeacherRatingResource extends Resource
{
    protected static ?string $model = TeacherRating::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::People;

    protected static ?int $navigationSort = 7;

    public static function getModelLabel(): string
    {
        return __('Teacher rating');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Teacher ratings');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return collect([TeacherRating::PENDING, TeacherRating::APPROVED, TeacherRating::HIDDEN])
            ->mapWithKeys(fn (string $s): array => [$s => __('lms.rating_status.'.$s)])->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['teacher', 'learner']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('teacher.name')->label(__('Teacher'))->searchable(),
                TextColumn::make('learner.name')->label(__('Learner'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('subject_type')->label(__('For'))->formatStateUsing(fn (string $state): string => match ($state) {
                    TeacherRating::SUBJECT_LIVE_SESSION => __('Live class'), TeacherRating::SUBJECT_ASSIGNMENT => __('Assignment'), default => __('Expert session'),
                }),
                TextColumn::make('stars')->label(__('Stars'))->sortable(),
                TextColumn::make('comment')->label(__('Comment'))->wrap()->limit(120)->placeholder('—'),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (string $state): string => static::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        TeacherRating::APPROVED => 'success', TeacherRating::HIDDEN => 'danger', default => 'warning'
                    }),
                TextColumn::make('created_at')->label(__('Date'))->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(static::statusOptions()),
                SelectFilter::make('teacher_id')->label(__('Teacher'))->relationship('teacher', 'name')->searchable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('Approve'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (TeacherRating $r): bool => $r->status !== TeacherRating::APPROVED)
                    ->action(fn (TeacherRating $r) => app(TeacherRatingService::class)->moderate($r, Auth::user(), TeacherRating::APPROVED)),
                Action::make('hide')
                    ->label(__('Hide'))
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (TeacherRating $r): bool => $r->status !== TeacherRating::HIDDEN)
                    ->action(fn (TeacherRating $r) => app(TeacherRatingService::class)->moderate($r, Auth::user(), TeacherRating::HIDDEN)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTeacherRatings::route('/')];
    }
}
