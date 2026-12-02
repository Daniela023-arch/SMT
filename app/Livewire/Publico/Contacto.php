<?php

namespace App\Livewire\Publico;

use App\Models\ConfiguracionPlataforma;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Contacto y horarios | MULTIVERSE')]
class Contacto extends Component
{
    public function render()
    {
        $configuracion = ConfiguracionPlataforma::query()->pluck('valor', 'clave');

        return view('livewire.publico.contacto', [
            'correo' => $configuracion->get('correo_soporte') ?: 'multiversgpt@gmail.com',
            'horario' => $configuracion->get('horario_atencion') ?: 'Lunes a viernes, 9:00 a.m. a 9:00 p.m.',
        ])->layout('layouts.public.site');
    }
}
