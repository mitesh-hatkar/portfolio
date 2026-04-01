<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'user_id', 'action', 'ip_address', 'metadata', 'created_at',
    ];

    protected $casts = [
        'metadata'   => 'array',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an audit event (append-only — no updates or deletes).
     */
    public static function record(
        Tenant $tenant,
        ?User $user,
        string $action,
        string $ipAddress,
        array $metadata = [],
    ): self {
        return self::create([
            'tenant_id'  => $tenant->id,
            'user_id'    => $user?->id,
            'action'     => $action,
            'ip_address' => $ipAddress,
            'metadata'   => $metadata,
            'created_at' => now(),
        ]);
    }
}
