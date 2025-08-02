<?php

namespace App\Models;

use App\Scopes\TenantScope;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    /**
     * Eager load permissions relationship by default.
     *
     * @var array
     */
    protected $with = ['permissions'];

    protected $fillable = [
        'name',
        'guard_name',
        'tenant_id',
        'is_owner',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (app()->bound('currentTenant') && app('currentTenant') && empty($model->tenant_id)) {
                $model->tenant_id = app('currentTenant')->id;
            }
        });
    }

    /**
     * Override the create method to support tenant isolation.
     */
    public static function create(array $attributes = [])
    {
        if (! isset($attributes['tenant_id']) && app()->bound('currentTenant') && app('currentTenant')) {
            $attributes['tenant_id'] = app('currentTenant')->id;
        }
        $attributes['guard_name'] = $attributes['guard_name'] ?? Guard::getDefaultName(static::class);
        return static::query()->create($attributes);
    }
}
