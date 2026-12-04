<?php

namespace App\Modules\Koperasi\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class KoperasiProduct extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'koperasi_products';

    protected $fillable = [
        'sku',
        'name',
        'author',
        'category',
        'description',
        'photo_path',
        'photo_path_2',
        'photo_path_3',
        'cost_price',
        'selling_price',
        'stock',
        'min_stock_alert',
        'unit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost_price'      => 'decimal:2',
            'selling_price'   => 'decimal:2',
            'stock'           => 'integer',
            'min_stock_alert' => 'integer',
            'is_active'       => 'boolean',
        ];
    }

    public static function defaultCategories(): array
    {
        if (Schema::hasTable('koperasi_categories')) {
            $cats = KoperasiCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name')
                ->toArray();

            if (!empty($cats)) {
                return $cats;
            }
        }

        return [
            'Fiqih',
            'Nahwu & Shorof',
            'Tauhid / Aqidah',
            'Akhlak & Tasawuf',
            'Hadits & Ulumul Hadits',
            'Tafsir & Ulumul Quran',
            'Tarikh / Sejarah',
            'Bahasa Arab & Lughoh',
            'Tajwid & Qiroah',
            'Kitab Umum & Buku Ajar',
        ];
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(KoperasiStockMovement::class, 'product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(KoperasiOrderItem::class, 'product_id');
    }

    /**
     * Ambil daftar seluruh foto kitab yang terisi (maksimal 3 foto).
     *
     * @return array<int, string>
     */
    public function getAllPhotosAttribute(): array
    {
        return array_values(array_filter([
            $this->photo_path,
            $this->photo_path_2,
            $this->photo_path_3,
        ]));
    }

    /**
     * Apakah stok kitab habis (<= 0)?
     */
    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    /**
     * Apakah stok kitab sedang menipis (> 0 dan <= min_stock_alert)?
     */
    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= $this->min_stock_alert;
    }

    /**
     * Status stok untuk badge UI: 'out_of_stock' | 'low_stock' | 'available'
     */
    public function getStockStatusAttribute(): string
    {
        if ($this->isOutOfStock()) {
            return 'out_of_stock';
        }
        if ($this->isLowStock()) {
            return 'low_stock';
        }
        return 'available';
    }
}
