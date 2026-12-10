<?php

namespace App\Filament\Resources\TeacherProfiles;

use App\Enums\Madhhab;
use App\Filament\Resources\TeacherProfiles\Pages\EditTeacherProfile;
use App\Filament\Resources\TeacherProfiles\Pages\ListTeacherProfiles;
use App\Filament\Resources\TeacherProfiles\RelationManagers\CredentialsRelationManager;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\TutorProfile;
use App\Services\TeacherService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Teachers (F-062): an administrator records and checks each teacher's credentials and verifies the teacher. Only
 * verified teachers can be given a group or review content. Teacher accounts themselves are made in People › Users.
 */
class TeacherProfileResource extends Resource
{
    protected static ?string $model = TutorProfile::class;

    protected static ?string $slug = 'teachers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::People;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Teacher');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Teachers');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TagsInput::make('specialties')->label(__('Subjects')),
            TagsInput::make('spoken_languages')->label(__('Teaching languages')),
            Select::make('madhhab')->label(__('School (for fiqh teaching)'))->options(Madhhab::class),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user')->withCount(['credentials', 'credentials as checked_credentials_count' => fn ($q) => $q->where('status', 'verified')]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label(__('Name'))->searchable(),
                TextColumn::make('user.email')->label(__('Email'))->searchable(),
                TextColumn::make('specialties')->label(__('Subjects'))->badge(),
                TextColumn::make('checked_credentials_count')->label(__('Checked credentials'))
                    ->formatStateUsing(fn (int $state, TutorProfile $record): string => "{$state} / {$record->credentials_count}"),
                IconColumn::make('is_content_reviewer')->label(__('Reviewer'))->boolean(),
                TextColumn::make('verification_status')->label(__('Check'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success', 'pending' => 'warning', default => 'danger'
                    }),
            ])
            ->filters([
                SelectFilter::make('verification_status')->label(__('Check'))
                    ->options(['pending' => __('Pending'), 'verified' => __('Verified'), 'lapsed' => __('Lapsed'), 'rejected' => __('Rejected'), 'suspended' => __('Suspended')]),
            ])
            ->recordActions([
                EditAction::make()->label(__('Credentials')),
                ...static::statusActions(),
            ]);
    }

    /** @return list<Action> */
    public static function statusActions(): array
    {
        return [
            Action::make('verify')
                ->label(__('Verify'))
                ->color('success')
                ->visible(fn (TutorProfile $record): bool => $record->verification_status !== TutorProfile::VERIFIED)
                ->schema([Textarea::make('note')->label(__('Note'))->maxLength(1000)])
                ->action(fn (TutorProfile $record, array $data) => static::run(fn () => app(TeacherService::class)->verify($record, auth()->user(), $data['note'] ?? null))),
            Action::make('reject')
                ->label(__('Reject'))
                ->color('danger')
                ->visible(fn (TutorProfile $record): bool => $record->verification_status === TutorProfile::PENDING)
                ->schema([Textarea::make('note')->label(__('Reason'))->required()->maxLength(1000)])
                ->action(fn (TutorProfile $record, array $data) => static::run(fn () => app(TeacherService::class)->reject($record, auth()->user(), $data['note']))),
            Action::make('suspend')
                ->label(__('Suspend'))
                ->color('danger')
                ->visible(fn (TutorProfile $record): bool => in_array($record->verification_status, [TutorProfile::VERIFIED, TutorProfile::LAPSED], true))
                ->requiresConfirmation()
                ->schema([Textarea::make('note')->label(__('Reason'))->required()->maxLength(1000)])
                ->action(fn (TutorProfile $record, array $data) => static::run(fn () => app(TeacherService::class)->suspend($record, auth()->user(), $data['note']))),
        ];
    }

    public static function run(callable $action): void
    {
        try {
            $action();
            Notification::make()->success()->title(__('Saved and recorded in the audit log.'))->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
        }
    }

    public static function getRelations(): array
    {
        return [CredentialsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeacherProfiles::route('/'),
            'edit' => EditTeacherProfile::route('/{record}/edit'),
        ];
    }
}
