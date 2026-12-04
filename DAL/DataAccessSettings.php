<?php

namespace DAL;

use Illuminate\Support\Facades\DB;

/**
 * Central database configuration and transaction helper for the Data Access Layer.
 */
class DataAccessSettings
{
    /**
     * Execute a callback inside a database transaction with SQLite foreign keys enabled.
     */
    public static function transaction(callable $callback): mixed
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        }

        return DB::transaction($callback);
    }

    /**
     * Ensure SQLite foreign key constraints are active for the current connection.
     */
    public static function ensureForeignKeys(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        }
    }
}
