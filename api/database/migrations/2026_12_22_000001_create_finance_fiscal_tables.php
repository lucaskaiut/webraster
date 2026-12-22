<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nota fiscal de serviço (NFS-e) emitida pelo gateway de pagamento: dados
 * fiscais da empresa, opção por pedido de cliente e notas emitidas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_fiscal_settings', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('municipal_service_id')->nullable();
            $table->string('municipal_service_code')->nullable();
            $table->string('municipal_service_name');
            $table->text('service_description');
            $table->text('observations')->nullable();
            $table->boolean('retain_iss')->default(false);
            $table->json('taxes')->nullable();
            $table->timestamps();
        });

        Schema::create('finance_fiscal_invoices', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            // Uma nota por cobrança: a unicidade impede emissão em duplicidade.
            $table->foreignId('billing_id')->unique()->constrained('finance_billings')->cascadeOnDelete();
            $table->string('gateway', 40);
            $table->string('external_id')->nullable()->index();
            $table->string('status', 20)->index();
            $table->string('number')->nullable();
            $table->unsignedBigInteger('amount_cents');
            $table->text('pdf_url')->nullable();
            $table->text('xml_url')->nullable();
            $table->text('error')->nullable();
            $table->json('channels');
            $table->json('deliveries')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'client_id']);
        });

        Schema::table('client_orders', function (Blueprint $table): void {
            $table->boolean('nfse_enabled')->default(false);
            $table->json('nfse_channels')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('client_orders', function (Blueprint $table): void {
            $table->dropColumn(['nfse_enabled', 'nfse_channels']);
        });

        Schema::dropIfExists('finance_fiscal_invoices');
        Schema::dropIfExists('finance_fiscal_settings');
    }
};
