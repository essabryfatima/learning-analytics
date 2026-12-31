<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Avatar aux initiales produit localement : aucun nom n'est envoyé à un service externe. */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $initials = collect(explode(' ', $record->name))->take(2)->map(fn (string $w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><defs><linearGradient id="a" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#0e8f92"/><stop offset="1" stop-color="#0b6f78"/></linearGradient></defs><rect width="40" height="40" fill="url(#a)"/>'
            .'<text x="20" y="21" fill="#fff" font-family="sans-serif" font-size="16" text-anchor="middle" dominant-baseline="middle">'
            .e($initials).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
