<?php

namespace App\Http\Controllers;

use App\Http\Requests\BodyWeightRequest;
use App\Models\BodyWeight;
use Illuminate\Support\Facades\Auth;

class BodyWeightController
{
    public function index()
    {
        return response()->json($this->weights());
    }

    /** Saves the weight of one day; a second weight on the same day replaces the first. */
    public function store(BodyWeightRequest $request)
    {
        BodyWeight::upsert(
            [...$request->validated(), 'user_id' => Auth::id()],
            ['user_id', 'date'],
            ['weight'],
        );

        return response()->json($this->weights());
    }

    private function weights()
    {
        return BodyWeight::forUser(Auth::id())->orderBy('date')->get(['date', 'weight']);
    }
}
