<?php

namespace App\Models;

use App\Enums\CefrLevel;
use Illuminate\Database\Eloquent\Model;

/** One finished placement test (F-034). */
class PlacementResult extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['recommended_level' => CefrLevel::class, 'per_level' => 'array', 'taken_at' => 'datetime'];
    }
}
