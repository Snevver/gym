<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Exercise extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'current_weight',
        'per_hand',
    ];

    protected $casts = [
        'current_weight' => 'decimal:2',
        'per_hand' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Every weight change ends up in the history, whichever screen it came from.
        static::saved(function (Exercise $exercise) {
            $isNew = $exercise->wasRecentlyCreated && $exercise->current_weight > 0;

            if ($isNew || $exercise->wasChanged('current_weight')) {
                $exercise->weights()->upsert(
                    ['date' => today()->toDateString(), 'weight' => $exercise->current_weight],
                    ['exercise_id', 'date'],
                    ['weight'],
                );
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trainingSchemes(): BelongsToMany
    {
        return $this->belongsToMany(TrainingScheme::class)
            ->withTimestamps()
            ->withPivot('order')
            ->orderByPivot('order');
    }

    public function weights(): HasMany
    {
        return $this->hasMany(ExerciseWeight::class);
    }

    /**
     * The weight at the end of every month, from the first saved weight up to this month.
     * A month without a change keeps the weight of the month before.
     */
    public function monthlyWeights(): array
    {
        $lastOfMonth = $this->weights()->orderBy('date')->get()
            ->mapWithKeys(fn (ExerciseWeight $entry) => [substr($entry->date, 0, 7) => (float) $entry->weight]);

        if ($lastOfMonth->isEmpty()) {
            return [];
        }

        $months = [];
        $weight = 0.0;
        $thisMonth = today()->format('Y-m');
        for ($month = Carbon::parse($lastOfMonth->keys()->first().'-01'); $month->format('Y-m') <= $thisMonth; $month->addMonth()) {
            $weight = $lastOfMonth[$month->format('Y-m')] ?? $weight;
            $months[] = ['month' => $month->format('Y-m'), 'weight' => $weight];
        }

        return $months;
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
