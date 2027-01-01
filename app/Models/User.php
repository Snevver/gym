<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'goal_weight' => 'float',
            'goal_weight_from' => 'float',
        ];
    }

    /** The owner (ADMIN_EMAIL) is the only one who can create accounts. */
    public function isOwner(): bool
    {
        return strcasecmp($this->email, (string) config('services.admin.email')) === 0;
    }

    /**
     * Lets the owner move to another address by changing ADMIN_EMAIL: when that address has
     * no account yet and there is exactly one account, that account is the owner's and gets
     * the new address. Its id, password and gym data stay the same. Never guesses between
     * several accounts.
     */
    public static function syncOwnerEmail(string $email): void
    {
        $ownerEmail = Str::lower((string) config('services.admin.email'));

        if (Str::lower($email) !== $ownerEmail || static::where('email', $ownerEmail)->exists()) {
            return;
        }

        $users = static::limit(2)->get();

        if ($users->count() === 1) {
            $users->first()->update(['email' => $ownerEmail]);
        }
    }

    /** Invited, but no password chosen yet. Choosing one verifies the email address. */
    public function isPending(): bool
    {
        return $this->email_verified_at === null && ! $this->isOwner();
    }

    /** Password broker for this account's links: invites stay valid longer than resets. */
    public function passwordBroker(): string
    {
        return $this->isPending() ? 'invites' : 'users';
    }

    public function passwordUrl(#[\SensitiveParameter] string $token): string
    {
        return route('password.reset.form', ['token' => $token, 'email' => $this->email]);
    }
}
