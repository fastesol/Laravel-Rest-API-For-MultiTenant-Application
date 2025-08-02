<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Tenant;
use App\Traits\TenantAwareHasRoles;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use App\Notifications\CustomResetPasswordNotification;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles, TenantAwareHasRoles {
        TenantAwareHasRoles::roles insteadof HasRoles;
        TenantAwareHasRoles::permissions insteadof HasRoles;
        TenantAwareHasRoles::assignRole insteadof HasRoles;
        TenantAwareHasRoles::removeRole insteadof HasRoles;
        TenantAwareHasRoles::syncRoles insteadof HasRoles;
        TenantAwareHasRoles::hasRole insteadof HasRoles;
        TenantAwareHasRoles::hasAnyRole insteadof HasRoles;
        TenantAwareHasRoles::hasAllRoles insteadof HasRoles;
        TenantAwareHasRoles::getRoleNames insteadof HasRoles;
        TenantAwareHasRoles::givePermissionTo insteadof HasRoles;
        TenantAwareHasRoles::revokePermissionTo insteadof HasRoles;
        TenantAwareHasRoles::syncPermissions insteadof HasRoles;
        TenantAwareHasRoles::hasPermissionTo insteadof HasRoles;
        TenantAwareHasRoles::can insteadof HasRoles;
        TenantAwareHasRoles::getAllPermissions insteadof HasRoles;
        TenantAwareHasRoles::getPermissionsViaRoles insteadof HasRoles;
        TenantAwareHasRoles::hasDirectPermission insteadof HasRoles;
        TenantAwareHasRoles::hasAnyPermission insteadof HasRoles;
    }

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

    protected $dates = [
        'email_verified_at',
        'last_login_at',
    ];

    public function tenants()
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user');
    }

    // Tenant-aware role assignment
    public function assignRoleForTenant($role, $tenantId)
    {
        $roleModel = \Spatie\Permission\Models\Role::where('name', $role)->where('tenant_id', $tenantId)->firstOrFail();
        $this->assignRole($roleModel);
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new \App\Notifications\CustomVerifyEmailNotification);
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPasswordNotification($token));
    }

    /**
     * Check if user has owner role in any tenant
     */
    public function hasOwnerRole(): bool
    {
        return $this->roles()->where('is_owner', true)->exists();
    }

    /**
     * Check if user belongs to a specific tenant
     */
    public function belongsToTenant(int $tenantId): bool
    {
        return $this->tenants()->where('tenants.id', $tenantId)->exists();
    }

}
