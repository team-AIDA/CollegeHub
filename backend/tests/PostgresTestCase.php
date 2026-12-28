<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

abstract class PostgresTestCase extends TestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private startTransaction;
    }

    /** Проверяем базу до начала транзакции. Не сбрасываем таблицы разработчика. */
    public function beginDatabaseTransaction(): void
    {
        if (! is_file(base_path('.env.testing'))) {
            $this->markTestSkipped('Для интеграционных тестов настройте backend/.env.testing.');
        }

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('collegehub_test', DB::scalar('select current_database()'));
        $this->startTransaction();
    }
}
