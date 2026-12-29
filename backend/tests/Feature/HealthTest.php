<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_postgres_is_ready(): void
    {
        DB::shouldReceive('connection->getDriverName')->once()->andReturn('pgsql');
        DB::shouldReceive('selectOne')->once()->with('select 1 as ready')->andReturn((object) ['ready' => 1]);
        $this->getJson('/api/health')->assertOk()->assertExactJson(['api' => 'ok', 'database' => 'ok']);
    }

    public function test_database_failure_does_not_leak_details(): void
    {
        DB::shouldReceive('connection')->once()->andThrow(new RuntimeException('private error'));
        $this->getJson('/api/health')->assertStatus(503)
            ->assertExactJson(['api' => 'ok', 'database' => 'unavailable']);
    }

    public function test_other_drivers_are_not_reported_as_postgres(): void
    {
        DB::shouldReceive('connection->getDriverName')->once()->andReturn('sqlite');
        $this->getJson('/api/health')->assertStatus(503);
    }
}
