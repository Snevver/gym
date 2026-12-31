<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('app', ['page' => 'Login', 'title' => 'Login']);
    }

    public function login(LoginRequest $request)
    {
        User::syncOwnerEmail($request->validated('email'));

        // Stay logged in: the installed app would otherwise ask again after every session.
        if (Auth::attempt($request->validated(), remember: true)) {
            $request->session()->regenerate();

            return response()->json(['success' => true, 'redirect' => '/']);
        }

        return response()->json([
            'errors' => ['password' => 'The email address or password is wrong.'],
        ], 422);
    }

    public function logout(Request $request)
    {
        // Only this device: Safari and the installed app are logged in separately.
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect('/');
    }
}
