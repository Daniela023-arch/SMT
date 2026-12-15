<?php

namespace App\Console\Commands;

use App\Services\AvisosRenovacionService;
use Illuminate\Console\Command;

class EnviarAvisosRenovacion extends Command
{
    protected $signature = 'suscripciones:avisar-renovaciones';

    protected $description = 'Consulta PayPal y envía avisos de próximas renovaciones';

    public function handle(AvisosRenovacionService $avisos): int
    {
        $resultado = $avisos->enviar();
        $this->info('Enviados: '.$resultado['enviados'].'; fallidos: '.$resultado['fallidos'].'; tardíos: '.$resultado['tardios'].'; requieren revisión: '.$resultado['pendientes_revision']);
        return $resultado['fallidos'] || $resultado['tardios'] || $resultado['pendientes_revision'] ? self::FAILURE : self::SUCCESS;
    }
}
