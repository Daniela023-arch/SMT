<?php

namespace App\Livewire\Settings;

use App\Models\ConfiguracionTenant;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

#[Title('Apariencia')]
class Appearance extends Component
{
    use WithFileUploads;

    public $icono = null;

    public ?string $iconoActual = null;

    public bool $puedeEditarIcono = false;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user?->puedeAccederApariencia(), 403);
        if ($user?->tenant_id === null) {
            return;
        }

        $this->iconoActual = ConfiguracionTenant::query()
            ->where('tenant_id', $user->tenant_id)
            ->value('logotipo');
        $this->puedeEditarIcono = $user->roles()
            ->where('roles.slug', 'admin')
            ->wherePivot('tenant_id', $user->tenant_id)
            ->exists();
    }

    public function guardarIcono(): void
    {
        $user = auth()->user();
        abort_unless($user?->puedeAccederApariencia() && $user->tenant_id !== null && $user->roles()
            ->where('roles.slug', 'admin')
            ->wherePivot('tenant_id', $user->tenant_id)
            ->exists(), 403);

        $this->validate([
            'icono' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], [
            'icono.required' => 'Selecciona una imagen para el ícono.',
            'icono.image' => 'El archivo debe ser una imagen válida.',
            'icono.mimes' => 'Usa una imagen JPG, PNG o WebP.',
            'icono.max' => 'La imagen no puede superar 6 MB.',
        ]);

        $configuracion = ConfiguracionTenant::query()->firstOrCreate(['tenant_id' => $user->tenant_id]);
        $anterior = $configuracion->logotipo;
        $ruta = $this->icono->store('tenants/'.$user->tenant_id.'/branding', 'public');
        $configuracion->update(['logotipo' => $ruta]);

        if ($anterior && ! str_starts_with($anterior, 'http')) {
            Storage::disk('public')->delete($anterior);
        }

        $this->iconoActual = $ruta;
        $this->reset('icono');
        Flux::toast(variant: 'success', text: 'Ícono de la ferretería actualizado.');
    }
}
