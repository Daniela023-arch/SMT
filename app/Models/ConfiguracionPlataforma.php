<?php

namespace App\Models;

class ConfiguracionPlataforma extends CentralModel
{
    protected $table = 'configuraciones_plataforma';

    protected $fillable = ['clave', 'valor', 'actualizado_por'];
}
