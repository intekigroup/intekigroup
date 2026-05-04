<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (self $m) {
            $m->phone_normalized = self::normalizePhone($m->phone) ?? self::normalizePhone($m->whatsapp);
        });
    }

    /** Last 9 digits of any phone string, or null if too short. */
    public static function normalizePhone(?string $s): ?string
    {
        if (! $s) return null;
        $d = preg_replace('/\D+/', '', $s) ?? '';
        return strlen($d) >= 9 ? substr($d, -9) : null;
    }

    protected $fillable = [
        'client_code', 'client_type', 'name', 'company_name',
        'phone', 'whatsapp', 'phone_normalized', 'email', 'tin', 'vrn',
        'region', 'address', 'source',
        'assigned_user_id', 'notes',
        'allow_whatsapp_marketing', 'allow_sms_marketing', 'allow_email_marketing', 'do_not_contact',
    ];

    protected $casts = [
        'allow_whatsapp_marketing' => 'boolean',
        'allow_sms_marketing'      => 'boolean',
        'allow_email_marketing'    => 'boolean',
        'do_not_contact'           => 'boolean',
    ];

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'brand_client')->withTimestamps();
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function invoices(): HasMany    { return $this->hasMany(Invoice::class); }
    public function quotations(): HasMany  { return $this->hasMany(Quotation::class); }
    public function leads(): HasMany       { return $this->hasMany(Lead::class); }
}
