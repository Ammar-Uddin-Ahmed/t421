<?php

namespace App\Filament\Resources\ContentItems\Pages;

use App\Filament\Resources\ContentImports\ContentImportResource;
use App\Filament\Resources\ContentItems\ContentItemResource;
use Filament\Resources\Pages\ListRecords;
use Livewire\Attributes\On;

class ListContentItems extends ListRecords
{
    protected static string $resource = ContentItemResource::class;

    protected function getHeaderActions(): array
    {
        return [ContentImportResource::importAction(), ContentItemResource::draftWithAiAction(), ContentItemResource::createAction()];
    }

    /** Sent by App\Livewire\BackgroundWork: new drafts and picture progress appear without reloading the page. */
    #[On('background-work-changed')]
    public function refreshContentItems(): void {}
}
