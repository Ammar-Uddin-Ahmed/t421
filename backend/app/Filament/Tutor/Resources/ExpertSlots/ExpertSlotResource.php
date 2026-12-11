<?php

namespace App\Filament\Tutor\Resources\ExpertSlots;

use App\Filament\Tutor\Resources\ExpertSlots\Pages\CreateExpertSlot;
use App\Filament\Tutor\Resources\ExpertSlots\Pages\ListExpertSlots;
use App\Filament\Tutor\TutorScope;
use App\Models\ExpertSlot;
use App\Models\User;
use App\Services\ExpertBookingService;
use App\Services\Features;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * F-110: a teacher's expert sessions. Offer free times (optionally every week), then confirm or decline the requests
 * learners send. Behind the expert_booking flag. Bookings are free (no prices until F-098).
 */
class ExpertSlotResource extends Resource
{
    protected static ?string $model = ExpertSlot::class;

    protected static ?string $slug = 'expert-sessions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('Expert session time');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Expert sessions');
    }

    public static function canAccess(): bool
    {
        return app(Features::class)->enabled('expert_booking') && parent::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['activeBooking.learner', 'expert']);

        return TutorScope::seesEverything() ? $query : $query->where('expert_id', TutorScope::user()->id);
    }

    /** Requests waiting for this teacher's answer. */
    public static function getNavigationBadge(): ?string
    {
        if (! app(Features::class)->enabled('expert_booking')) {
            return null;
        }
        $count = static::getEloquentQuery()->where('status', ExpertSlot::HELD)->where('starts_at', '>', now())->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    DateTimePicker::make('starts_at')->label(__('Starts'))->seconds(false)->required()->after('now'),
                    Select::make('duration_minutes')->label(__('Length'))
                        ->options([15 => __(':n minutes', ['n' => 15]), 30 => __(':n minutes', ['n' => 30]), 45 => __(':n minutes', ['n' => 45]), 60 => __(':n minutes', ['n' => 60])])
                        ->default(30)->required(),
                    Select::make('app')->label(__('App'))->options(['pro' => __('Lisan Pro'), 'quran' => __('Lisan Quran')])->placeholder(__('Both apps')),
                    TextInput::make('weeks')->label(__('Repeat every week for'))->numeric()->minValue(1)->maxValue(ExpertBookingService::MAX_WEEKS)->default(1)
                        ->suffix(__('weeks'))->helperText(__('1 offers this time once.')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('starts_at', '>', now()->subDays(7)))
            ->columns([
                TextColumn::make('starts_at')->label(__('Starts'))->dateTime()->sortable(),
                TextColumn::make('duration_minutes')->label(__('Length'))->suffix(' '.__('min')),
                TextColumn::make('app')->label(__('App'))->formatStateUsing(fn (?string $state): string => match ($state) {
                    'pro' => __('Lisan Pro'), 'quran' => __('Lisan Quran'), default => __('Both apps'),
                })->placeholder(__('Both apps')),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        ExpertSlot::OPEN => __('Free'), ExpertSlot::HELD => __('Request waiting'), ExpertSlot::BOOKED => __('Booked'), default => __('Withdrawn'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        ExpertSlot::HELD => 'warning', ExpertSlot::BOOKED => 'success', ExpertSlot::CANCELLED => 'gray', default => 'info',
                    }),
                TextColumn::make('activeBooking.learner.name')->label(__('Learner'))->placeholder('—'),
                TextColumn::make('activeBooking.topic')->label(__('Topic'))->wrap()->limit(80)->placeholder('—'),
                TextColumn::make('expert.name')->label(__('Expert'))->visible(fn (): bool => TutorScope::seesEverything()),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options([
                    ExpertSlot::OPEN => __('Free'), ExpertSlot::HELD => __('Request waiting'), ExpertSlot::BOOKED => __('Booked'), ExpertSlot::CANCELLED => __('Withdrawn'),
                ]),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label(__('Confirm'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (ExpertSlot $record): bool => $record->status === ExpertSlot::HELD && $record->starts_at->isFuture())
                    ->action(fn (ExpertSlot $record) => static::run(fn () => app(ExpertBookingService::class)->confirm(TutorScope::user(), $record->activeBooking), __('Booking confirmed. The learner can join from ten minutes before the start.'))),
                Action::make('decline')
                    ->label(__('Decline'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (ExpertSlot $record): bool => $record->status === ExpertSlot::HELD && $record->starts_at->isFuture())
                    ->schema([Textarea::make('reason')->label(__('Reason (the learner sees it)'))->required()->maxLength(500)])
                    ->action(fn (ExpertSlot $record, array $data) => static::run(fn () => app(ExpertBookingService::class)->decline(TutorScope::user(), $record->activeBooking, $data['reason']), __('Request declined. The time is free again.'))),
                Action::make('join')
                    ->label(__('Join'))
                    ->icon(Heroicon::OutlinedVideoCamera)
                    ->color('primary')
                    ->visible(fn (ExpertSlot $record): bool => $record->status === ExpertSlot::BOOKED && (bool) $record->activeBooking?->isJoinable())
                    ->action(function (ExpertSlot $record, Component $livewire): void {
                        /** @var User $user */
                        $user = auth()->user();
                        $url = app(ExpertBookingService::class)->joinUrl($user, $record->activeBooking);
                        $livewire->js('window.open('.json_encode($url).', "_blank", "noopener")');
                        Notification::make()->title(__('Opening the room…'))->body(__('If nothing opened, your browser blocked the pop-up.'))
                            ->actions([Action::make('open')->label(__('Open room'))->url($url, shouldOpenInNewTab: true)])->info()->send();
                    }),
                Action::make('withdraw')
                    ->label(__('Withdraw'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('gray')
                    ->visible(fn (ExpertSlot $record): bool => $record->status !== ExpertSlot::CANCELLED && $record->starts_at->isFuture())
                    ->schema([Textarea::make('reason')->label(__('Reason (a learner with a request or booking sees it)'))->required()->maxLength(500)])
                    ->action(fn (ExpertSlot $record, array $data) => static::run(fn () => app(ExpertBookingService::class)->withdraw(TutorScope::user(), $record, $data['reason']), __('Time withdrawn.'))),
            ]);
    }

    private static function run(callable $action, string $done): void
    {
        try {
            $action();
            Notification::make()->success()->title($done)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
        } catch (AuthorizationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpertSlots::route('/'),
            'create' => CreateExpertSlot::route('/create'),
        ];
    }
}
