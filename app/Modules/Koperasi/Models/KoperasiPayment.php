<?php

namespace App\Modules\Koperasi\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoperasiPayment extends Model
{
    use HasUuids;

    protected $table = 'koperasi_payments';

    protected $fillable = [
        'order_id',
        'payment_no',
        'amount',
        'payment_method',
        'proof_path',
        'status',
        'payment_date',
        'submitted_by',
        'received_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(KoperasiOrder::class, 'order_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
