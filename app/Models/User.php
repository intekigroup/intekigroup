<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'avatar_path',
        'default_brand_id',
        'status',
        'can_login',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'can_login'         => 'boolean',
            'password'          => 'hashed',
        ];
    }

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'brand_user')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function defaultBrand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'default_brand_id');
    }

    public function staff(): HasOne
    {
        return $this->hasOne(Staff::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));
        $a = mb_substr($parts[0] ?? '', 0, 1);
        $b = mb_substr($parts[count($parts) - 1] ?? '', 0, 1);
        return strtoupper($a . ($a !== $b ? $b : ''));
    }

    public function landingRoute(): string
    {
        $map = [
            'Super Admin'          => 'dashboard',
            'CEO'                  => 'dashboard',
            'Accountant'           => 'invoices.index',
            'HR Manager'           => 'hrm.index',
            'Sales Officer'        => 'leads.index',
            'Designer'             => 'activities.index',
            'Printing Manager'     => 'printing.index',
            'Printing Staff'       => 'printing.index',
            'Installer'            => 'printing.index',
            'InvitePro Operator'   => 'invitepro.index',
            'Subscription Manager' => 'subscriptions.index',
            'Video Editor'         => 'timeless.index',
            'WhatsApp Admin'       => 'automation.index',
        ];

        foreach ($this->getRoleNames() as $role) {
            if (isset($map[$role]) && \Illuminate\Support\Facades\Route::has($map[$role])) {
                return $map[$role];
            }
        }

        return 'dashboard';
    }
}
