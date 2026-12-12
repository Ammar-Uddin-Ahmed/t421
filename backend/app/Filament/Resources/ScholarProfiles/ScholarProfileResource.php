<?php

namespace App\Filament\Resources\ScholarProfiles;

use App\Enums\Madhhab;
use App\Enums\UserRole;
use App\Filament\Resources\ScholarProfiles\Pages\ListScholarProfiles;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\ScholarProfile;
use App\Models\User;
use App\Services\ScholarService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Scholar accounts (F-094). The owner appoints scholars; an administrator registers them and records the identity
 * and qualification check. Only verified scholars can enter the scholar portal.
 */
class ScholarProfileResource extends Resource
{
    protected static ?string $model = ScholarProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Board;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('Scholar');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Scholars');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** @return array<string, string> */
    public static function specialisationOptions(): array
    {
        return ['quran' => __('Quran and tafsir'), 'hadith' => __('Hadith'), 'fiqh' => __('Fiqh'), 'aqidah' => __('Beliefs and character'), 'seerah' => __('Seerah and history'), 'tajweed' => __('Tajweed and recitation'), 'comparative' => __('Comparative religion')];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            // Newest first, so newly appointed scholars waiting for their check are at the top.
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('display_name')->label(__('Name'))->searchable(),
                TextColumn::make('user.email')->label(__('Email'))->searchable(),
                TextColumn::make('madhhab')->label(__('School'))->badge()->placeholder('—'),
                TextColumn::make('specialisations')->label(__('Specialisations'))->badge()
                    ->formatStateUsing(fn (string $state): string => static::specialisationOptions()[$state] ?? $state),
                TextColumn::make('board_role')->label(__('Board'))->placeholder('—'),
                TextColumn::make('verification_status')->label(__('Check'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success', 'pending' => 'warning', default => 'danger'
                    }),
                IconColumn::make('publish_profile')->label(__('Published'))->boolean(),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label(__('Edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->modalHeading(fn (ScholarProfile $record): string => __('Edit :name', ['name' => $record->display_name]))
                    ->fillForm(fn (ScholarProfile $record): array => [
                        ...$record->only(['display_name', 'madhhab', 'specialisations', 'qualifications', 'institution', 'board_role', 'publish_profile']),
                    ])
                    ->schema([
                        ...static::profileFields(),
                        Textarea::make('reason')->label(__('Reason for the change'))
                            ->helperText(__('Recorded in the audit log. For a new specialisation, say how the qualification was confirmed.'))
                            ->required()->minLength(5)->maxLength(1000),
                    ])
                    ->action(function (ScholarProfile $record, array $data): void {
                        $reason = (string) $data['reason'];
                        unset($data['reason']);
                        static::run(fn () => app(ScholarService::class)->update($record, $data, auth()->user(), $reason));
                    }),
                Action::make('verify')
                    ->label(__('Verify'))
                    ->color('success')
                    ->visible(fn (ScholarProfile $record): bool => $record->verification_status !== ScholarProfile::VERIFIED)
                    ->schema([
                        TextInput::make('evidence')->label(__('Where the checked identity and qualification documents are kept'))->required()->maxLength(500),
                        Textarea::make('note')->label(__('Note'))->maxLength(1000),
                    ])
                    ->action(fn (ScholarProfile $record, array $data) => static::run(fn () => app(ScholarService::class)->verify($record, auth()->user(), $data['evidence'], $data['note'] ?? null))),
                Action::make('reject')
                    ->label(__('Reject'))
                    ->color('danger')
                    ->visible(fn (ScholarProfile $record): bool => $record->verification_status === ScholarProfile::PENDING)
                    ->schema([Textarea::make('note')->label(__('Reason'))->required()])
                    ->action(fn (ScholarProfile $record, array $data) => static::run(fn () => app(ScholarService::class)->reject($record, auth()->user(), $data['note']))),
                Action::make('suspend')
                    ->label(__('Suspend'))
                    ->color('danger')
                    ->visible(fn (ScholarProfile $record): bool => $record->verification_status === ScholarProfile::VERIFIED)
                    ->requiresConfirmation()
                    ->schema([Textarea::make('note')->label(__('Reason'))->required()])
                    ->action(fn (ScholarProfile $record, array $data) => static::run(fn () => app(ScholarService::class)->suspend($record, auth()->user(), $data['note']))),
            ]);
    }

    /** @return array<int, Component> the scholar's details, shared by Register and Edit */
    public static function profileFields(): array
    {
        return [
            TextInput::make('display_name')->label(__('Name as published'))->required()->maxLength(150),
            Select::make('madhhab')->label(__('School'))->options(Madhhab::class),
            CheckboxList::make('specialisations')->label(__('Specialisations'))->options(static::specialisationOptions())->required(),
            Textarea::make('qualifications')->label(__('Qualifications'))->required()->maxLength(3000),
            TextInput::make('institution')->label(__('Institution'))->maxLength(200),
            Select::make('board_role')->label(__('Board role'))->options(['member' => __('Board member'), 'chair' => __('Independent chair')]),
            Toggle::make('publish_profile')->label(__('Publish name and qualifications on the websites')),
        ];
    }

    /** @return array<int, string> scholar accounts without a scholar profile yet, by full name */
    public static function unregisteredScholarAccounts(): array
    {
        return User::query()->where('role', UserRole::Scholar)->whereDoesntHave('scholarProfile')
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Header action on the list page: register an appointed scholar (an existing account becomes a scholar account). */
    public static function registerAction(): Action
    {
        return Action::make('register')
            ->label(__('Register an appointed scholar'))
            ->schema([
                // Only scholar accounts (made at /register/scholar) that are not registered yet; learners, parents and staff never appear.
                Select::make('user_id')->label(__('Scholar account'))->required()
                    ->options(fn (): array => static::unregisteredScholarAccounts())
                    ->in(fn (): array => array_keys(static::unregisteredScholarAccounts()))
                    ->helperText(__('Scholars create their account at /register/scholar first.')),
                ...static::profileFields(),
            ])
            ->action(function (array $data): void {
                $user = User::query()->findOrFail($data['user_id']);
                unset($data['user_id']);
                static::run(fn () => app(ScholarService::class)->register($user, $data, auth()->user()));
            });
    }

    private static function run(callable $action): void
    {
        try {
            $action();
            Notification::make()->success()->title(__('Saved and recorded in the audit log.'))->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => ListScholarProfiles::route('/')];
    }
}
