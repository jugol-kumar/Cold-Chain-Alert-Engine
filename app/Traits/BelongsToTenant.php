<?php

namespace App\Traits;

use App\Contexts\TenantContext;
use App\Models\Tenant;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Model $model) {
            $tenantId = app(TenantContext::class)->id();

            if ($model->tenant_id !== null && (int)$model->tenant_id !== $tenantId) {
                throw new \LogicException('Tenant mismatch while creating a record.');
            }

            $model->tenant_id = $tenantId;
        });

        static::updating(function (Model $model) {
            if ($model->isDirty('tenant_id')) {
                throw new \LogicException('tenant_id cannot be changed.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
