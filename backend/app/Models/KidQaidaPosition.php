<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A child learner's place in the guided Qaida (F-013 in kids mode). step is the index into Qaida::lessons(); a step equal
 * to the number of steps means the child has been through every step.
 *
 * @property int $user_id
 * @property int $step
 * @property int $item
 * @property int $items_seen
 * @property int $stars
 * @property string|null $last_sync_id
 */
class KidQaidaPosition extends Model
{
    protected $fillable = ['user_id', 'step', 'item', 'items_seen', 'stars'];

    protected function casts(): array
    {
        return ['step' => 'integer', 'item' => 'integer', 'items_seen' => 'integer', 'stars' => 'integer'];
    }
}
