<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Central login locator; never stores the tenant user's password. */
class TenantUserDirectory extends CentralModel
{
    protected $table = 'tenant_user_directory';

    protected $fillable = [
        'tenant_id',
        'tenant_user_id',
        'email',
        'activo',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
