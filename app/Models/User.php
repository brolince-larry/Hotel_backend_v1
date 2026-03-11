<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /* Roles */
    const ROLE_SUPERADMIN = 'superadmin';
    const ROLE_ADMIN      = 'admin';
    const ROLE_CASHIER    = 'cashier';
    const ROLE_WORKER     = 'worker';

    /* Worker Sectors */
    const SECTOR_KITCHEN = 'kitchen';
    const SECTOR_BAR     = 'bar';
    const SECTOR_SERVICE = 'service';
    const SECTOR_STORE   = 'store';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'sector',
        'created_by',
        'phone',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function handledOrders()
    {
        return $this->hasMany(Order::class, 'handled_by');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'processed_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeSuperAdmins($query)
    {
        return $query->where('role', self::ROLE_SUPERADMIN);
    }

    public function scopeAdmins($query)
    {
        return $query->where('role', self::ROLE_ADMIN);
    }

    public function scopeCashiers($query)
    {
        return $query->where('role', self::ROLE_CASHIER);
    }

    public function scopeWorkers($query)
    {
        return $query->where('role', self::ROLE_WORKER);
    }

    public function scopeKitchenWorkers($query)
    {
        return $query->where('sector', self::SECTOR_KITCHEN);
    }
}

