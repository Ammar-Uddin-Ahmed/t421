<?php

namespace App\Filament\Resources\FeatureFlagAudits;

use App\Filament\Resources\FeatureFlagAudits\Pages\ListFeatureFlagAudits;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\FeatureFlagAudit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Server feature flags (F-103): the append-only change log, with the "Change a flag" action on the list page. */
class FeatureFlagAuditResource extends Resource
{
    protected static ?string $model = FeatureFlagAudit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Safety;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('Flag change');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Feature flags');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('When'))->dateTime()->sortable(),
                TextColumn::make('key')->label(__('Flag'))->badge()->searchable(),
                TextColumn::make('app')->label(__('App'))->placeholder(__('All apps')),
                IconColumn::make('old_value')->label(__('Before'))->boolean(),
                IconColumn::make('new_value')->label(__('After'))->boolean(),
                TextColumn::make('actor')->label(__('By')),
                TextColumn::make('reason')->label(__('Reason'))->limit(60)->wrap(),
                TextColumn::make('approval_reference')->label(__('Approval'))->placeholder('—'),
                TextColumn::make('counsel_reference')->label(__('Counsel'))->placeholder('—'),
                TextColumn::make('environment')->label(__('Environment'))->badge()->color('gray'),
            ])
            ->filters([
                SelectFilter::make('key')
                    ->label(__('Flag'))
                    ->options(fn (): array => collect((array) config('lisan.flag_info'))->mapWithKeys(fn (array $info, string $key): array => [$key => __($info['label'])])->all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeatureFlagAudits::route('/'),
        ];
    }
}
