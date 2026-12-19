<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'password' => 'hashed',
            'mfa_enabled' => 'boolean',
            'is_active' => 'boolean',
            'commission_rate' => 'decimal:2',
            'monthly_target' => 'decimal:2',
            'salary' => 'decimal:2',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function salesInvoices()
    {
        return $this->hasMany(Invoice::class, 'salesperson_id');
    }

    public function trialHasExpired(): bool
    {
        // Trial expiry belongs to the workspace; all staff share the same subscription.
        $end = $this->tenant_id ? $this->tenant?->trial_ends_at : $this->trial_ends_at;

        return $end !== null && $end->isPast();
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return in_array($this->role, $roles, true);
    }
}
