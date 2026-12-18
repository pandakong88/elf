<?php

namespace App\Modules\Keuangan\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Models\User;

class BillingConfiguration extends Model
{
    use HasUuids;

    protected $table = 'billing_configurations';

    protected $fillable = [
        'type',
        'label',
        'amount',
        'dormitory_id',
        'effective_from',
        'interval',
        'due_day_type',
        'due_day_value',
        'due_date_specific',
        'manager_role',
        'manager_ids',
        'target_type',
        'target_filters',
        'target_audience',
        'is_visible_to_wali',
        'exclude_active_pengurus',
        'can_be_installment',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'effective_from' => 'date',
        'due_date_specific' => 'date',
        'is_active' => 'boolean',
        'is_visible_to_wali' => 'boolean',
        'exclude_active_pengurus' => 'boolean',
        'target_filters' => 'array',
        'can_be_installment' => 'boolean',
        'manager_ids' => 'array',
        'due_day_value' => 'integer',
    ];

    public function dormitory(): BelongsTo
    {
        return $this->belongsTo(Dormitory::class, 'dormitory_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function exceptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BillingException::class, 'billing_config_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForSantri($query)
    {
        return $query->where(function ($q) {
            $q->where('target_audience', 'santri')
              ->orWhereNull('target_audience');
        });
    }

    public function scopeForPengurus($query)
    {
        return $query->where('target_audience', 'pengurus');
    }
}
