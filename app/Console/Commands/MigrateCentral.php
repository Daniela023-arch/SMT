<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MigrateCentral extends Command
{
    protected $signature = 'platform:migrate-central {--pretend : Mostrar las consultas sin aplicarlas}';

    protected $description = 'Ejecuta exclusivamente las migraciones de plataforma en la conexión central';

    public function handle(): int
    {
        $path = database_path('migrations/central');
        $files = is_dir($path) ? glob($path.DIRECTORY_SEPARATOR.'*.php') : [];

        if ($files === []) {
            $this->error('No hay migraciones centrales definidas; se cancela para conservar el esquema actual.');

            return self::FAILURE;
        }

        try {
            $arguments = [
                '--database' => 'central',
                '--path' => $path,
                '--realpath' => true,
                '--force' => true,
                '--no-interaction' => true,
            ];

            if ($this->option('pretend')) {
                $arguments['--pretend'] = true;
            }

            $exitCode = Artisan::call('migrate', $arguments);
            $this->line(Artisan::output());

            return $exitCode === 0 ? self::SUCCESS : self::FAILURE;
        } catch (\Throwable $exception) {
            Log::error('Falló la migración central.', ['exception_class' => $exception::class]);
            $this->error('No se completó la migración central. Consulta el log técnico protegido.');

            return self::FAILURE;
        }
    }
}
