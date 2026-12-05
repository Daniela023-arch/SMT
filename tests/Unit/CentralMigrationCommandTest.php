<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

it('runs only additive central migrations on an isolated connection', function (): void {
    config(['database.connections.central' => array_merge(config('database.connections.sqlite'), ['database' => ':memory:'])]);
    DB::purge('central');

    $exitCode = Artisan::call('platform:migrate-central');

    expect($exitCode)->toBe(0)
        ->and(Schema::connection('central')->hasTable('tenant_user_directory'))->toBeTrue();
});
