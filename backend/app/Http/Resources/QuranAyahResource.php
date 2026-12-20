<?php

namespace App\Http\Resources;

use App\Models\QuranAyah;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QuranAyah */
class QuranAyahResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'surah' => $this->surah,
            'ayah' => $this->ayah,
            'text' => $this->text,
            'bismillah' => $this->bismillah,
        ];
    }
}
