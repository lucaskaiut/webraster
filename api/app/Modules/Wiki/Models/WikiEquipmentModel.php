<?php

namespace App\Modules\Wiki\Models;

use App\Modules\Shared\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo de rastreador e seus comandos de configuração. Global da plataforma.
 */
class WikiEquipmentModel extends Model
{
    use HasUuid;

    protected $fillable = ['name', 'content', 'updated_by_name'];

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(WikiManufacturer::class, 'wiki_manufacturer_id');
    }
}
