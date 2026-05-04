<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PrintingJob extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected $table = 'printing_jobs';

    protected $fillable = [
        'number', 'brand_id', 'client_id', 'service_id',
        'designer_id', 'production_staff_id', 'installer_id',
        'title', 'service_type', 'quantity', 'size', 'material',
        'deadline', 'priority',
        'fulfillment', 'outsourced_supplier_id', 'outsourced_cost',
        'outsourced_invoice_ref', 'outsourced_expense_id',
        'design_required', 'installation_required', 'delivery_required', 'location',
        'material_cost', 'labour_cost', 'transport_cost', 'design_cost',
        'installation_cost', 'other_cost', 'total_cost',
        'selling_price', 'expected_profit',
        'notes', 'status',
    ];

    protected $casts = [
        'deadline'              => 'datetime',
        'outsourced_cost'       => 'decimal:2',
        'design_required'       => 'boolean',
        'installation_required' => 'boolean',
        'delivery_required'     => 'boolean',
        'quantity'              => 'decimal:2',
        'material_cost'         => 'decimal:2',
        'labour_cost'           => 'decimal:2',
        'transport_cost'        => 'decimal:2',
        'design_cost'           => 'decimal:2',
        'installation_cost'     => 'decimal:2',
        'other_cost'            => 'decimal:2',
        'total_cost'            => 'decimal:2',
        'selling_price'         => 'decimal:2',
        'expected_profit'       => 'decimal:2',
    ];

    public function brand(): BelongsTo            { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo           { return $this->belongsTo(Client::class); }
    public function service(): BelongsTo          { return $this->belongsTo(Service::class); }
    public function designer(): BelongsTo         { return $this->belongsTo(Staff::class, 'designer_id'); }
    public function productionStaff(): BelongsTo  { return $this->belongsTo(Staff::class, 'production_staff_id'); }
    public function installer(): BelongsTo        { return $this->belongsTo(Staff::class, 'installer_id'); }
    public function materials(): HasMany          { return $this->hasMany(PrintingJobMaterial::class, 'printing_job_id'); }
    public function outsourcedSupplier(): BelongsTo { return $this->belongsTo(Supplier::class, 'outsourced_supplier_id'); }
    public function outsourcedExpense(): BelongsTo  { return $this->belongsTo(Expense::class, 'outsourced_expense_id'); }

    public function isOutsourced(): bool { return $this->fulfillment === 'outsourced'; }
}
