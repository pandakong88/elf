<?php

namespace App\Modules\Koperasi\Models;

use App\Models\User;
use App\Modules\Core\Models\Person;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KoperasiOrder extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'koperasi_orders';

    protected $fillable = [
        'order_no',
        'source',
        'user_id',
        'person_id',
        'buyer_name',
        'buyer_type',
        'buyer_unit',
        'buyer_phone',
        'subtotal',
        'discount_amount',
        'discount_note',
        'grand_total',
        'paid_amount',
        'remaining_amount',
        'order_status',
        'payment_status',
        'stock_deducted',
        'ordered_at',
        'completed_at',
        'due_date',
        'notes',
        'handled_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal'         => 'decimal:2',
            'discount_amount'  => 'decimal:2',
            'grand_total'      => 'decimal:2',
            'paid_amount'      => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'stock_deducted'   => 'boolean',
            'ordered_at'       => 'datetime',
            'completed_at'     => 'datetime',
            'due_date'         => 'date',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(KoperasiOrderItem::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(KoperasiPayment::class, 'order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
