<?php

namespace App\Modules\Koperasi\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoperasiStockMovement extends Model
{
    use HasUuids;

    protected $table = 'koperasi_stock_movements';

    protected $fillable = [
        'product_id',
        'movement_code',
        'type',
        'quantity',
        'stock_before',
        'stock_after',
        'unit_cost',
        'total_cost',
        'reference_order_id',
        'movement_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity'      => 'integer',
            'stock_before'  => 'integer',
            'stock_after'   => 'integer',
            'unit_cost'     => 'decimal:2',
            'total_cost'    => 'decimal:2',
            'movement_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'product_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(KoperasiOrder::class, 'reference_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
