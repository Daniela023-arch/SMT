<?php

use App\Services\TenantLegacyMigrationManifest;

uses(Tests\TestCase::class);

it('replays only the tenant operational migration set and every source exists', function (): void {
    $files = TenantLegacyMigrationManifest::files();

    expect($files)->toContain('2026_10_25_000015_create_productos_table.php')
        ->and($files)->toContain('2026_11_21_000001_create_compras_tables.php')
        ->and($files)->not->toContain('2026_10_25_000002_create_planes_suscripcion_table.php')
        ->and($files)->not->toContain('2026_12_03_000001_add_tenant_database_provisioning_metadata.php');

    foreach ($files as $file) {
        expect(is_file(database_path('migrations/'.$file)))->toBeTrue($file);
    }
});
