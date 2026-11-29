<?php

use App\Support\Installer\DatabaseTester;
use Tests\TestCase;

uses(TestCase::class);

test('sqlite connections are detected with their version', function () {
    $result = app(DatabaseTester::class)->test([
        'connection' => 'sqlite',
        'database' => ':memory:',
    ]);

    expect($result['ok'])->toBeTrue()
        ->and($result['status'])->toBe('ok')
        ->and($result['driver'])->toBe('sqlite')
        ->and($result['type'])->toStartWith('SQLite');
});

test('failed connections are reported as errors', function () {
    $result = app(DatabaseTester::class)->test([
        'connection' => 'mysql',
        'host' => '127.0.0.1',
        'port' => '1',
        'database' => 'missing',
        'username' => 'nobody',
        'password' => 'secret',
    ]);

    expect($result['ok'])->toBeFalse()
        ->and($result['status'])->toBe('error')
        ->and($result['message'])->toContain('Could not connect');
});
