<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InviteProPackage extends Model
{
    protected $table = 'invitepro_packages';

    protected $fillable = [
        'name', 'description', 'guest_limit',
        'whatsapp_included', 'sms_included',
        'card_design_included', 'qr_scanning', 'phone_followup', 'map_sharing',
        'price', 'extra_guest_price', 'is_active',
    ];

    protected $casts = [
        'card_design_included' => 'boolean',
        'qr_scanning'          => 'boolean',
        'phone_followup'       => 'boolean',
        'map_sharing'          => 'boolean',
        'is_active'            => 'boolean',
        'price'                => 'decimal:2',
        'extra_guest_price'    => 'decimal:2',
    ];
}
