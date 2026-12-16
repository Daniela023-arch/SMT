<?php

use App\Models\TenantUserDirectory;
use App\Models\User;
use App\Services\ImportacionUsuarioAlfaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    (require database_path('migrations/central/2026_12_04_000001_create_tenant_user_directory_table.php'))->up();
    $this->tenant = $this->serviceTenant('Prueba migración');
    $this->tenant->forceFill(['slug' => 'ferreteria-alfa', 'provisioning_status' => 'legacy_shared'])->save();
    $this->serviceRoleUser($this->tenant, 'ventas');
    $branch = $this->serviceEstablishment($this->tenant, 'centro_distribucion', 'CEDIS');
    $this->warehouse = $this->serviceWarehouse($this->tenant, $branch, 'GENERAL');
    $this->email = 'persona-migracion@example.test';
    $this->datos = [
        'version' => 1, 'tenant_slug' => 'ferreteria-alfa', 'name' => 'Persona de prueba',
        'email' => $this->email, 'password_hash' => Hash::make('clave-de-prueba'), 'activo' => true,
        'email_verified_at' => now()->toDateTimeString(), 'debe_cambiar_password' => false,
        'puede_ver_punto_venta' => true, 'puede_ver_almacen' => false,
        'roles' => ['ventas'], 'branches' => ['CEDIS'],
        'warehouses' => [['codigo' => 'GENERAL', 'sucursal' => 'CEDIS']],
    ];
    $this->importador = new ImportacionUsuarioAlfaService(substr(hash('sha256', $this->email), 0, 16));
});

it('revisa sin escribir y copia la contraseña protegida y sus asignaciones', function (): void {
    $antes = User::query()->count();
    $this->importador->revisar($this->datos);
    expect(User::query()->count())->toBe($antes);
    $id = $this->importador->importar($this->datos);
    $usuario = User::query()->findOrFail($id);
    expect(Hash::check('clave-de-prueba', $usuario->getRawOriginal('password')))->toBeTrue()
        ->and($usuario->tenant_id)->toBe($this->tenant->id)
        ->and(DB::table('usuario_almacen')->where('usuario_id', $id)->where('almacen_id', $this->warehouse->id)->exists())->toBeTrue()
        ->and(DB::table('usuario_rol')->where('usuario_id', $id)->count())->toBe(1);
});

it('rechaza usuarios existentes sin modificar su contraseña', function (): void {
    $existente = User::factory()->create(['email' => $this->email, 'tenant_id' => $this->tenant->id]);
    $original = $existente->getRawOriginal('password');
    expect(fn () => $this->importador->importar($this->datos))->toThrow(RuntimeException::class);
    expect($existente->fresh()->getRawOriginal('password'))->toBe($original);
});

it('rechaza un correo ya registrado en el directorio de otro negocio', function (): void {
    $otro = $this->serviceTenant('Otro negocio de prueba');
    TenantUserDirectory::query()->create(['tenant_id' => $otro->id, 'tenant_user_id' => 99999, 'email' => $this->email, 'activo' => true]);
    expect(fn () => $this->importador->importar($this->datos))->toThrow(RuntimeException::class);
    expect(User::query()->where('email', $this->email)->exists())->toBeFalse();
});

it('rechaza asignaciones inesperadas o negocios aislados', function (): void {
    $datos = $this->datos;
    $datos['warehouses'][0]['codigo'] = 'OTRO';
    expect(fn () => $this->importador->importar($datos))->toThrow(RuntimeException::class);
    $this->tenant->forceFill(['provisioning_status' => 'ready'])->save();
    expect(fn () => $this->importador->importar($this->datos))->toThrow(RuntimeException::class);
    expect(User::query()->where('email', $this->email)->exists())->toBeFalse();
});


it('revisa un paquete cifrado sin importar y rechaza una huella incorrecta', function (): void {
    $original = app()->storagePath();
    $temporal = sys_get_temp_dir().'/multiverse-prueba-'.bin2hex(random_bytes(8));
    mkdir($temporal.'/app/private/traslado-usuarios', 0700, true);
    app()->useStoragePath($temporal);
    app()->instance(ImportacionUsuarioAlfaService::class, $this->importador);
    try {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 3072]);
        openssl_pkey_export($key, $private);
        $public = openssl_pkey_get_details($key)['key'];
        $secret = random_bytes(32); $iv = random_bytes(12); $tag = '';
        $cipher = openssl_encrypt(json_encode($this->datos, JSON_THROW_ON_ERROR), 'aes-256-gcm', $secret, OPENSSL_RAW_DATA, $iv, $tag);
        openssl_public_encrypt($secret, $wrapped, $public, OPENSSL_PKCS1_OAEP_PADDING);
        $dir = $temporal.'/app/private/traslado-usuarios/';
        file_put_contents($dir.'privada.pem', $private);
        file_put_contents($dir.'paquete.json', json_encode(['version' => 1, 'clave' => base64_encode($wrapped), 'iv' => base64_encode($iv), 'tag' => base64_encode($tag), 'datos' => base64_encode($cipher)], JSON_THROW_ON_ERROR));
        $hash = hash_file('sha256', $dir.'paquete.json');
        $this->artisan('traslado:revisar-alfa', ['--sha256' => $hash])->assertSuccessful();
        expect(User::query()->where('email', $this->email)->exists())->toBeFalse();
        $this->artisan('traslado:revisar-alfa', ['--sha256' => str_repeat('0', 64), '--aplicar' => true])->assertFailed();
        expect(User::query()->where('email', $this->email)->exists())->toBeFalse();
        $this->artisan('traslado:revisar-alfa', ['--sha256' => $hash, '--aplicar' => true])->assertSuccessful();
        expect(Hash::check('clave-de-prueba', User::query()->where('email', $this->email)->firstOrFail()->getRawOriginal('password')))->toBeTrue();
    } finally {
        app()->useStoragePath($original);
        \Illuminate\Support\Facades\File::deleteDirectory($temporal);
    }
});
