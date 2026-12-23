<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'locale', 'preferences'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'preferences' => 'array',
        ];
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }

    public function envelopes(): HasMany
    {
        return $this->hasMany(Envelope::class);
    }

    public function templates(): HasMany
    {
        return $this->hasMany(Template::class);
    }


    public function tayonConnections(): HasMany
    {
        return $this->hasMany(TayonConnection::class);
    }

    /**
     * The connection in use for Sign API calls: the most recently used one (newest on a tie). A launch and a
     * pasted key both set last_used_at = now(), so each is selected right after it happens.
     */
    public function tayonConnection(): ?TayonConnection
    {
        return $this->tayonConnections()->orderByDesc('last_used_at')->orderByDesc('id')->first();
    }

    public function createdByTayon(): bool
    {
        return $this->created_via === 'tayon';
    }
}
