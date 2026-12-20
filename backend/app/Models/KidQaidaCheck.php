<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Recognition answers for one Qaida item by one child (F-013): counts of right and wrong picks.
 *
 * @property int $user_id
 * @property string $item_key
 * @property int $correct
 * @property int $wrong
 */
class KidQaidaCheck extends Model
{
    protected $fillable = ['user_id', 'item_key', 'correct', 'wrong'];

    protected function casts(): array
    {
        return ['correct' => 'integer', 'wrong' => 'integer'];
    }
}
