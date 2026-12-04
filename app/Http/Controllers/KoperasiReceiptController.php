<?php

namespace App\Http\Controllers;

use App\Modules\Koperasi\Models\KoperasiOrder;
use App\Modules\Koperasi\Models\KoperasiSetting;
use Illuminate\Http\Request;

class KoperasiReceiptController extends Controller
{
    /**
     * Tampilkan halaman cetak Nota / Kuitansi Koperasi Kitab (Mendukung A5 Standar & Thermal 80mm).
     */
    public function show(Request $request, string $orderNo)
    {
        $order = KoperasiOrder::query()
            ->with(['items.product', 'payments.receiver', 'handler'])
            ->where('order_no', $orderNo)
            ->firstOrFail();

        $user = auth()->user();
        // Hanya akun dengan izin transaksi/laporan penjualan koperasi (atau super-admin via Gate::before)
        // yang boleh melihat nota milik orang lain. Pemesan biasa hanya boleh melihat notanya sendiri.
        $isKoperasiAdmin = $user && $user->canAny(['create-penjualan', 'view-penjualan']);

        // Pemesan sendiri juga boleh mencetak notanya
        if (!$isKoperasiAdmin && (!$user || $order->user_id !== $user->id)) {
            abort(403, 'Anda tidak memiliki akses untuk membuka nota pesanan ini.');
        }

        $settings = KoperasiSetting::getAllSettings();
        $format = in_array($request->query('format'), ['a5', 'thermal'], true)
            ? $request->query('format')
            : 'a5';

        return view('print.koperasi-nota', [
            'order'           => $order,
            'settings'        => $settings,
            'format'          => $format,
            'isKoperasiAdmin' => $isKoperasiAdmin,
        ]);
    }
}
