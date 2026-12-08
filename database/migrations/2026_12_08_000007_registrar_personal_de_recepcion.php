<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reserva', function (Blueprint $table): void {
            $table->unsignedInteger('usuario_checkin_id')->nullable();
            $table->unsignedInteger('usuario_checkout_id')->nullable();
            $table->dateTime('checkin_at')->nullable();
            $table->dateTime('checkout_at')->nullable();
            $table->foreign('usuario_checkin_id')->references('id')->on('usuario');
            $table->foreign('usuario_checkout_id')->references('id')->on('usuario');
        });
    }

    public function down(): void
    {
        Schema::table('reserva', function (Blueprint $table): void {
            $table->dropForeign(['usuario_checkin_id']);
            $table->dropForeign(['usuario_checkout_id']);
            $table->dropColumn(['usuario_checkin_id', 'usuario_checkout_id', 'checkin_at', 'checkout_at']);
        });
    }
};
