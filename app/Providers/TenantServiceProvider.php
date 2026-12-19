<?php

namespace App\Providers;

use App\Models\Scopes\TenantScope;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Makes the whole app multi-tenant WITHOUT editing the 48 model files:
 *  - every model whose table has tenant_id gets the TenantScope when it boots
 *  - every new row gets tenant_id of the current tenant automatically
 */
class TenantServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen('eloquent.booting: *', function (string $event, array $payload): void {
            $model = $payload[0] ?? null;

            if ($model instanceof Model && TenantContext::appliesTo($model)) {
                $model::addGlobalScope(new TenantScope());
            }
        });

        Event::listen('eloquent.creating: *', function (string $event, array $payload): void {
            $model = $payload[0] ?? null;

            if (! $model instanceof Model || ! TenantContext::appliesTo($model) || ! empty($model->tenant_id)) {
                return;
            }

            $tenantId = TenantContext::id();
            if ($tenantId) {
                $model->tenant_id = $tenantId;
            }
        });
    }
}