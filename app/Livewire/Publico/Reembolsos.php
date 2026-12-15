<?php

namespace App\Livewire\Publico;

use App\Models\ConfiguracionPlataforma;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Política de reembolsos | MULTIVERSE')]
class Reembolsos extends Component
{
    public function render()
    {
        $correo = ConfiguracionPlataforma::query()->where('clave', 'correo_soporte')->value('valor') ?: 'multiversgpt@gmail.com';

        return view('livewire.publico.reembolsos', compact('correo'))->layout('layouts.public.site');
    }
}
