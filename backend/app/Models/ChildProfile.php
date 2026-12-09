<?php

namespace App\Models;

use App\Enums\AgeBand;
use Database\Factories\ChildProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildProfile extends Model
{
    /** @use HasFactory<ChildProfileFactory> */
    use HasFactory;

    protected $guarded = ['id', 'guardian_id'];

    /** Mirrors the column defaults so a freshly created profile is complete. Children are never listed by default. */
    protected $attributes = [
        'locale' => 'en',
        'show_on_leaderboard' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'age_band' => AgeBand::class,
            'show_on_leaderboard' => 'boolean',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }
}
