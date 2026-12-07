<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Redundância: um segundo rastreador no mesmo veículo é cadastrado como um
 * clone do veículo (mesma placa e dados), apontando para o veículo principal.
 * Cada clone tem o próprio equipamento e as próprias posições.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreignId('primary_vehicle_id')
                ->nullable()
                ->after('client_id')
                ->constrained('vehicles')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('primary_vehicle_id');
        });
    }
};
