<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Why a chat message was reported. */
enum ReportReason: string implements HasLabel
{
    case Inappropriate = 'inappropriate';
    case Bullying = 'bullying';
    case Contact = 'contact_request';
    case Spam = 'spam';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Inappropriate => __('Inappropriate content'),
            self::Bullying => __('Bullying or harassment'),
            self::Contact => __('Asks for contact details or to meet'),
            self::Spam => __('Spam or advertising'),
            self::Other => __('Something else'),
        };
    }
}
