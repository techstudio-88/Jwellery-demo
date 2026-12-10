<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateWithLock extends Command
{
    protected $signature = 'app:migrate-locked';

    protected $description = 'Apply pending migrations while serializing database app instances';

    public function handle(): int
    {
        $connection = DB::connection();

        $driver = $connection->getDriverName();
        $lockName = 'jewelerp:laravel-migrations';

        if ($driver === 'pgsql') {
            // Vercel may start several containers at once. A PostgreSQL
            // advisory lock works before Laravel's cache tables exist.
            $lock = 'SELECT pg_advisory_lock(hashtextextended(?, 0))';
            $unlock = 'SELECT pg_advisory_unlock(hashtextextended(?, 0))';
            $connection->select($lock, [$lockName]);
        } elseif ($driver === 'mysql') {
            $lockResult = $connection->selectOne('SELECT GET_LOCK(?, 300) AS acquired', [$lockName]);
            if ((int) ($lockResult->acquired ?? 0) !== 1) {
                $this->error('Could not acquire the database migration lock.');

                return self::FAILURE;
            }
        } else {
            return $this->call('migrate', ['--force' => true]);
        }

        try {
            return $this->call('migrate', ['--force' => true]);
        } finally {
            if ($driver === 'pgsql') {
                $connection->select('SELECT pg_advisory_unlock(hashtextextended(?, 0))', [$lockName]);
            } else {
                $connection->selectOne('SELECT RELEASE_LOCK(?)', [$lockName]);
            }
        }
    }
}
