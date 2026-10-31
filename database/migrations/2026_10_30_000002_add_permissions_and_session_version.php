<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('permiso')) {
            Schema::create('permiso', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nombre', 80)->unique();
                $table->string('descripcion', 150);
            });
        }
        if (!Schema::hasTable('permiso_rol')) {
            Schema::create('permiso_rol', function (Blueprint $table) {
                $table->unsignedInteger('rol_id');
                $table->unsignedInteger('permiso_id');
                $table->primary(['rol_id', 'permiso_id']);
                $table->foreign('rol_id')->references('id')->on('rol')->cascadeOnDelete();
                $table->foreign('permiso_id')->references('id')->on('permiso')->cascadeOnDelete();
            });
        }
        if (!Schema::hasColumn('usuario', 'auth_version')) {
            Schema::table('usuario', fn (Blueprint $table) => $table->unsignedInteger('auth_version')->default(1));
        }
        (new \Database\Seeders\PermisoSeeder())->run();
    }
    public function down(): void
    {
        Schema::dropIfExists('permiso_rol');
        Schema::dropIfExists('permiso');
        Schema::table('usuario', fn (Blueprint $table) => $table->dropColumn('auth_version'));
    }
};
