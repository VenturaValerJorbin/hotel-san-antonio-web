<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class HotelDemoSeeder extends Seeder
{
    public function run(): void
    {
        $sql=file_get_contents(database_path('seeders/catalogo.sql'));
        preg_match_all('/INSERT INTO (\w+)/',$sql,$matches);
        foreach (array_unique(array_merge($matches[1],['reserva','pago','usuario'])) as $table) {
            if (DB::table($table)->exists()) {
                throw new \RuntimeException('Los datos de demostración requieren tablas vacías. No se modificó la base existente.');
            }
        }
        DB::transaction(function () use ($sql) {
            foreach (preg_split('/;\s*(?:\r?\n|$)/',$sql) as $statement) {
                if (trim($statement)!=='') DB::unprepared($statement);
            }
            $this->call(InventarioHabitacionesSeeder::class);
        });
    }
}
