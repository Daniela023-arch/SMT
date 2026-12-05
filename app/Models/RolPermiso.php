<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RolPermiso extends TenantModel
{
    protected $table = 'rol_permiso';

    protected $fillable = [
        'rol_id',
        'permiso_id'
    ];

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }
    public function permiso(): BelongsTo
    {
        $permissionModel = app(\App\Services\TenantConnectionContext::class)->active()
            ? TenantPermiso::class
            : Permiso::class;

        return $this->belongsTo($permissionModel, 'permiso_id');
    }
}
