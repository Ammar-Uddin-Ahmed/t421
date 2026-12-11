<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** F-114: a team in a team mission, chosen by the teacher. Learners see their own team's total, never member names. */
class MissionTeam extends Model
{
    protected $guarded = ['id'];

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mission_team_members');
    }
}
