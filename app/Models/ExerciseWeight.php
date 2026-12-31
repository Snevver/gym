<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The weight of an exercise at the end of one day. `date` is a plain YYYY-MM-DD string. */
class ExerciseWeight extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'date',
        'weight',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
    ];
}
