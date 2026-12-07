<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ancoragem: cerca temporária em volta da posição atual do veículo. Quando o
 * veículo sai do raio, o cliente recebe um alerta de violação da ancoragem.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_anchors', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meters');
            $table->timestamp('violated_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_anchors');
    }
};
