<?php

namespace App\Livewire\Publico;

use App\Models\ConfiguracionPlataforma;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Términos y condiciones | MULTIVERSE')]
class Terminos extends Component
{
    public const VERSION = '2026-12-14';

    public function render()
    {
        $correo = ConfiguracionPlataforma::query()->where('clave', 'correo_soporte')->value('valor') ?: 'multiversgpt@gmail.com';

        return view('livewire.publico.terminos', compact('correo'))->layout('layouts.public.site');
    }
}
