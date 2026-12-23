<?php

namespace App\Modules\Wiki\Models;

use App\Modules\Shared\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fabricante (marca) de rastreadores, usado na wiki e no cadastro de
 * equipamentos. Global da plataforma, sem tenant.
 */
class WikiManufacturer extends Model
{
    use HasUuid;

    protected $fillable = ['name', 'port'];

    protected function casts(): array
    {
        return ['port' => 'integer'];
    }

    public function models(): HasMany
    {
        return $this->hasMany(WikiEquipmentModel::class)->orderBy('name');
    }
}
