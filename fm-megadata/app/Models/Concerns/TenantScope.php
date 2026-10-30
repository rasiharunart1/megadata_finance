<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global scope tenant: hanya apply jika TenantContext aktif.
 * Context null (platform mode / test) = tanpa scoping.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = \App\Support\TenantContext::id();

        if ($tenantId === null) {
            return;
        }

        $builder->where($model->getQualifiedTenantColumn(), '=', $tenantId);
    }
}
