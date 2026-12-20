<?php

namespace App\Filament\Support;

use Filament\Support\Contracts\HasLabel;

enum AdminNavigationGroup implements HasLabel
{
    case Catalog;
    case Delivery;
    case Finance;
    case People;
    case Safety;
    case Board;

    public function getLabel(): string
    {
        return __($this->name);
    }
}
