<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Local read-only copy of the platform permission catalog for tenant roles. */
class TenantPermiso extends Model
{
    protected $connection = 'tenant';

    protected $table = 'permisos';

    protected $fillable = [
        'id',
        'clave',
        'descripcion',
    ];
}
