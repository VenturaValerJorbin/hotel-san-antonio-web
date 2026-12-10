<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function snapshotHotel(): array
{
    $resultado = [];
    foreach (DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $tabla) {
        $nombre = array_values((array) $tabla)[0];
        if ($nombre === 'migrations') {
            continue;
        }
        if (!preg_match('/^\w+$/', $nombre)) {
            throw new RuntimeException('Nombre de tabla inesperado.');
        }

        $filas = array_map(
            fn ($fila) => json_encode($fila, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            DB::select('SELECT * FROM `'.$nombre.'`')
        );
        sort($filas, SORT_STRING);
        $resultado[$nombre] = ['filas' => count($filas), 'sha256' => hash('sha256', implode("\n", $filas))];
    }

    ksort($resultado);
    return $resultado;
}

try {
    if (DB::connection()->getDatabaseName() !== 'daw2_hotel_san_antonio' || !Schema::hasTable('reserva')) {
        throw new RuntimeException('La adopción requiere una base existente del Hotel San Antonio.');
    }
    if (!is_file(storage_path('backups/hotel-datos-antes-laravel.sql'))) {
        throw new RuntimeException('Falta el respaldo SQL previo.');
    }

    $archivo = storage_path('qa/conservacion-datos.json');
    $directorio = dirname($archivo);
    if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear el directorio del informe de adopción.');
    }

    $antes = snapshotHotel();
    $adopcion = '2026_10_14_000001_adopt_hotel_schema';
    $ruta = "database/migrations/$adopcion.php";

    if (Schema::hasTable('migrations') && DB::table('migrations')->where('migration', $adopcion)->exists()) {
        (require base_path($ruta))->up();
    } else {
        $estado = Artisan::call('migrate', ['--path' => [$ruta], '--force' => true]);
        echo Artisan::output();
        if ($estado !== 0) {
            exit($estado);
        }
    }

    $despues = snapshotHotel();
    $identicos = $antes === $despues;
    $informe = json_encode([
        'antes' => $antes,
        'despues' => $despues,
        'identicos' => $identicos,
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    if (file_put_contents($archivo, $informe) === false) {
        throw new RuntimeException('No se pudo guardar el informe de adopción.');
    }
    if (!$identicos) {
        throw new RuntimeException('Los datos cambiaron durante la adopción. Revisa el informe.');
    }

    echo count($antes)." tablas verificadas: la adopción conserva los registros.\n";
    echo "Para aplicar actualizaciones del sistema, ejecuta php artisan migrate.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
