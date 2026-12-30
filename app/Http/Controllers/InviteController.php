<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteRequest;
use App\Mail\InviteMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InviteController
{
    /** Creates an account and mails a link to choose a password. Inviting a pending account again sends a new link. */
    public function store(InviteRequest $request)
    {
        // The log mailer accepts everything and delivers nothing.
        if (app()->isProduction() && config('mail.default') === 'log') {
            throw new RuntimeException('Cannot send invites: MAIL_MAILER is "log".');
        }

        $data = $request->validated();

        // One transaction, so a mail that can't be sent leaves no account behind.
        DB::transaction(function () use ($data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                ['name' => Str::before($data['email'], '@'), 'password' => Str::random(64)]
            );

            if (! $user->isPending()) {
                throw ValidationException::withMessages(['email' => 'This person already has an account.']);
            }

            $token = Password::broker($user->passwordBroker())->createToken($user);

            Mail::to($user->email)->send(new InviteMail($user->passwordUrl($token), $data['locale'] ?? 'en'));
        });

        return response()->json(['success' => true]);
    }
}
