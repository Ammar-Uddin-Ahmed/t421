<?php

namespace App\Filament\Resources\FeatureFlagAudits\Pages;

use App\Filament\Resources\FeatureFlagAudits\FeatureFlagAuditResource;
use App\Services\Features;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use InvalidArgumentException;

class ListFeatureFlagAudits extends ListRecords
{
    protected static string $resource = FeatureFlagAuditResource::class;

    protected function getHeaderActions(): array
    {
        $features = app(Features::class);

        return [
            Action::make('current')
                ->label(__('Current flags'))
                ->color('gray')
                ->modalSubmitAction(false)
                ->schema(fn (): array => collect($features->registry())
                    ->map(fn (array $info, string $key): TextEntry => TextEntry::make($key)
                        ->label(__($info['label']).($info['safety_gate'] ? ' · '.__('safety gate') : ''))
                        ->state(sprintf('%s: %s · %s: %s', __('Lisan Pro'), $features->enabled($key, 'pro') ? __('On') : __('Off'), __('Lisan Quran'), $features->enabled($key, 'quran') ? __('On') : __('Off')))
                        ->helperText(__($info['description'])))
                    ->values()
                    ->all()),
            Action::make('change')
                ->label(__('Change a flag'))
                ->schema([
                    Select::make('key')
                        ->label(__('Flag'))
                        ->options(collect($features->registry())->mapWithKeys(fn (array $info, string $key): array => [$key => __($info['label'])])->all())
                        ->required(),
                    Select::make('app')
                        ->label(__('App'))
                        ->options(['pro' => __('Lisan Pro'), 'quran' => __('Lisan Quran')])
                        ->placeholder(__('All apps'))
                        ->helperText(__('A value for one app can only switch a feature off for that app.')),
                    Toggle::make('enabled')->label(__('On')),
                    Textarea::make('reason')->label(__('Reason'))->required()->minLength(10)->maxLength(1000),
                    TextInput::make('approval_reference')
                        ->label(__('Owner approval reference'))
                        ->helperText(__('Required to turn a flag on in a live environment.'))
                        ->maxLength(200),
                    TextInput::make('counsel_reference')
                        ->label(__('Counsel sign-off reference'))
                        ->helperText(__('Also required for a child-facing flag in a live environment.'))
                        ->maxLength(200),
                ])
                ->action(function (array $data) use ($features): void {
                    try {
                        $features->set($data['key'], $data['app'] ?: null, (bool) $data['enabled'], auth()->user(), (string) $data['reason'], $data['approval_reference'] ?? null, $data['counsel_reference'] ?? null);
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title(__('Flag changed and recorded.'))->send();
                }),
        ];
    }
}
