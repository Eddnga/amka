<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** Someone who can sign in to /admin */
class User extends Authenticatable
{
    public const ROLES = [
        'admin' => 'Admin (everything)',
        'production' => 'Production (materials, batches, products)',
        'cashier' => 'Cashier (POS, orders and designer hub)',
        'store' => 'Storekeeper (inventory and raw materials)',
        'editor' => 'Editor (shop words and pictures only)',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'active'];
    protected $hidden = ['password', 'remember_token'];
    protected $attributes = ['role' => 'admin', 'active' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    /** Admins can do everything; others only what their role allows */
    public function can_do(string ...$roles): bool
    {
        return $this->role === 'admin' || in_array($this->role, $roles, true);
    }
}
