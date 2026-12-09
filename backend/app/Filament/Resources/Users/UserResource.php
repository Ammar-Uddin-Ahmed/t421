<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::People;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('User');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Users');
    }

    public static function isTutorRole(Get $get): bool
    {
        $role = $get('role');

        return ($role instanceof UserRole ? $role : UserRole::tryFrom((string) $role)) === UserRole::Tutor;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Account'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label(__('Email'))
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('role')
                            ->label(__('Role'))
                            ->options(UserRole::class)
                            ->default(UserRole::Student)
                            ->required()
                            ->live(),
                        TextInput::make('password')
                            ->label(__('Password'))
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('Leave blank to keep the current password.') : null)
                            ->minLength(8),
                        TextInput::make('phone')
                            ->label(__('Phone'))
                            ->tel()
                            ->maxLength(30),
                        Select::make('locale')
                            ->label(__('Language'))
                            ->options(['en' => 'English', 'ar' => 'العربية'])
                            ->default('en')
                            ->required(),
                        TextInput::make('country')
                            ->label(__('Country (ISO code)'))
                            ->maxLength(2),
                        TextInput::make('timezone')
                            ->label(__('Timezone'))
                            ->default('Asia/Riyadh')
                            ->required(),
                        Toggle::make('is_active')
                            ->label(__('Active'))
                            ->default(true),
                    ]),
                Section::make(__('Tutor profile'))
                    ->relationship('tutorProfile', condition: fn (Get $get): bool => static::isTutorRole($get))
                    ->visible(fn (Get $get): bool => static::isTutorRole($get))
                    ->columns(2)
                    ->schema([
                        TextInput::make('headline_en')
                            ->label(__('Headline (English)'))
                            ->maxLength(255),
                        TextInput::make('headline_ar')
                            ->label(__('Headline (Arabic)'))
                            ->extraInputAttributes(['dir' => 'rtl'])
                            ->maxLength(255),
                        Textarea::make('bio_en')
                            ->label(__('Bio (English)'))
                            ->rows(4),
                        Textarea::make('bio_ar')
                            ->label(__('Bio (Arabic)'))
                            ->extraInputAttributes(['dir' => 'rtl'])
                            ->rows(4),
                        TagsInput::make('specialties')
                            ->label(__('Specialties')),
                        TagsInput::make('spoken_languages')
                            ->label(__('Spoken languages')),
                        TextInput::make('years_experience')
                            ->label(__('Years of experience'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                        Toggle::make('is_content_reviewer')
                            ->label(__('Content reviewer'))
                            ->helperText(__('May publish phrase content as a qualified reviewer.')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('role')
                    ->label(__('Role'))
                    ->badge()
                    ->color(fn (UserRole $state): string => match ($state) {
                        UserRole::Admin => 'danger',
                        UserRole::Tutor => 'info',
                        UserRole::Scholar => 'success',
                        UserRole::Parent => 'warning',
                        UserRole::Student => 'gray',
                    }),
                TextColumn::make('country')
                    ->label(__('Country'))
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->label(__('Active')),
                TextColumn::make('last_login_at')
                    ->label(__('Last login'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('Joined'))
                    ->date()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('role')
                    ->label(__('Role'))
                    ->options(UserRole::class),
                TernaryFilter::make('is_active')
                    ->label(__('Active')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggleActive')
                    ->label(fn (User $record): string => $record->is_active ? __('Deactivate') : __('Activate'))
                    ->icon(fn (User $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->hidden(fn (User $record): bool => $record->is(auth()->user()))
                    ->action(fn (User $record) => $record->update(['is_active' => ! $record->is_active])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
