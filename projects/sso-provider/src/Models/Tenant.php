<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'tenant_key', 'display_name', 'allowed_domains', 'allowed_ips',
        'auth_methods', 'branding', 'jwt_ttl_minutes', 'require_phone',
        'saml_config', 'is_active',
    ];

    protected $casts = [
        'allowed_domains'  => 'array',
        'allowed_ips'      => 'array',
        'auth_methods'     => 'array',
        'branding'         => 'array',
        'saml_config'      => 'array',
        'require_phone'    => 'boolean',
        'is_active'        => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AuthSession::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
