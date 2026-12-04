<?php

namespace App\Modules\Koperasi\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class KoperasiCategory extends Model
{
    use HasUuids;

    protected $table = 'koperasi_categories';

    protected $fillable = [
        'name',
        'code_prefix',
        'description',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ];
    }
}
