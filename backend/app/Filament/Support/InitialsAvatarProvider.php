<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Initials on the panel's own colour, drawn here as an inline SVG. Filament's default asks ui-avatars.com for the picture,
 * which sends the initials of staff to an outside service.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $initials = str(Filament::getNameForDefaultAvatar($record))
            ->trim()
            ->explode(' ')
            ->map(fn (string $word): string => mb_substr((string) preg_replace('/^[^\p{L}\p{N}]+/u', '', $word), 0, 1))
            ->filter(fn (string $letter): bool => $letter !== '')
            ->take(2)
            ->join(' ');

        $palette = LisanPanel::PALETTES[Filament::getCurrentOrDefaultPanel()?->getId()] ?? LisanPanel::PALETTES['admin'];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="'.$palette[800].'"/>'
            .'<text x="32" y="33" fill="#fff" font-family="Inter,\'IBM Plex Sans Arabic\',sans-serif" font-size="24" font-weight="600" text-anchor="middle" dominant-baseline="central">'
            .e(mb_strtoupper($initials)).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
