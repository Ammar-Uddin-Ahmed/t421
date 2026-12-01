<?php

namespace App\Filament\Support;

use App\Enums\LiveSessionStatus;
use App\Models\LiveSession;
use App\Models\User;
use App\Services\LiveSessionService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

/**
 * Start / End / Reopen / Join actions shared by the admin and tutor live-session screens.
 */
class LiveSessionActions
{
    public static function start(): Action
    {
        return Action::make('start')
            ->label(__('Start'))
            ->icon(Heroicon::OutlinedPlay)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (LiveSession $record): bool => $record->status === LiveSessionStatus::Scheduled)
            ->action(function (LiveSession $record): void {
                app(LiveSessionService::class)->start($record);

                Notification::make()->title(__('Session is now live'))->success()->send();
            });
    }

    public static function end(): Action
    {
        return Action::make('end')
            ->label(__('End'))
            ->icon(Heroicon::OutlinedStop)
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (LiveSession $record): bool => $record->status === LiveSessionStatus::Live)
            ->action(function (LiveSession $record): void {
                app(LiveSessionService::class)->end($record);

                Notification::make()->title(__('Session ended'))->success()->send();
            });
    }

    public static function reopen(): Action
    {
        return Action::make('reopen')
            ->label(__('Reopen'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('Reopen this class?'))
            ->modalDescription(__('The class goes back to Live and students can join again.'))
            ->visible(fn (LiveSession $record): bool => $record->status === LiveSessionStatus::Ended)
            ->action(function (LiveSession $record): void {
                app(LiveSessionService::class)->reopen($record);

                Notification::make()->title(__('Session is live again'))->success()->send();
            });
    }

    /**
     * Opens the personalised (host) join link in a new tab. The URL is resolved only on click via
     * LiveSessionService::joinUrlFor(), because that call also records attendance.
     */
    public static function join(): Action
    {
        return Action::make('join')
            ->label(__('Join'))
            ->icon(Heroicon::OutlinedVideoCamera)
            ->color('primary')
            ->visible(fn (LiveSession $record): bool => filled($record->join_url)
                && ! in_array($record->status, [LiveSessionStatus::Ended, LiveSessionStatus::Cancelled], true))
            ->action(function (LiveSession $record, Component $livewire): void {
                /** @var User $user */
                $user = auth()->user();
                $url = app(LiveSessionService::class)->joinUrlFor($record, $user);

                $livewire->js('window.open('.json_encode($url).', "_blank", "noopener")');

                Notification::make()
                    ->title(__('Opening the live room…'))
                    ->body(__('If nothing opened, your browser blocked the pop-up.'))
                    ->actions([
                        Action::make('open')
                            ->label(__('Open room'))
                            ->url($url, shouldOpenInNewTab: true),
                    ])
                    ->info()
                    ->send();
            });
    }
}
