<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class TenantScope implements Scope
{
    /**
     * Secures any Eloquent Model to only return records belonging to the authenticated user's business.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (Auth::check()) {
            $user = Auth::user();
            $businessId = $user->parent_id ?: $user->id;
            
            $builder->where($model->getTable() . '.business_id', $businessId);
        }
    }
}
