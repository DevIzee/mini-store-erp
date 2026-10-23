<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    // Catalogue global de la plateforme — pas de BelongsToTenant.
    protected $fillable = [
        'name', 'description', 'price_monthly', 'price_yearly', 'currency_code',
        'limits', 'features', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:4',
        'price_yearly' => 'decimal:4',
        'limits' => 'array',
        'features' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
