<?php

namespace App\Http\Controllers;

use App\Http\Requests\BodyWeightRequest;
use App\Http\Requests\GoalWeightRequest;
use App\Models\BodyWeight;
use Illuminate\Support\Facades\Auth;

class BodyWeightController
{
    public function index()
    {
        return $this->overview();
    }

    /** Saves the weight of one day; a second weight on the same day replaces the first. */
    public function store(BodyWeightRequest $request)
    {
        BodyWeight::upsert(
            [...$request->validated(), 'user_id' => Auth::id()],
            ['user_id', 'date'],
            ['weight'],
        );

        return $this->overview();
    }

    public function updateGoal(GoalWeightRequest $request)
    {
        $user = Auth::user();
        $user->goal_weight = $request->validated()['goal'];

        // Saving the same goal again keeps its starting point.
        if ($user->isDirty('goal_weight')) {
            $user->goal_weight_from = $user->goal_weight === null
                ? null
                : BodyWeight::forUser($user->id)->orderByDesc('date')->value('weight');
            $user->save();
        }

        return $this->overview();
    }

    private function overview()
    {
        $user = Auth::user();
        $weights = BodyWeight::forUser($user->id)->orderBy('date')->get(['date', 'weight']);

        return response()->json([
            'weights' => $weights,
            'goal' => $user->goal_weight,
            // A goal set before the first weigh-in starts at that weigh-in
            'goal_from' => $user->goal_weight === null ? null : $user->goal_weight_from ?? $weights->first()?->weight,
        ]);
    }
}
