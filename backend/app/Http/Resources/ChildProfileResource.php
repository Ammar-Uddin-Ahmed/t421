<?php

namespace App\Http\Resources;

use App\Models\ChildProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ChildProfile */
class ChildProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nickname' => $this->nickname,
            'age_band' => $this->age_band->value,
            'locale' => $this->locale,
            'show_on_leaderboard' => $this->show_on_leaderboard,
        ];
    }
}
