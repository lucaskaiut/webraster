<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wiki de equipamentos: conteúdo único da plataforma (sem tenant), escrito no
 * umbrella e lido por todas as empresas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wiki_manufacturers', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });

        Schema::create('wiki_equipment_models', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('wiki_manufacturer_id')->constrained('wiki_manufacturers')->restrictOnDelete();
            $table->string('name', 120);
            $table->mediumText('content')->nullable();
            $table->string('updated_by_name')->nullable();
            $table->timestamps();

            $table->unique(['wiki_manufacturer_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wiki_equipment_models');
        Schema::dropIfExists('wiki_manufacturers');
    }
};
