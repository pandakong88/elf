<?php

namespace App\Modules\Koperasi\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoperasiOrderItem extends Model
{
    use HasUuids;

    protected $table = 'koperasi_order_items';

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name_snapshot',
        'quantity',
        'deficit_qty',
        'cost_price',
        'unit_price',
        'subtotal',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity'    => 'integer',
            'deficit_qty' => 'integer',
            'cost_price'  => 'decimal:2',
            'unit_price'  => 'decimal:2',
            'subtotal'    => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(KoperasiOrder::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'product_id');
    }
}
