<?php

namespace App\Modules\Keuangan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillingNoticeBatch extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'billing_notice_batches';

    protected $fillable = [
        'title',
        'letter_number',
        'letter_date',
        'due_date',
        'subject',
        'target_period_month',
        'target_period_year',
        'cutoff_month',
        'cutoff_year',
        'cutoff_at',
        'gender_scope',
        'included_config_ids',
        'include_event_bills',
        'include_majek',
        'include_loans',
        'include_unconfigured_bills',
        'institution_name',
        'institution_subtitle',
        'institution_address',
        'opening_text',
        'closing_text',
        'payment_notes',
        'table_note',
        'show_payment_box',
        'show_qr_code',
        'show_cutoff_note',
        'signatory_city',
        'signatory_title',
        'signatory_name',
        'secondary_signatory_title',
        'secondary_signatory_name',
        'primary_signature_path',
        'secondary_signature_path',
        'total_recipients',
        'total_arrears_amount',
        'total_upcoming_amount',
        'total_grand_amount',
        'created_by',
    ];

    protected $casts = [
        'letter_date'                => 'date',
        'due_date'                   => 'date',
        'cutoff_at'                  => 'datetime',
        'target_period_month'        => 'integer',
        'target_period_year'         => 'integer',
        'cutoff_month'               => 'integer',
        'cutoff_year'                => 'integer',
        'included_config_ids'        => 'array',
        'include_event_bills'        => 'boolean',
        'include_majek'              => 'boolean',
        'include_loans'              => 'boolean',
        'include_unconfigured_bills' => 'boolean',
        'show_payment_box'           => 'boolean',
        'show_qr_code'               => 'boolean',
        'show_cutoff_note'           => 'boolean',
        'total_recipients'           => 'integer',
        'total_arrears_amount'       => 'decimal:2',
        'total_upcoming_amount'      => 'decimal:2',
        'total_grand_amount'         => 'decimal:2',
        'deleted_at'                 => 'datetime',
    ];

    public function notices(): HasMany
    {
        return $this->hasMany(BillingNotice::class, 'batch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTargetPeriodLabelAttribute(): string
    {
        return self::monthName($this->target_period_month) . ' ' . $this->target_period_year;
    }

    public function getCutoffPeriodLabelAttribute(): string
    {
        return self::monthName($this->cutoff_month) . ' ' . $this->cutoff_year;
    }

    public static function monthName(int $month): string
    {
        return match ($month) {
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
            default => '-',
        };
    }
}
