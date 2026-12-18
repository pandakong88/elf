<?php

namespace App\Modules\Keuangan\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Models\Person;
use App\Models\User;

class Bill extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'bills';

    public const PENGURUS_BILL_TYPES = ['syahriah_pengurus', 'event_pengurus'];

    protected $fillable = [
        'person_id',
        'bill_type',
        'billing_config_id',
        'reference_id',
        'parent_bill_id',
        'period_month',
        'period_year',
        'period_sub',
        'amount',
        'amount_paid',
        'status',
        'due_date',
        'managed_by_role',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'due_date' => 'date',
        'period_month' => 'integer',
        'period_year' => 'integer',
        'period_sub' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function getNotesAttribute($value): ?string
    {
        if ($this->bill_type === 'pinjaman' && !empty($value)) {
            if (str_starts_with($value, 'Dana Talangan: ')) {
                return 'Keperluan: ' . substr($value, 15);
            }
        }
        return $value;
    }

    public function getPeriodFormattedAttribute(): string
    {
        if ($this->bill_type === 'pinjaman') {
            return 'Dana Darurat Santri';
        }

        $interval = $this->config?->interval ?? '';

        if (in_array($interval, ['semester', '2x_yearly']) || in_array($this->bill_type, ['syahriah_madrasah', 'kebersihan'])) {
            $pm = (int)$this->period_month;
            $s = $this->period_sub ?: (($pm === 2 || $pm >= 7) ? 2 : 1);
            return $this->period_year ? "Semester {$s} {$this->period_year}" : "Semester {$s}";
        }

        if (in_array($interval, ['caturwulan', '3x_yearly'])) {
            $cw = $this->period_sub ?: ($this->period_month ? ($this->period_month <= 4 ? 1 : ($this->period_month <= 8 ? 2 : 3)) : 1);
            return $this->period_year ? "Caturwulan {$cw} {$this->period_year}" : "Caturwulan {$cw}";
        }

        if (in_array($interval, ['triwulan', '4x_yearly'])) {
            $tw = $this->period_sub ?: ($this->period_month ? (int)ceil($this->period_month / 3) : 1);
            return $this->period_year ? "Triwulan {$tw} {$this->period_year}" : "Triwulan {$tw}";
        }

        if (in_array($interval, ['bimulanan', '6x_yearly'])) {
            $b = $this->period_sub ?: ($this->period_month ? (int)ceil($this->period_month / 2) : 1);
            return $this->period_year ? "Dwibulanan {$b} {$this->period_year}" : "Dwibulanan {$b}";
        }

        if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
            return $this->period_year ? "Event {$this->period_year}" : 'Sekali Bayar';
        }

        if ($interval === 'yearly') {
            return $this->period_year ? "Tahunan {$this->period_year}" : 'Tahunan';
        }

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $base = ($this->period_month && isset($monthNames[$this->period_month]))
            ? $monthNames[$this->period_month] . ' ' . $this->period_year
            : ($this->period_year ? (string)$this->period_year : '-');

        if ($this->period_sub) {
            $maxSub = match($interval) {
                'biweekly', '2x_monthly' => 2,
                'trimonthly', '3x_monthly' => 3,
                'weekly', '4x_monthly' => 4,
                default => null,
            };

            if ($maxSub) {
                return $base . " (Periode {$this->period_sub}/{$maxSub})";
            }
            return $base . " (Periode {$this->period_sub})";
        }

        return $base;
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function config(): BelongsTo
    {
        return $this->belongsTo(BillingConfiguration::class, 'billing_config_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class, 'bill_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'parent_bill_id');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Bill::class, 'parent_bill_id');
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(SantriLoan::class, 'reference_id');
    }

    public function scopePengurusBills(Builder $query): Builder
    {
        return $query->whereIn('bill_type', self::PENGURUS_BILL_TYPES);
    }

    public function scopeNonPengurusBills(Builder $query): Builder
    {
        return $query->whereNotIn('bill_type', self::PENGURUS_BILL_TYPES);
    }

    public function scopeVisibleToWali(Builder $query): Builder
    {
        return $query
            ->whereNotIn('bill_type', self::PENGURUS_BILL_TYPES)
            ->where(function (Builder $q) {
                $q->whereNull('billing_config_id')
                  ->orWhereHas('config', function (Builder $cq) {
                      $cq->where('is_visible_to_wali', true);
                  });
            });
    }

    public function isPengurusBill(): bool
    {
        return in_array($this->bill_type, self::PENGURUS_BILL_TYPES, true)
            || ($this->config && $this->config->target_audience === 'pengurus');
    }

    public function recalculateStatus(): void
    {
        if ($this->installments()->exists()) {
            $totalPaid = $this->installments()->sum('amount_paid');
            $this->amount_paid = $totalPaid;
            
            $allPaid = $this->installments()->where('status', '!=', 'paid')->count() === 0;
            $anyPaidOrPartial = $this->installments()->whereIn('status', ['paid', 'partial'])->exists() || $totalPaid > 0;
            
            if ($this->status !== 'refund_requested' && $this->status !== 'refunded' && $this->status !== 'cancelled') {
                if ($allPaid) {
                    $this->status = 'paid';
                } elseif ($anyPaidOrPartial) {
                    $this->status = 'partial';
                } else {
                    $this->status = 'unpaid';
                }
            }
        } else {
            $totalPaid = $this->payments()->sum('amount_paid');
            $this->amount_paid = $totalPaid;

            if ($this->status !== 'refund_requested' && $this->status !== 'refunded' && $this->status !== 'cancelled') {
                if ($totalPaid >= $this->amount) {
                    $this->status = 'paid';
                } elseif ($totalPaid > 0) {
                    $this->status = 'partial';
                } else {
                    $this->status = 'unpaid';
                }
            }
        }

        $this->save();

        if ($this->bill_type === 'pinjaman' && $this->reference_id) {
            $loan = SantriLoan::find($this->reference_id);
            if ($loan) {
                $loan->recalculateStatus();
            }
        }

        if ($this->parent_bill_id) {
            $parent = $this->parent;
            if ($parent) {
                $parent->recalculateStatus();
            }
        }
    }
}
