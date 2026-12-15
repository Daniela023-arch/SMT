<?php

namespace App\Livewire\Publico;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Preguntas frecuentes | MULTIVERSE')]
class PreguntasFrecuentes extends Component
{
    public function render()
    {
        return view('livewire.publico.preguntas-frecuentes')->layout('layouts.public.site');
    }
}
