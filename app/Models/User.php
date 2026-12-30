<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
        ];
    }

    /** The owner (ADMIN_EMAIL) is the only one who can create accounts. */
    public function isOwner(): bool
    {
        return strcasecmp($this->email, (string) config('services.admin.email')) === 0;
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
