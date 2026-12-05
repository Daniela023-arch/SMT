<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int         $id
 * @property int|null    $tenant_id
 * @property string      $nombre
 * @property string      $slug
 * @property bool        $es_sistema
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Rol extends TenantModel
{
    protected $table = 'roles';

    protected $fillable = [
        'tenant_id',
        'nombre',
        'slug',
        'es_sistema',
    ];

    protected function casts(): array
    {
        return [
            'es_sistema' => 'boolean',
        ];
    }

    // ─── Relaciones ───────────────────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(app(\App\Services\TenantConnectionContext::class)->userModelClass(), 'usuario_rol', 'rol_id', 'usuario_id')
                    ->withPivot('tenant_id');
    }

    public function permisos(): BelongsToMany
    {
        $permissionModel = app(\App\Services\TenantConnectionContext::class)->active()
            ? TenantPermiso::class
            : Permiso::class;

        return $this->belongsToMany($permissionModel, 'rol_permiso', 'rol_id', 'permiso_id');
    }
}
