<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,Artisan};
try {
    if (DB::connection()->getDatabaseName()!=='daw2_hotel_san_antonio') throw new RuntimeException('Base inesperada.');
    if (!is_file(storage_path('backups/hotel-datos-antes-laravel.sql'))) throw new RuntimeException('Falta el respaldo SQL previo.');
    $snapshot=function () {
        $result=[];
        foreach (DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $table) {
            $name=array_values((array)$table)[0];
            if ($name==='migrations') continue;
            if (!preg_match('/^\w+$/',$name)) throw new RuntimeException('Nombre de tabla inesperado.');
            $rows=array_map(fn($r)=>json_encode($r,JSON_UNESCAPED_UNICODE),DB::select('SELECT * FROM `'.$name.'`'));
            sort($rows);
            $result[$name]=['filas'=>count($rows),'sha256'=>hash('sha256',implode("\n",$rows))];
        }
        ksort($result);
        return $result;
    };
    $before=$snapshot();
    $migration=require database_path('migrations/2026_10_14_000001_adopt_hotel_schema.php');
    $migration->up(); // Preflight y adopción, sin cambiar tablas existentes.
    $status=Artisan::call('migrate',['--force'=>true]);
    echo Artisan::output();
    if ($status) exit($status);
    $after=$snapshot();
    file_put_contents(storage_path('qa/conservacion-datos.json'),json_encode(['antes'=>$before,'despues'=>$after,'identicos'=>$before===$after],JSON_PRETTY_PRINT));
    if ($before!==$after) throw new RuntimeException('La comparación de registros no coincide. Revisar informe.');
    echo count($before).' tablas verificadas: todos los registros originales permanecen idénticos.'.PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1);
}
