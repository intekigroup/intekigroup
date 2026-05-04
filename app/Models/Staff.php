<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'staff';

    protected $fillable = [
        'staff_code', 'user_id', 'department_id', 'supervisor_id',
        'full_name', 'gender', 'date_of_birth', 'phone', 'whatsapp', 'email',
        'address', 'region', 'emergency_contact_name', 'emergency_contact_phone',
        'position', 'employment_type', 'work_mode',
        'joining_date', 'contract_start', 'contract_end',
        'salary_type', 'basic_salary', 'daily_rate', 'hourly_rate',
        'commission_eligible', 'overtime_eligible',
        'payment_method', 'bank_name', 'bank_account', 'mobile_money_number',
        'status',
    ];

    protected $casts = [
        'date_of_birth'        => 'date',
        'joining_date'         => 'date',
        'contract_start'       => 'date',
        'contract_end'         => 'date',
        'commission_eligible'  => 'boolean',
        'overtime_eligible'    => 'boolean',
        'basic_salary'         => 'decimal:2',
        'daily_rate'           => 'decimal:2',
        'hourly_rate'          => 'decimal:2',
    ];

    public function user(): BelongsTo       { return $this->belongsTo(User::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function supervisor(): BelongsTo { return $this->belongsTo(self::class, 'supervisor_id'); }

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'brand_staff')->withPivot('is_primary')->withTimestamps();
    }
}
