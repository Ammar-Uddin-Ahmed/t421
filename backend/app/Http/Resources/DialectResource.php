<?php

namespace App\Http\Resources;

use App\Models\Dialect;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Dialect */
class DialectResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->tr('name'),
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'region' => $this->tr('region'),
            // F-032: Modern Standard Arabic is offered beside the spoken dialects, as an optional layer.
            'is_standard' => $this->isStandard(),
        ];
    }
}
