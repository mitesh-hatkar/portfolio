<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $fillable = [
        'name', 'code', 'parent_partner_id', 'tier',
        'pricing_config', 'branding', 'is_active',
    ];

    protected $casts = [
        'pricing_config' => 'array',
        'branding'       => 'array',
        'is_active'      => 'boolean',
    ];

    public function parentPartner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'parent_partner_id');
    }

    public function subPartners(): HasMany
    {
        return $this->hasMany(Partner::class, 'parent_partner_id');
    }

    public function pricingRules(): HasMany
    {
        return $this->hasMany(AddonPricingRule::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Check if this partner is a sub-partner.
     */
    public function isSubPartner(): bool
    {
        return $this->parent_partner_id !== null;
    }

    /**
     * Get the effective pricing config, inheriting from parent if not overridden.
     */
    public function getEffectivePricingConfig(): array
    {
        if (!empty($this->pricing_config)) {
            return $this->pricing_config;
        }

        if ($this->parentPartner) {
            return $this->parentPartner->pricing_config ?? [];
        }

        return [];
    }
}
