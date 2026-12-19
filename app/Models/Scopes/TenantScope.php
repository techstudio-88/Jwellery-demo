<?php

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = TenantContext::id();
        $column = $model->qualifyColumn('tenant_id');

        if ($tenantId !== null) {
            $builder->where($column, $tenantId);

            return;
        }

        // Guests only ever see platform-level settings (e.g. landing page branding),
        // never another client's settings.
        if ($model->getTable() === 'settings') {
            $builder->whereNull($column);
        }
    }
}