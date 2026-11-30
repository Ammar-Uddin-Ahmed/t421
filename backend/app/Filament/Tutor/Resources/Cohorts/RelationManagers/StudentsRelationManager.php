<?php

namespace App\Filament\Tutor\Resources\Cohorts\RelationManagers;

use App\Enums\EnrollmentStatus;
use App\Filament\Support\StatusColor;
use App\Filament\Tutor\Pages\Chat;
use App\Filament\Tutor\TutorScope;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Services\ChatService;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Students');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->recordTitleAttribute('id')
            ->defaultSort('enrolled_at')
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('Student'))
                    ->description(fn (Enrollment $record): ?string => $record->user?->email)
                    ->searchable(),
                TextColumn::make('user.country')
                    ->label(__('Country'))
                    ->placeholder('—'),
                TextColumn::make('progress_percent')
                    ->label(__('Progress'))
                    ->suffix('%')
                    ->sortable()
                    ->color(fn (int $state): string => $state >= 75 ? 'success' : ($state >= 25 ? 'warning' : 'gray')),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('enrolled_at')
                    ->label(__('Enrolled at'))
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(EnrollmentStatus::class),
            ])
            ->recordActions([
                Action::make('message')
                    ->label(__('Message'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('gray')
                    ->visible(fn (Enrollment $record): bool => $record->user !== null
                        && $this->getOwnerRecord()->getAttribute('tutor_id') === TutorScope::user()->id)
                    ->action(function (Enrollment $record) {
                        /** @var Cohort $cohort */
                        $cohort = $this->getOwnerRecord();

                        $conversation = app(ChatService::class)->directConversation($record->user, TutorScope::user(), $cohort);

                        return redirect(Chat::getUrl(['conversation' => $conversation->id]));
                    }),
            ]);
    }
}
