<?php
// Solo crea la base aislada de pruebas; nunca apunta a la base del usuario.
require __DIR__.'/../vendor/autoload.php';
try {
$pdo=new PDO('mysql:host=127.0.0.1;port=3308;charset=utf8mb4','root', '',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE IF NOT EXISTS hotel_san_antonio_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.connections.mysql.port'=>3308,'database.connections.mysql.database'=>'hotel_san_antonio_testing']);
Illuminate\Support\Facades\DB::purge();
$db=Illuminate\Support\Facades\DB::connection();
// Recuperar únicamente la instalación de pruebas si falló un DDL antes de registrarse.
if (Illuminate\Support\Facades\Schema::hasTable('pedido') && !Illuminate\Support\Facades\Schema::hasView('vista_pedido')) {
    $db->unprepared('CREATE VIEW vista_pedido AS SELECT p.*, COALESCE((SELECT SUM(d.cantidad*d.precio_unitario) FROM detalle_pedido d WHERE d.pedido_id=p.id),0) AS total FROM pedido p');
}
$status=Illuminate\Support\Facades\Artisan::call('migrate',['--force'=>true]);
echo Illuminate\Support\Facades\Artisan::output();
if ($status) exit($status);
if (!Illuminate\Support\Facades\DB::table('tipo_habitacion')->exists()) {
    $status=Illuminate\Support\Facades\Artisan::call('db:seed',['--force'=>true]);
    echo Illuminate\Support\Facades\Artisan::output();
    if ($status) exit($status);
}
echo 'Base de pruebas preparada.'.PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
