<?php

use App\Modules\ACL\Enums\DefaultRole;
use App\Modules\ACL\Enums\Permission;
use App\Modules\ACL\Models\Role;
use Illuminate\Database\Migrations\Migration;

/**
 * O cliente passa a gerar, pelo app, o link público de acompanhamento do
 * veículo (botão "Gerar link" nos detalhes do veículo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Role::query()
            ->withoutGlobalScopes()
            ->where('name', DefaultRole::CLIENT->value)
            ->each(fn (Role $role) => $role->grantPermissions(Permission::TRACKING_SHARE));
    }

    public function down(): void
    {
        // Mantém a permissão: removê-la poderia apagar ajustes manuais.
    }
};
