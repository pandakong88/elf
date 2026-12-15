<?php

namespace App\Modules\Keuangan\Models;

use App\Modules\Core\Models\Person;
use App\Modules\Kepengasuhan\Models\Dormitory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingNotice extends Model
{
    use HasUuids;

    protected $table = 'billing_notices';

    protected $fillable = [
        'batch_id',
        'person_id',
        'santri_name',
        'santri_nis',
        'santri_gender',
        'dormitory_id',
        'dormitory_name',
        'room_name',
        'kelas_name',
        'guardian_name',
        'guardian_phone',
        'arrears_total',
        'upcoming_total',
        'grand_total',
        'arrears_summary',
        'upcoming_summary',
        'source_bill_ids',
        'source_event_item_ids',
        'source_loan_ids',
        'payment_info',
        'print_count',
        'last_printed_at',
        'wa_sent_at',
    ];

    protected $casts = [
        'arrears_total'         => 'decimal:2',
        'upcoming_total'        => 'decimal:2',
        'grand_total'           => 'decimal:2',
        'arrears_summary'       => 'array',
        'upcoming_summary'      => 'array',
        'source_bill_ids'       => 'array',
        'source_event_item_ids' => 'array',
        'source_loan_ids'       => 'array',
        'payment_info'          => 'array',
        'print_count'           => 'integer',
        'last_printed_at'       => 'datetime',
        'wa_sent_at'            => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(BillingNoticeBatch::class, 'batch_id');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function dormitory(): BelongsTo
    {
        return $this->belongsTo(Dormitory::class, 'dormitory_id');
    }

    public function getLocationLabelAttribute(): string
    {
        $parts = array_filter([$this->dormitory_name, $this->room_name]);
        return !empty($parts) ? implode(' — ', $parts) : '—';
    }
}
