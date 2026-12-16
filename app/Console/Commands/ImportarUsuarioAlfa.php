<?php

namespace App\Console\Commands;

use App\Services\ImportacionUsuarioAlfaService;
use Illuminate\Console\Command;
use Throwable;

/** Herramienta temporal de una cuenta, con revisión por defecto. */
class ImportarUsuarioAlfa extends Command
{
    protected $signature = 'traslado:revisar-alfa {--sha256= : Huella SHA-256 del paquete cifrado} {--aplicar : Importar la cuenta después de revisarla}';

    protected $description = 'Verifica o importa de forma limitada la cuenta de ventas de Alfa';

    public function handle(ImportacionUsuarioAlfaService $importador): int
    {
        try {
            $ruta = storage_path('app/private/traslado-usuarios/paquete.json');
            $clave = storage_path('app/private/traslado-usuarios/privada.pem');
            $esperado = (string) $this->option('sha256');
            if (! preg_match('/^[a-f0-9]{64}$/', $esperado) || ! is_file($ruta) || ! is_readable($clave)
                || ! hash_equals($esperado, hash_file('sha256', $ruta))) {
                throw new \RuntimeException('Falta el paquete, la clave privada o la huella no coincide.');
            }
            $paquete = json_decode((string) file_get_contents($ruta), true, 512, JSON_THROW_ON_ERROR);
            if (($paquete['version'] ?? null) !== 1) throw new \RuntimeException('Formato de paquete no reconocido.');
            $wrapped = base64_decode((string) ($paquete['clave'] ?? ''), true);
            $iv = base64_decode((string) ($paquete['iv'] ?? ''), true);
            $tag = base64_decode((string) ($paquete['tag'] ?? ''), true);
            $cipher = base64_decode((string) ($paquete['datos'] ?? ''), true);
            $private = openssl_pkey_get_private((string) file_get_contents($clave));
            if ($wrapped === false || $iv === false || strlen($iv) !== 12 || $tag === false || strlen($tag) !== 16
                || $cipher === false || ! $private || ! openssl_private_decrypt($wrapped, $secret, $private, OPENSSL_PKCS1_OAEP_PADDING)
                || strlen($secret) !== 32) {
                throw new \RuntimeException('No se pudo abrir el paquete con la clave esperada.');
            }
            $plaintext = openssl_decrypt($cipher, 'aes-256-gcm', $secret, OPENSSL_RAW_DATA, $iv, $tag);
            if ($plaintext === false) throw new \RuntimeException('No se pudo verificar la integridad del paquete.');
            $datos = json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
            $importador->revisar($datos);
            if ($this->option('aplicar')) {
                $importador->importar($datos);
                $this->info('Cuenta importada en Ferretería Alfa con rol ventas y asignación CEDIS / GENERAL.');
            } else {
                $this->info('Revisión correcta: una cuenta de ventas para Ferretería Alfa, sucursal CEDIS y almacén GENERAL. No se modificaron datos.');
            }
            return self::SUCCESS;
        } catch (Throwable $exception) {
            \Illuminate\Support\Facades\Log::warning('Falló la revisión o importación de la cuenta piloto.', ['exception_class' => $exception::class]);
            $this->error('No se completó la revisión o importación. Comprueba la huella, las claves y los conflictos; no se muestran datos privados.');
            return self::FAILURE;
        }
    }
}
