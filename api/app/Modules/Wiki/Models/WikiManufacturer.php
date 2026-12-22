<?php

namespace App\Modules\Wiki\Models;

use App\Modules\Shared\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fabricante de rastreadores na wiki. Global da plataforma, sem tenant.
 */
class WikiManufacturer extends Model
{
    use HasUuid;

    protected $fillable = ['name'];

    public function models(): HasMany
    {
        return $this->hasMany(WikiEquipmentModel::class)->orderBy('name');
    }
}
