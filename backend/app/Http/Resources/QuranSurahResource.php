<?php

namespace App\Http\Resources;

use App\Models\QuranSurah;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QuranSurah */
class QuranSurahResource extends JsonResource
{
    /** @return array<string, mixed> Metadata fields the Tanzil file did not carry are left out. */
    public function toArray(Request $request): array
    {
        return [
            'surah' => $this->surah,
            'ayah_count' => $this->ayah_count,
            'name_ar' => $this->when($this->name_ar !== null, $this->name_ar),
            'name_transliteration' => $this->when($this->name_transliteration !== null, $this->name_transliteration),
            'name_en' => $this->when($this->name_en !== null, $this->name_en),
            'revelation_type' => $this->when($this->revelation_type !== null, $this->revelation_type),
            'revelation_order' => $this->when($this->revelation_order !== null, $this->revelation_order),
            'rukus' => $this->when($this->rukus !== null, $this->rukus),
        ];
    }
}
