<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Notifications\ResetPasswordNotification;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'riot_id', 'region', 'avatar_url'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $appends = ['opgg_url'];

    public function isStaff(): bool { return in_array($this->role, ['admin', 'mod'], true); }
    public function registrations(): HasMany { return $this->hasMany(\App\Models\Registration::class); }
    public function sendPasswordResetNotification($token): void { $this->notify(new ResetPasswordNotification($token)); }

    public function getOpggUrlAttribute(): ?string
    {
        if (!$this->riot_id || !$this->region) return null;
        $slug = preg_replace('/\s+/', '-', trim(str_replace('#', '-', $this->riot_id)));
        return 'https://op.gg/es/lol/summoners/'.strtolower($this->region).'/'.rawurlencode($slug);
    }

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
}
