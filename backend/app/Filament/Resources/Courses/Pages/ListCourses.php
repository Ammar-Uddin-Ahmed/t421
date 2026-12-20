<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Support\LisanPanel;
use App\Models\Track;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListCourses extends ListRecords
{
    protected static string $resource = CourseResource::class;

    public function getHeading(): string|Htmlable
    {
        return LisanPanel::twoTone(__('Courses'), __('for both apps.'));
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $ofTrack = fn (string $code): Closure => fn (Builder $query): Builder => $query
            ->whereHas('track', fn (Builder $track): Builder => $track->where('code', $code));

        return [
            'all' => Tab::make(__('All')),
            Track::PRO => Tab::make(__('Lisan Pro'))->modifyQueryUsing($ofTrack(Track::PRO)),
            Track::QURAN => Tab::make(__('Lisan Quran'))->modifyQueryUsing($ofTrack(Track::QURAN)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
