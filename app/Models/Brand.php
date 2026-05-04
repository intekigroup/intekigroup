<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'legal_name', 'type', 'color', 'logo_path',
        'phone', 'email', 'website', 'tin', 'vrn', 'address',
        'bank_accounts', 'mobile_money',
        'whatsapp_sender', 'sms_sender',
        'invoice_prefix', 'proforma_prefix', 'receipt_prefix',
        'default_terms', 'payment_instructions',
        'is_active', 'sort_order',
    ];

    protected $casts = [
        'bank_accounts' => 'array',
        'mobile_money'  => 'array',
        'is_active'     => 'boolean',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'brand_user')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'brand_staff')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'brand_client')->withTimestamps();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
