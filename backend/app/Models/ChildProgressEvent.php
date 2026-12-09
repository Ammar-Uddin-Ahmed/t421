<?php

namespace App\Models;

use Database\Factories\ChildProgressEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildProgressEvent extends Model
{
    /** @use HasFactory<ChildProgressEventFactory> */
    use HasFactory;

    public const TYPE_QURAN_READ = 'quran_read';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
