<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordResetRequestRequest;
use App\Http\Requests\PasswordResetUpdateRequest;
use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController
{
    public function request(PasswordResetRequestRequest $request)
    {
        $email = $request->validated()['email'];

        User::syncOwnerEmail($email);

        Password::broker($this->brokerFor($email))->sendResetLink(
            ['email' => $email],
            function (User $user, string $token) {
                Mail::to($user->email)->send(new PasswordResetMail($user->passwordUrl($token)));
            }
        );

        // The same answer whether or not the account exists.
        return response()->json(['success' => true]);
    }

    public function show(Request $request, string $token)
    {
        return view('app', [
            'page' => 'ResetPassword',
            'title' => 'Choose a password',
            'props' => ['token' => $token, 'email' => $request->string('email')->toString()],
        ]);
    }

    public function update(PasswordResetUpdateRequest $request)
    {
        $data = $request->validated();

        $status = Password::broker($this->brokerFor($data['email']))->reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            // Also replaces whoever was logged in on this device.
            Auth::login($user, remember: true);
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => 'The reset link is invalid or has expired.',
            ]);
        }

        $request->session()->regenerate();

        return response()->json(['success' => true, 'redirect' => '/']);
    }

    protected function brokerFor(string $email): string
    {
        return User::where('email', $email)->first()?->passwordBroker() ?? 'users';
    }
}
