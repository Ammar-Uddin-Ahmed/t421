<?php

namespace App\Filament\Tutor\Resources\Payouts;

use App\Filament\Resources\TutorPayouts\TutorPayoutResource;
use App\Filament\Tutor\Resources\Payouts\Pages\ListPayouts;
use App\Filament\Tutor\TutorScope;
use App\Models\TutorPayout;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** A tutor's own payouts (test mode, read-only). */
class PayoutResource extends Resource
{
    protected static ?string $model = TutorPayout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 7;

    public static function getModelLabel(): string
    {
        return __('Payout');
    }

    public static function getPluralModelLabel(): string
    {
        return __('My payouts (test mode)');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('tutor_id', TutorScope::user()->id);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->description(__('Test mode: these amounts are calculated for checking only. Nothing has been paid.'))
            ->columns(TutorPayoutResource::columns(false));
    }

    public static function getPages(): array
    {
        return ['index' => ListPayouts::route('/')];
    }
}
