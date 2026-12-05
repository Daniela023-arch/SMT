<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Reserves central users-table IDs so tenant-local IDs stay globally unique. */
class TenantUserIdService
{
    public function reserve(): int
    {
        $central = DB::connection($this->centralConnection());
        if ($central->getDriverName() === 'pgsql') {
            $id = (int) ($central->selectOne("select nextval(pg_get_serial_sequence('users', 'id')) as id")->id ?? 0);
        } else {
            $id = (int) $central->table('users')->max('id') + 1;
        }

        if ($id < 1) {
            throw new RuntimeException('No se pudo reservar un identificador global para el usuario tenant.');
        }

        return $id;
    }

    public function advanceTenantSequence(int $id): void
    {
        $tenant = DB::connection('tenant');
        if ($tenant->getDriverName() === 'pgsql') {
            $tenant->selectOne("select setval(pg_get_serial_sequence('users', 'id'), ?, true)", [$id]);
        }
    }

    private function centralConnection(): string
    {
        return app()->environment('testing')
            ? (string) config('database.testing_central_connection', config('database.default'))
            : 'central';
    }
}
