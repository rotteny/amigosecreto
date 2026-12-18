<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Support\Facades\File;

/** Duas conexões no mesmo arquivo, sem espera: quem abre a transação já segura a escrita. */
function fileConnection(string $path): Connection
{
    $config = [...config('database.connections.sqlite'), 'database' => $path, 'busy_timeout' => 0, 'url' => null];

    return app(ConnectionFactory::class)->make($config, 'arquivo-'.uniqid());
}

test('a transação do SQLite começa em modo IMMEDIATE', function () {
    expect(config('database.connections.sqlite.transaction_mode'))->toBe('IMMEDIATE');

    $path = storage_path('framework/testing/tx-'.uniqid().'.sqlite');
    File::put($path, '');

    try {
        $first = fileConnection($path);
        $first->statement('create table t (x integer)');
        $second = fileConnection($path);

        $first->beginTransaction();

        expect(fn () => $second->beginTransaction())->toThrow(Throwable::class, 'locked')
            ->and(fn () => $second->statement('insert into t values (1)'))->toThrow(Throwable::class, 'locked');

        $first->rollBack();
        $second->beginTransaction();
        $second->rollBack();
    } finally {
        File::delete([$path, "{$path}-wal", "{$path}-shm"]);
    }
});
