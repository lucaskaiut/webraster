<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wiki_manufacturers', function (Blueprint $table): void {
            // Porta do servidor usada pelos rastreadores da marca (informativa).
            $table->unsignedSmallInteger('port')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('wiki_manufacturers', function (Blueprint $table): void {
            $table->dropColumn('port');
        });
    }
};
