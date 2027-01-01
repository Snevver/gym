<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BodyWeightController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\GymLogController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProgressPhotoController;
use App\Http\Controllers\TrainingSchemeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::get('/inchecken', [AuthController::class, 'showLogin'])->name('login');
Route::post('/inchecken/reset-password/request', [PasswordResetController::class, 'request'])->middleware('throttle:password-request')->name('password.reset.request');
Route::get('/inchecken/reset-password/{token}', [PasswordResetController::class, 'show'])->name('password.reset.form');
Route::post('/inchecken/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:password-update')->name('password.reset.update');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Gym log (everything requires login)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::view('/', 'app', ['page' => 'GymLog', 'title' => 'Gym log'])->name('gym.log');
    Route::view('/exercises', 'app', ['page' => 'GymLog', 'title' => 'Gym log - Exercises'])->name('gym.log.exercises');
    Route::view('/exercises/{id}', 'app', ['page' => 'GymLog', 'title' => 'Gym log - Exercise'])->name('gym.log.exercise');
    Route::view('/calendar', 'app', ['page' => 'GymLog', 'title' => 'Gym log - Calendar'])->name('gym.log.calendar');
    Route::view('/account', 'app', ['page' => 'GymLog', 'title' => 'Gym log - Account'])->name('gym.log.account');
    Route::view('/account/weight', 'app', ['page' => 'GymLog', 'title' => 'Gym log - Weight tracker'])->name('gym.log.weight');
    Route::view('/scheme/{id}', 'app', ['page' => 'GymLog', 'title' => 'Gym log - Scheme'])->name('gym.log.scheme');

    Route::prefix('api')->group(function () {
        // Accounts (owner only)
        Route::post('/invites', [InviteController::class, 'store'])->middleware(['can:invite', 'throttle:invite'])->name('api.invites.store');

        // Gym log
        Route::get('/gym-logs', [GymLogController::class, 'index'])->name('api.gym-logs.index');
        Route::get('/gym-logs/stats', [GymLogController::class, 'stats'])->name('api.gym-logs.stats');
        Route::post('/gym-logs/toggle', [GymLogController::class, 'toggle'])->name('api.gym-logs.toggle');

        // Body weight
        Route::get('/body-weights', [BodyWeightController::class, 'index'])->name('api.body-weights.index');
        Route::post('/body-weights', [BodyWeightController::class, 'store'])->name('api.body-weights.store');
        Route::post('/body-weights/goal', [BodyWeightController::class, 'updateGoal'])->name('api.body-weights.goal.update');

        // Progress photos (one per month, private files)
        Route::get('/progress-photos', [ProgressPhotoController::class, 'index'])->name('api.progress-photos.index');
        Route::post('/progress-photos', [ProgressPhotoController::class, 'store'])->name('api.progress-photos.store');
        Route::get('/progress-photos/{photo}', [ProgressPhotoController::class, 'show'])->whereNumber('photo')->name('api.progress-photos.show');
        Route::delete('/progress-photos/{photo}', [ProgressPhotoController::class, 'destroy'])->whereNumber('photo')->name('api.progress-photos.destroy');

        // Training schemes
        Route::get('/training-schemes', [TrainingSchemeController::class, 'index'])->name('api.training-schemes.index');
        Route::post('/training-schemes', [TrainingSchemeController::class, 'store'])->name('api.training-schemes.store');
        Route::post('/training-schemes/reorder', [TrainingSchemeController::class, 'reorder'])->name('api.training-schemes.reorder');
        Route::post('/training-schemes/{scheme}', [TrainingSchemeController::class, 'update'])->name('api.training-schemes.update');
        Route::delete('/training-schemes/{scheme}', [TrainingSchemeController::class, 'destroy'])->name('api.training-schemes.destroy');
        Route::post('/training-schemes/{scheme}/exercises', [TrainingSchemeController::class, 'addExercise'])->name('api.training-schemes.exercises.add');
        Route::delete('/training-schemes/{scheme}/exercises/{exercise}', [TrainingSchemeController::class, 'removeExercise'])->name('api.training-schemes.exercises.remove');

        // Exercises
        Route::get('/exercises', [ExerciseController::class, 'index'])->name('api.exercises.index');
        Route::post('/exercises', [ExerciseController::class, 'store'])->name('api.exercises.store');
        Route::get('/exercises/{exercise}', [ExerciseController::class, 'show'])->name('api.exercises.show');
        Route::post('/exercises/{exercise}', [ExerciseController::class, 'update'])->name('api.exercises.update');
        Route::post('/exercises/{exercise}/weight', [ExerciseController::class, 'updateWeight'])->name('api.exercises.weight.update');
        Route::delete('/exercises/{exercise}', [ExerciseController::class, 'destroy'])->name('api.exercises.destroy');
    });
});
