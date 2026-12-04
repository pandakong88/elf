<?php

namespace App\Modules\Koperasi\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class KoperasiSetting extends Model
{
    use HasUuids;

    protected $table = 'koperasi_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $row = static::where('key', $key)->first();
        return $row ? $row->value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Ambil seluruh pengaturan koperasi dengan nilai default yang ramah.
     *
     * @return array<string, string|null>
     */
    public static function getAllSettings(): array
    {
        $defaults = [
            'koperasi_name'       => 'Koperasi Kitab Pondok Pesantren Al-Fithroh',
            'whatsapp_admin'      => '6281234567890',
            'admin_contact_name'  => 'Admin Koperasi Kitab',
            'bank_name'           => 'BSI (Bank Syariah Indonesia)',
            'bank_account_number' => '',
            'bank_account_holder' => 'Koperasi Pesantren Al-Fithroh',
            'qris_image_path'     => null,
            'pickup_location'     => 'Kantor Koperasi Kitab (Komplek Putra)',
            'receipt_footer_note' => 'Semoga ilmu yang dipelajari bermanfaat dan barokah.',
        ];

        $stored = static::pluck('value', 'key')->toArray();

        return array_merge($defaults, $stored);
    }
}
