<?php

namespace App\Filament\Resources\Cohorts\RelationManagers;

use App\Filament\Resources\Cohorts\CohortResource;
use App\Filament\Resources\LiveSessions\LiveSessionResource;
use App\Services\LiveSessionService;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class LiveSessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'liveSessions';

    protected static ?string $relatedResource = LiveSessionResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                CohortResource::generateSessionsAction()
                    ->action(function (): void {
                        $created = app(LiveSessionService::class)->generateWeeklySessions($this->getOwnerRecord());

                        Notification::make()
                            ->title(__(':count sessions created', ['count' => $created]))
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
