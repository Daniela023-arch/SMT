<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'usuario_id', 'rol_id')
            ->withPivot('tenant_id');
    }

    public function puedeAccederModuloGerente(string $modulo): bool
    {
        $columnas = ['ventas' => 'puede_ver_punto_venta', 'almacen' => 'puede_ver_almacen', 'compras' => 'puede_ver_compras', 'reportes' => 'puede_ver_reportes', 'personal' => 'puede_ver_personal', 'cortes' => 'puede_ver_cortes'];
        if (! isset($columnas[$modulo]) || $this->tenant_id === null) return false;
        $roles = $this->roles()->wherePivot('tenant_id', $this->tenant_id)->where('roles.tenant_id', $this->tenant_id)->pluck('roles.slug');
        if ($roles->contains('admin')) return true;
        return $roles->contains('gerente') && (bool) $this->{$columnas[$modulo]};
    }

    public function tienePerfilDeVentasRestringido(): bool
    {
        if ($this->tenant_id === null) return false;
        $roles = $this->roles()->wherePivot('tenant_id', $this->tenant_id)->where('roles.tenant_id', $this->tenant_id)->pluck('roles.slug');
        return $roles->contains('ventas') && ! $roles->contains('admin') && ! $roles->contains('gerente');
    }

    public function puedeEliminarCuentaPropia(): bool
    {
        if ($this->tenant_id === null) return true;
        $roles = $this->roles()->wherePivot('tenant_id', $this->tenant_id)->where('roles.tenant_id', $this->tenant_id)->pluck('roles.slug');

        return ! $roles->contains('gerente') && ! ($roles->contains('ventas') && ! $roles->contains('admin'));
    }

    public function puedeAccederApariencia(): bool
    {
        if ($this->tenant_id === null) return true;
        $roles = $this->roles()->wherePivot('tenant_id', $this->tenant_id)->where('roles.tenant_id', $this->tenant_id)->pluck('roles.slug');

        return ! $roles->contains('gerente') && ! ($roles->contains('ventas') && ! $roles->contains('admin'));
    }

    public function puedeEditarDatosPerfil(): bool
    {
        if ($this->tenant_id === null) return true;
        $roles = $this->roles()->wherePivot('tenant_id', $this->tenant_id)->where('roles.tenant_id', $this->tenant_id)->pluck('roles.slug');

        return ! $roles->contains('gerente') && ! ($roles->contains('ventas') && ! $roles->contains('admin'));
    }

    public function establecimientos(): BelongsToMany
    {
        return $this->belongsToMany(Establecimiento::class, 'usuario_establecimiento', 'usuario_id', 'establecimiento_id')
            ->withPivot(['tenant_id', 'asignado_por'])
            ->withTimestamps();
    }

    public function almacenesAsignados(): BelongsToMany
    {
        return $this->belongsToMany(Almacen::class, 'usuario_almacen', 'usuario_id', 'almacen_id')
            ->withPivot(['tenant_id', 'asignado_por'])
            ->withTimestamps();
    }

    public function auditorias(): HasMany
    {
        return $this->hasMany(Auditoria::class, 'usuario_id');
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
            'debe_cambiar_password' => 'boolean',
            'activo' => 'boolean',
            'puede_ver_punto_venta' => 'boolean',
            'puede_ver_almacen' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
