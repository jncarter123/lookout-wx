<?php

use Laravel\Horizon\Contracts\MasterSupervisorRepository;

/*
| Icinga polls /api/health/horizon so a Horizon that died or never started (as when
| supervisord pointed at a removed PHP binary) raises an alert instead of going unnoticed.
*/

function horizonMasters(array $masters): void
{
    test()->mock(MasterSupervisorRepository::class)
        ->shouldReceive('all')
        ->andReturn($masters);
}

test('reports ok while a master is running', function () {
    horizonMasters([(object) ['name' => 'web-1', 'status' => 'running']]);

    $this->getJson('/api/health/horizon')
        ->assertOk()
        ->assertExactJson(['status' => 'running', 'masters' => 1]);
});

test('reports unavailable when no master is running', function () {
    horizonMasters([]);

    $this->getJson('/api/health/horizon')
        ->assertStatus(503)
        ->assertExactJson(['status' => 'inactive', 'masters' => 0]);
});

test('reports unavailable when every master is paused', function () {
    horizonMasters([(object) ['name' => 'web-1', 'status' => 'paused']]);

    $this->getJson('/api/health/horizon')
        ->assertStatus(503)
        ->assertJsonPath('status', 'paused');
});

test('reports unavailable when redis cannot be read', function () {
    test()->mock(MasterSupervisorRepository::class)
        ->shouldReceive('all')
        ->andThrow(new RedisException('Connection refused'));

    $this->getJson('/api/health/horizon')
        ->assertStatus(503)
        ->assertJsonPath('status', 'unreachable');
});
