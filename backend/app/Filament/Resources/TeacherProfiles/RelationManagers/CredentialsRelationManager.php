<?php

namespace App\Filament\Resources\TeacherProfiles\RelationManagers;

use App\Filament\Resources\TeacherProfiles\TeacherProfileResource;
use App\Models\TutorCredential;
use App\Services\TeacherService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * A teacher's credentials (F-062). Each is checked separately; a check records where the checked document is kept
 * (no copy of the document is stored here). All steps go to the audit log.
 */
class CredentialsRelationManager extends RelationManager
{
    protected static string $relationship = 'credentials';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Credentials');
    }

    /** @return array<string, string> */
    public static function kindOptions(): array
    {
        return ['degree' => __('Degree'), 'ijazah' => __('Ijazah'), 'certificate' => __('Certificate'), 'licence' => __('Teaching licence'), 'other' => __('Other')];
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kind')->label(__('Kind'))->formatStateUsing(fn (string $state): string => static::kindOptions()[$state] ?? $state),
                TextColumn::make('title')->label(__('Title'))->description(fn (TutorCredential $record): ?string => trim(($record->issuer ?? '').' '.($record->year ?? '')) ?: null),
                TextColumn::make('status')->label(__('Check'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success', 'pending' => 'warning', default => 'danger'
                    }),
                TextColumn::make('expires_on')->label(__('Expires'))->date()->placeholder(__('Does not expire'))
                    ->color(fn (TutorCredential $record): ?string => $record->isExpired() ? 'danger' : null)
                    ->description(fn (TutorCredential $record): ?string => $record->isExpired() ? __('Expired') : null),
                TextColumn::make('evidence_location')->label(__('Document kept at'))->placeholder('—')->wrap(),
                TextColumn::make('checker.name')->label(__('Checked by'))->placeholder('—'),
            ])
            ->headerActions([
                Action::make('addCredential')
                    ->label(__('Add a credential'))
                    ->schema([
                        Select::make('kind')->label(__('Kind'))->options(static::kindOptions())->required(),
                        TextInput::make('title')->label(__('Title'))->required()->maxLength(200),
                        TextInput::make('issuer')->label(__('Issued by'))->maxLength(200),
                        TextInput::make('year')->label(__('Year'))->numeric()->minValue(1950)->maxValue((int) date('Y')),
                        DatePicker::make('expires_on')->label(__('Expires on (leave empty if it does not expire)')),
                    ])
                    ->action(fn (array $data) => TeacherProfileResource::run(fn () => app(TeacherService::class)->addCredential($this->getOwnerRecord(), $data, auth()->user()))),
            ])
            ->recordActions([
                Action::make('accept')
                    ->label(__('Mark checked'))
                    ->color('success')
                    ->visible(fn (TutorCredential $record): bool => $record->status !== 'verified')
                    ->schema([
                        TextInput::make('evidence')->label(__('Where the checked document is kept'))->required()->maxLength(500),
                        Textarea::make('note')->label(__('Note'))->maxLength(1000),
                    ])
                    ->action(fn (TutorCredential $record, array $data) => TeacherProfileResource::run(fn () => app(TeacherService::class)->checkCredential($record, auth()->user(), true, $data['evidence'], $data['note'] ?? null))),
                Action::make('decline')
                    ->label(__('Could not confirm'))
                    ->color('danger')
                    ->visible(fn (TutorCredential $record): bool => $record->status === 'pending')
                    ->schema([Textarea::make('note')->label(__('Reason'))->required()->maxLength(1000)])
                    ->action(fn (TutorCredential $record, array $data) => TeacherProfileResource::run(fn () => app(TeacherService::class)->checkCredential($record, auth()->user(), false, null, $data['note']))),
            ]);
    }
}
