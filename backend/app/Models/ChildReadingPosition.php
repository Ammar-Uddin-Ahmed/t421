<?php

namespace App\Models;

use Database\Factories\ChildReadingPositionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildReadingPosition extends Model
{
    /** @use HasFactory<ChildReadingPositionFactory> */
    use HasFactory;

    protected $guarded = ['id'];
}
