<?php

namespace App\Livewire\Publico;

use App\Models\ConfiguracionPlataforma;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Aviso de privacidad | MULTIVERSE')]
class AvisoPrivacidad extends Component
{
    public function render()
    {
        $correo = ConfiguracionPlataforma::query()
            ->where('clave', 'correo_soporte')
            ->value('valor') ?: 'multiversgpt@gmail.com';

        return view('livewire.publico.aviso-privacidad', compact('correo'))
            ->layout('layouts.public.site');
    }
}
