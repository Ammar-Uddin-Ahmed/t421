<?php

namespace App\Filament\Tutor\Resources\Credentials;

use App\Enums\CredentialStatus;
use App\Filament\Tutor\Resources\Credentials\Pages\CreateCredential;
use App\Filament\Tutor\Resources\Credentials\Pages\ListCredentials;
use App\Filament\Tutor\TutorScope;
use App\Models\TutorCredential;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** F-062: a tutor sends credentials for checking and sees each one's status. Staff decide; tutors cannot edit a decision. */
class CredentialResource extends Resource
{
    protected static ?string $model = TutorCredential::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('credential.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('My credentials');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('tutor_id', TutorScope::user()->id);
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /** @return array<string, string> */
    public static function kindOptions(): array
    {
        return collect(TutorCredential::KINDS)->mapWithKeys(fn (string $k): array => [$k => __('credential.'.$k)])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('kind')->label(__('Kind'))->options(static::kindOptions())->required(),
                    TextInput::make('title')->label(__('Title'))->required()->maxLength(255),
                    TextInput::make('issuer')->label(__('Issued by'))->required()->maxLength(255),
                    DatePicker::make('issued_on')->label(__('Issued on')),
                    DatePicker::make('expires_on')->label(__('Expires on'))->after('issued_on'),
                    FileUpload::make('document_path')
                        ->label(__('Document (PDF or image)'))
                        ->disk('local')
                        ->directory('tutor-credentials')
                        ->visibility('private')
                        ->maxSize(5120)
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->required()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('kind')->label(__('Kind'))->formatStateUsing(fn (string $state): string => __('credential.'.$state)),
                TextColumn::make('title')->label(__('Title'))->description(fn (TutorCredential $r): string => $r->issuer),
                TextColumn::make('expires_on')->label(__('Expires'))->date()->placeholder('—'),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->color(fn (CredentialStatus $state): string => match ($state) {
                        CredentialStatus::Verified => 'success', CredentialStatus::Rejected => 'danger', default => 'warning'
                    }),
                TextColumn::make('review_notes')->label(__('Notes'))->placeholder('—')->limit(60),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCredentials::route('/'), 'create' => CreateCredential::route('/create')];
    }
}
