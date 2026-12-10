<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

const HOTEL_TEST_DB_HOST = '127.0.0.1';
const HOTEL_TEST_DB_PORT = 3308;
const HOTEL_TEST_DB_NAME = 'hotel_san_antonio_testing';

function conectarServidorDePruebas(): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', HOTEL_TEST_DB_HOST, HOTEL_TEST_DB_PORT);

    return new PDO($dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

function iniciarLaravelDePruebas(string $database): void
{
    putenv('APP_ENV=testing');
    putenv('APP_CONFIG_CACHE='.__DIR__.'/../bootstrap/cache/config-testing.php');
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    // Evita heredar la URL, el socket o las credenciales del .env del hotel.
    config([
        'database.default' => 'mysql',
        'database.connections.mysql.url' => null,
        'database.connections.mysql.host' => HOTEL_TEST_DB_HOST,
        'database.connections.mysql.port' => HOTEL_TEST_DB_PORT,
        'database.connections.mysql.database' => $database,
        'database.connections.mysql.username' => 'root',
        'database.connections.mysql.password' => '',
        'database.connections.mysql.unix_socket' => '',
    ]);
    DB::purge('mysql');
}
