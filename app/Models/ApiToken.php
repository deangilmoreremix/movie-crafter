<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiToken extends Model
{
    protected $fillable = [
        'token',
        'name',
        'tenant_id',
        'rate_limit',
        'last_used_at',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
    ];

    public static function generate(string $name = null, string $tenantId = null, int $rateLimit = 100): self
    {
        return self::create([
            'token' => 'sk_' . bin2hex(random_bytes(32)),
            'name' => $name,
            'tenant_id' => $tenantId,
            'rate_limit' => $rateLimit,
        ]);
    }
}
