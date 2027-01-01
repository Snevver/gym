<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProgressPhotoRequest;
use App\Models\ProgressPhoto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProgressPhotoController
{
    public function index()
    {
        return response()->json($this->photos());
    }

    /** The image itself, only for its owner and never kept in a cache. */
    public function show(int $photo)
    {
        $path = ProgressPhoto::forUser(Auth::id())->findOrFail($photo)->path;
        abort_unless(Storage::disk(ProgressPhoto::DISK)->exists($path), 404);

        return Storage::disk(ProgressPhoto::DISK)->response($path, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Saves the photo of a month; a second one in the same month replaces the first. */
    public function store(ProgressPhotoRequest $request)
    {
        $date = $request->validated('date');
        $month = substr($date, 0, 7);
        $path = $request->file('photo')->store('progress-photos/'.Auth::id(), ProgressPhoto::DISK);
        abort_if($path === false, 500, 'The photo could not be stored.');

        // A new row, so the new photo also gets a new address. The old file goes last.
        $old = ProgressPhoto::forUser(Auth::id())->where('month', $month)->first();
        try {
            DB::transaction(function () use ($old, $date, $month, $path) {
                $old?->deleteQuietly();
                ProgressPhoto::create(['user_id' => Auth::id(), 'month' => $month, 'date' => $date, 'path' => $path]);
            });
        } catch (\Throwable $e) {
            Storage::disk(ProgressPhoto::DISK)->delete($path);
            throw $e;
        }
        if ($old) {
            Storage::disk(ProgressPhoto::DISK)->delete($old->path);
        }

        return response()->json($this->photos());
    }

    public function destroy(int $photo)
    {
        ProgressPhoto::forUser(Auth::id())->findOrFail($photo)->delete();

        return response()->json($this->photos());
    }

    private function photos()
    {
        return ProgressPhoto::forUser(Auth::id())->orderBy('month')->get(['id', 'date']);
    }
}
