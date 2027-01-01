<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** What a user weighed on one day, in kg. `date` is a plain YYYY-MM-DD string. */
class BodyWeight extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'date',
        'weight',
    ];

    protected $casts = [
        'weight' => 'float',
    ];

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
