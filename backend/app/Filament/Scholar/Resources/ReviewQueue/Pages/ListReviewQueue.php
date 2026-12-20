<?php

namespace App\Filament\Scholar\Resources\ReviewQueue\Pages;

use App\Filament\Scholar\Resources\ReviewQueue\ReviewQueueResource;
use Filament\Resources\Pages\ListRecords;

class ListReviewQueue extends ListRecords
{
    protected static string $resource = ReviewQueueResource::class;
}
