<?php

namespace App\Modules\Core\Models;

use Database\Factories\PermissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    // Pas de BelongsToTenant — system-wide, seedée, immuable par les tenants.
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'name', 'permission_group',
    ];

    /**
     * Factory explicite : les modèles vivent sous App\Modules, hors convention Laravel.
     */
    protected static function newFactory(): PermissionFactory
    {
        return PermissionFactory::new();
    }

    // ─── Relations ────────────────────────────────────────────────────────────

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions');
    }
}
