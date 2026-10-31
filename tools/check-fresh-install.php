<?php
// Una base temporal nueva en 3308; nunca usa ni elimina la base real del hotel.
require __DIR__.'/../vendor/autoload.php';
$name='hotel_san_antonio_installcheck_'.date('YmdHis').'_'.bin2hex(random_bytes(3));
$creada=false;
try {
    $pdo=new PDO('mysql:host=127.0.0.1;port=3308;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $creada=true;
    $app=require __DIR__.'/../bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    config(['database.connections.mysql.port'=>3308,'database.connections.mysql.database'=>$name]);
    Illuminate\Support\Facades\DB::purge();
    foreach (['migrate','db:seed'] as $command) {
        $status=Illuminate\Support\Facades\Artisan::call($command,['--force'=>true]);
        echo Illuminate\Support\Facades\Artisan::output();
        if ($status) throw new RuntimeException('Falló '.$command);
    }
    $admin=App\Models\Rol::where('nombre','administrador')->firstOrFail();
    if ($admin->permisos()->count() !== count(config('permisos.catalogo'))) throw new RuntimeException('Permisos incompletos.');
    echo 'Instalación vacía correcta: '.App\Models\TipoHabitacion::count().' tipos, '.App\Models\Habitacion::count().' habitaciones y '.$admin->permisos()->count().' permisos de administrador.'.PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR,$e->getMessage().PHP_EOL); $failed=true;
} finally {
    if ($creada) {
        Illuminate\Support\Facades\DB::disconnect();
        $pdo->exec("DROP DATABASE `$name`");
    }
}
exit(isset($failed) ? 1 : 0);
