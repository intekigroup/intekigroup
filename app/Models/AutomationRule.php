<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationRule extends Model
{
    use BelongsToBrand;

    protected $fillable = [
        'brand_id', 'created_by_id', 'name', 'description',
        'trigger', 'trigger_config', 'action', 'action_config',
        'is_active', 'last_run_at', 'run_count',
    ];

    protected $casts = [
        'trigger_config' => 'array',
        'action_config'  => 'array',
        'is_active'      => 'boolean',
        'last_run_at'    => 'datetime',
        'run_count'      => 'integer',
    ];

    public const TRIGGERS = [
        'invoice.overdue'   => 'Invoice past due date',
        'task.overdue'      => 'Task past due date',
        'lead.untouched'    => 'Lead untouched for N days',
        'recurring.due'     => 'Recurring expense is due',
    ];

    public const ACTIONS = [
        'log_communication' => 'Log a communication message',
        'create_task'       => 'Create a follow-up task',
        'mark_status'       => 'Update record status',
    ];

    public function brand(): BelongsTo     { return $this->belongsTo(Brand::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by_id'); }
    public function runs(): HasMany        { return $this->hasMany(AutomationRun::class, 'rule_id'); }
}
