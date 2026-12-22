<?php

namespace App\Modules\Vehicle\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Oculta dos usuários do portal os registros gerados pelo rastreador de
 * redundância (exclusivo do monitoramento). Usado com BelongsToClient em
 * models que possuem vehicle_id.
 */
trait HidesRedundancyFromClient
{
    public function constrainClientScope(Builder $builder): void
    {
        $builder->whereNotExists(fn (QueryBuilder $query) => $query
            ->selectRaw('1')
            ->from('vehicles as redundancy_vehicles')
            ->whereColumn('redundancy_vehicles.id', $this->qualifyColumn('vehicle_id'))
            ->whereNotNull('redundancy_vehicles.primary_vehicle_id'));
    }
}
