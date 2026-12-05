<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Base model for records owned by the platform's central database. */
abstract class CentralModel extends Model
{
    protected $connection = 'central';

    public function getConnectionName(): ?string
    {
        // Share the test suite's in-memory database and transaction instead of
        // opening a second SQLite :memory: connection under the central alias.
        return app()->environment('testing')
            ? config('database.testing_central_connection', config('database.default'))
            : $this->connection;
    }
}
