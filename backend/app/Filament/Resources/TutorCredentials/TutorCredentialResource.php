<?php

namespace App\Filament\Resources\TutorCredentials;

use App\Enums\CredentialStatus;
use App\Filament\Resources\TutorCredentials\Pages\ListTutorCredentials;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\TutorCredential;
use App\Services\CredentialService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/** F-062: admins check each tutor credential against its document, then verify or reject it. */
class TutorCredentialResource extends Resource
{
    protected static ?string $model = TutorCredential::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::People;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('Tutor credential');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Tutor credentials');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('tutor'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('tutor.name')->label(__('Tutor'))->searchable(),
                TextColumn::make('kind')->label(__('Kind'))->formatStateUsing(fn (string $state): string => __('credential.'.$state)),
                TextColumn::make('title')->label(__('Title'))->description(fn (TutorCredential $r): string => $r->issuer),
                TextColumn::make('expires_on')->label(__('Expires'))->date()->placeholder('—'),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->color(fn (CredentialStatus $state): string => match ($state) {
                        CredentialStatus::Verified => 'success', CredentialStatus::Rejected => 'danger', default => 'warning'
                    }),
            ])
            ->filters([SelectFilter::make('status')->label(__('Status'))->options(CredentialStatus::class)])
            ->recordActions([
                Action::make('document')
                    ->label(__('Document'))
                    ->icon(Heroicon::OutlinedDocument)
                    ->visible(fn (TutorCredential $r): bool => filled($r->document_path))
                    ->action(fn (TutorCredential $r) => Storage::disk('local')->download($r->document_path)),
                Action::make('verify')
                    ->label(__('Verify'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (TutorCredential $r): bool => $r->status !== CredentialStatus::Verified)
                    ->schema([Textarea::make('notes')->label(__('Notes'))->rows(2)])
                    ->action(fn (TutorCredential $r, array $data) => app(CredentialService::class)->verify($r, Auth::user(), $data['notes'] ?? null)),
                Action::make('reject')
                    ->label(__('Reject'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (TutorCredential $r): bool => $r->status !== CredentialStatus::Rejected)
                    ->schema([Textarea::make('notes')->label(__('Reason'))->required()->rows(2)])
                    ->action(fn (TutorCredential $r, array $data) => app(CredentialService::class)->reject($r, Auth::user(), $data['notes'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTutorCredentials::route('/')];
    }
}
