<?php

namespace App\Filament\Resources\TutorPayouts\Pages;

use App\Filament\Resources\TutorPayouts\TutorPayoutResource;
use App\Services\PayoutService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListTutorPayouts extends ListRecords
{
    protected static string $resource = TutorPayoutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label(__('Calculate a month'))
                ->schema([TextInput::make('period')->label(__('Month (YYYY-MM)'))->default(now()->subMonth()->format('Y-m'))->required()->regex('/^\d{4}-(0[1-9]|1[0-2])$/')])
                ->action(function (array $data): void {
                    $rows = app(PayoutService::class)->generate($data['period']);
                    Notification::make()->success()->title(__(':count payouts calculated (test mode).', ['count' => count($rows)]))->send();
                }),
        ];
    }
}
