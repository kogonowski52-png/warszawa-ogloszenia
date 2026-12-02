<?php

namespace App\Modules\Users;

use App\Modules\Identity\Permission;
use App\Modules\Identity\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string $public_id
 * @property string $account_type
 * @property string $status
 * @property int $auth_version
 * @property string|null $password
 * @property string|null $two_factor_secret
 * @property int $two_factor_last_step
 * @property Carbon|null $anonymized_at
 * @property int|null $protected_account
 */
final class User extends Authenticatable
{
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_last_step', 'auth_version'];

    protected $attributes = ['status' => 'active', 'account_type' => 'private', 'auth_version' => 1, 'two_factor_last_step' => 0];

    protected static function booted(): void
    {
        self::creating(static function (self $user): void {
            $user->public_id ??= (string) Str::ulid();
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'anonymized_at' => 'datetime',
            'auth_version' => 'integer',
            'two_factor_last_step' => 'integer',
        ];
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /** @return HasOne<UserProfile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /** @return HasOne<CompanyProfile, $this> */
    public function company(): HasOne
    {
        return $this->hasOne(CompanyProfile::class);
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->relationLoaded('roles')) {
            $this->load('roles.permissions');
        }
        if (! $this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        return $this->permissions->contains('slug', $permission)
            || $this->roles->contains(fn (Role $role): bool => $role->permissions->contains('slug', $permission));
    }

    public function isSuperadmin(): bool
    {
        return $this->roles()->where('slug', 'superadministrator')->exists();
    }

    public function isAvailable(): bool
    {
        return $this->status === 'active';
    }
}
