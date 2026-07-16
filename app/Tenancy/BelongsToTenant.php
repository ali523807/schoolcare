<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (self $model): void {
            $context = app(TenantContext::class);

            if (! $context->hasTenant()) {
                throw new LogicException('Tenant-owned records cannot be created without an active tenant.');
            }

            if ($model->tenant_id !== null && (int) $model->tenant_id !== $context->id()) {
                throw new LogicException('The supplied tenant does not match the active tenant.');
            }

            $model->tenant_id = $context->id();
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
