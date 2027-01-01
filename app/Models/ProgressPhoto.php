<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A user's body photo for one month (YYYY-MM), taken on `date` (YYYY-MM-DD).
 * The file is on the private disk: only ProgressPhotoController may hand it out.
 */
class ProgressPhoto extends Model
{
    public const DISK = 'local';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'month',
        'date',
        'path',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (ProgressPhoto $photo) => Storage::disk(self::DISK)->delete($photo->path));
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
