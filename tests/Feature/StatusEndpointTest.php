<?php

declare(strict_types=1);

use Ramir1\LaravelPulsar\Facades\Pulsar;

const STATUS_URL = '/pulsar/v0.1/status';

function authHeaders(string $token = 'secret-token'): array
{
    return ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'];
}

it('rejects a request without a token', function () {
    $this->getJson(STATUS_URL)->assertStatus(401);
});

it('rejects a wrong token', function () {
    $this->getJson(STATUS_URL, authHeaders('wrong'))->assertStatus(401);
});

it('rejects every request when no token is configured', function () {
    config()->set('pulsar.token', null);

    $this->getJson(STATUS_URL, authHeaders())->assertStatus(401);
    $this->getJson(STATUS_URL, authHeaders(''))->assertStatus(401);
});

it('throttles token guessing', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->getJson(STATUS_URL, authHeaders('wrong'))->assertStatus(401);
    }

    $this->getJson(STATUS_URL, authHeaders('wrong'))->assertStatus(429);
});

it('returns a warning payload when nothing is stored', function () {
    $this->getJson(STATUS_URL, authHeaders())
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson([
            'pulsar' => '0.1',
            'meta' => [
                'state' => 'warning',
                'title' => 'Test shop',
                'summary' => 'No data collected yet',
            ],
            'blocks' => [],
        ]);
});

it('returns stored data in the contract format', function () {
    Pulsar::state('critical')->summary('Disk is almost full');
    Pulsar::stat('orders', 128, 'Orders today', delta: '+14.2%', state: 'ok');
    Pulsar::progress('disk', 92, label: 'Disk', unit: '%', state: 'critical');

    $response = $this->getJson(STATUS_URL, authHeaders())->assertOk();

    $response->assertJsonPath('pulsar', '0.1')
        ->assertJsonPath('meta.state', 'critical')
        ->assertJsonPath('meta.title', 'Test shop')
        ->assertJsonPath('meta.summary', 'Disk is almost full')
        ->assertJsonPath('blocks', [
            ['id' => 'orders', 'view' => 'stat', 'label' => 'Orders today', 'value' => 128, 'delta' => '+14.2%', 'state' => 'ok'],
            ['id' => 'disk', 'view' => 'progress', 'label' => 'Disk', 'value' => 92, 'max' => 100, 'unit' => '%', 'state' => 'critical'],
        ]);

    expect($response->json('meta.generated_at'))->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/');
});

it('filters preview to existing ids and limits it to 3', function () {
    foreach (['a', 'b', 'c', 'd'] as $id) {
        Pulsar::stat($id, 1);
    }
    Pulsar::preview(['missing', 'a', 'a', 'b', 'c', 'd']);

    $this->getJson(STATUS_URL, authHeaders())
        ->assertOk()
        ->assertJsonPath('meta.preview', ['a', 'b', 'c']);
});

it('omits preview when none of the ids exist', function () {
    Pulsar::stat('a', 1)->preview(['missing']);

    $this->getJson(STATUS_URL, authHeaders())
        ->assertOk()
        ->assertJsonMissingPath('meta.preview');
});
