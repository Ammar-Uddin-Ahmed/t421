<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ContentStatus: string implements HasLabel
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case ChangesRequested = 'changes_requested';
    case Approved = 'approved';
    case Published = 'published';
    case Withdrawn = 'withdrawn';

    public function getLabel(): string
    {
        return __(match ($this) {
            self::Draft => 'Draft',
            self::InReview => 'In review',
            self::ChangesRequested => 'Changes requested',
            self::Approved => 'Approved',
            self::Published => 'Published',
            self::Withdrawn => 'Withdrawn',
        });
    }
}
