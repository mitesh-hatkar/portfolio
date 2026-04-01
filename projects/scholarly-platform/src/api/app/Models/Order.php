<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_ref', 'user_id', 'partner_id', 'service_type',
        'currency', 'base_price', 'total_price', 'discount',
        'status', 'manuscript_path', 'metadata',
    ];

    protected $casts = [
        'base_price'  => 'float',
        'total_price' => 'float',
        'discount'    => 'float',
        'metadata'    => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(OrderAddon::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function toDetailArray(): array
    {
        return [
            'order_ref'    => $this->order_ref,
            'service_type' => $this->service_type,
            'status'       => $this->status,
            'currency'     => $this->currency,
            'base_price'   => $this->base_price,
            'total_price'  => $this->total_price,
            'discount'     => $this->discount,
            'addons'       => $this->addons->map(fn ($a) => [
                'type'  => $a->addon_type,
                'tier'  => $a->addon_tier,
                'price' => $a->price,
            ])->toArray(),
            'partner'      => $this->partner?->name,
            'created_at'   => $this->created_at->toIso8601String(),
            'updated_at'   => $this->updated_at->toIso8601String(),
        ];
    }
}
