<?php

namespace App\Filament\Resources\TutorPayouts;

use App\Enums\PayoutStatus;
use App\Filament\Resources\TutorPayouts\Pages\ListTutorPayouts;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\TutorPayout;
use App\Services\PayoutService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** Tutor payouts ledger, TEST MODE: amounts are calculated and tracked; no money is sent. */
class TutorPayoutResource extends Resource
{
    protected static ?string $model = TutorPayout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Finance;

    protected static ?int $navigationSort = 9;

    public static function getModelLabel(): string
    {
        return __('Tutor payout (test mode)');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Tutor payouts (test mode)');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('tutor'))
            ->defaultSort('period', 'desc')
            ->description(__('Test mode: nothing is paid out. The share is a placeholder until the owner sets it.'))
            ->columns(static::columns(true))
            ->filters([SelectFilter::make('status')->label(__('Status'))->options(PayoutStatus::class)])
            ->recordActions([
                Action::make('approve')
                    ->label(__('Approve'))
                    ->requiresConfirmation()
                    ->visible(fn (TutorPayout $r): bool => $r->status === PayoutStatus::Pending)
                    ->action(fn (TutorPayout $r) => app(PayoutService::class)->approve($r, Auth::user())),
                Action::make('paid')
                    ->label(__('Mark paid (test)'))
                    ->requiresConfirmation()
                    ->visible(fn (TutorPayout $r): bool => $r->status === PayoutStatus::Approved)
                    ->action(fn (TutorPayout $r) => app(PayoutService::class)->markPaid($r, Auth::user())),
            ]);
    }

    /** @return list<TextColumn> */
    public static function columns(bool $withTutor): array
    {
        return array_values(array_filter([
            $withTutor ? TextColumn::make('tutor.name')->label(__('Tutor'))->searchable() : null,
            TextColumn::make('period')->label(__('Month'))->sortable(),
            TextColumn::make('orders_count')->label(__('Orders')),
            TextColumn::make('gross')->label(__('Revenue excl. VAT'))->money(fn (TutorPayout $r): string => $r->currency),
            TextColumn::make('share_percent')->label(__('Share'))->suffix('%'),
            TextColumn::make('amount')->label(__('Payout'))->money(fn (TutorPayout $r): string => $r->currency)->weight('bold'),
            TextColumn::make('status')->label(__('Status'))->badge(),
            TextColumn::make('reference')->label(__('Reference'))->placeholder('—'),
        ]));
    }

    public static function getPages(): array
    {
        return ['index' => ListTutorPayouts::route('/')];
    }
}
