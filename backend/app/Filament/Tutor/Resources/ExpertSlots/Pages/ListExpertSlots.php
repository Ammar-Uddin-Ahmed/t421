<?php

namespace App\Filament\Tutor\Resources\ExpertSlots\Pages;

use App\Filament\Tutor\Resources\ExpertSlots\ExpertSlotResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExpertSlots extends ListRecords
{
    protected static string $resource = ExpertSlotResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('Offer a time'))];
    }
}
