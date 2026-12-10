<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pago', function (Blueprint $table): void {
            $table->uuid('mp_referencia')->nullable()->unique();
            $table->string('mp_orden', 80)->nullable()->unique();
            $table->text('mp_checkout_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pago', function (Blueprint $table): void {
            $table->dropUnique(['mp_referencia']);
            $table->dropUnique(['mp_orden']);
            $table->dropColumn(['mp_referencia', 'mp_orden', 'mp_checkout_url']);
        });
    }
};
