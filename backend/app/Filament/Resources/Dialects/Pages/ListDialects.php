<?php

namespace App\Filament\Resources\Dialects\Pages;

use App\Filament\Resources\Dialects\DialectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDialects extends ListRecords
{
    protected static string $resource = DialectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
