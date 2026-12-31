<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['first_name', 'last_name', 'username', 'email', 'password', 'phone', 'image'])]
#[Hidden(['password', 'remember_token', 'access_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    /**
     * The default values for new users.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role_id' => Role::USER,
        'status' => self::STATUS_ACTIVE,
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
            'last_login' => 'datetime',
            'password' => 'hashed',
            'role_id' => 'integer',
            'status' => 'integer',
            'valid_until' => 'date',
        ];
    }

    /**
     * Get the role assigned to the user.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * @return HasOne<KpSetting, $this>
     */
    public function kpSetting(): HasOne
    {
        return $this->hasOne(KpSetting::class);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role_id, [Role::SUPER_ADMIN, Role::ADMIN], true);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isExpired(): bool
    {
        if ($this->valid_until === null) {
            return false;
        }

        return $this->valid_until->lt(CarbonImmutable::now(config('kp.timezone'))->startOfDay());
    }

    public function remainingValidityDays(): ?int
    {
        if ($this->valid_until === null) {
            return null;
        }

        $today = CarbonImmutable::now(config('kp.timezone'))->startOfDay();

        return (int) $today->diffInDays($this->valid_until->startOfDay(), false);
    }

    /**
     * Match an account by email address or username.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeWhereLogin(Builder $query, string $identifier): Builder
    {
        return $query->where(function (Builder $query) use ($identifier): void {
            $query->where('email', $identifier)->orWhere('username', $identifier);
        });
    }
}
