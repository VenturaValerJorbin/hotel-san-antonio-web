<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('Este esquema utiliza MySQL/MariaDB, igual que la base original del hotel.');
        }
        $sql=file_get_contents(database_path('schema/hotel.sql'));
        preg_match_all('/CREATE TABLE (\w+) \((.*?)\) ENGINE/s',$sql,$matches,PREG_SET_ORDER);
        $tables=array_column($matches,1);
        $existing=array_filter($tables,fn($table)=>Schema::hasTable($table));
        if ($existing) {
            // Adoptar una base completa sin cambiar tablas, registros ni vistas.
            foreach ($matches as $match) {
                if (!Schema::hasTable($match[1])) {
                    throw new RuntimeException('Esquema incompleto: falta '.$match[1].'. No se modificaron las tablas del hotel.');
                }
                preg_match_all('/^\s*(\w+)\s+(?:INT|TINYINT|VARCHAR|TEXT|DECIMAL|TIMESTAMP|DATETIME|DATE|ENUM)\b/mi',$match[2],$columns);
                foreach ($columns[1] as $column) {
                    if (!Schema::hasColumn($match[1],$column)) {
                        throw new RuntimeException("Falta la columna {$match[1]}.$column. Revisa la compatibilidad antes de continuar.");
                    }
                }
            }
            foreach (['vista_reserva','vista_puntos_huesped','vista_pedido'] as $view) {
                if (!Schema::hasView($view)) throw new RuntimeException('Falta la vista '.$view.'. No se modificó el esquema.');
            }
            return;
        }
        foreach (preg_split('/;\s*(?:\r?\n|$)/',$sql) as $statement) {
            if (trim($statement)!=='') DB::unprepared($statement);
        }
    }
    public function down(): void
    {
        throw new RuntimeException('La base del hotel puede contener datos anteriores a Laravel. La reversión automática está deshabilitada; restaura una copia verificada.');
    }
};
