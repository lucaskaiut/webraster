<?php

namespace App\Modules\Client\Models\Scopes;

use App\Modules\Client\Models\Client;
use App\Modules\Client\Support\Facades\ClientContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ClientScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! ClientContext::isResolved()) {
            return;
        }

        // Restrições extras do model para usuários do portal (ex.: ocultar
        // redundâncias, que são exclusivas do monitoramento).
        if (method_exists($model, 'constrainClientScope')) {
            $model->constrainClientScope($builder);
        }

        $column = method_exists($model, 'clientScopeColumn')
            ? $model->clientScopeColumn()
            : 'client_id';

        if (method_exists($model, 'clientScopeIncludesShared') && $model->clientScopeIncludesShared()) {
            $clientId = ClientContext::clientId();

            $builder->where(function (Builder $query) use ($model, $column, $clientId): void {
                $query->where($model->qualifyColumn($column), $clientId)
                    ->orWhereHas(
                        'shares',
                        fn (Builder $share) => $share->where('client_id', $clientId),
                    );
            });

            return;
        }

        $builder->where(
            $model->qualifyColumn($column),
            ClientContext::clientId(),
        );
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('withoutClientScope', function (Builder $builder): Builder {
            return $builder->withoutGlobalScope($this);
        });

        $builder->macro('forClient', function (Builder $builder, Client|int $client): Builder {
            $model = $builder->getModel();
            $column = method_exists($model, 'clientScopeColumn')
                ? $model->clientScopeColumn()
                : 'client_id';

            return $builder
                ->withoutGlobalScope($this)
                ->where(
                    $model->qualifyColumn($column),
                    $client instanceof Client ? $client->getKey() : $client,
                );
        });
    }
}
