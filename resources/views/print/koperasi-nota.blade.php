<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Koperasi #{{ $order->order_no }} - {{ $settings['koperasi_name'] ?? 'Koperasi Kitab' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; margin: 0; padding: 0; }
            .print-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; }
        }
        @if($format === 'thermal')
            @page { size: 80mm auto; margin: 3mm; }
        @else
            @page { size: A5 landscape; margin: 8mm; }
        @endif
    </style>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen py-6 px-3">
    {{-- Top Control Bar (Hidden when printing) --}}
    <div class="no-print max-w-3xl mx-auto mb-5 bg-slate-900 text-white rounded-2xl p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-lg">
        <div class="flex items-center gap-3">
            <a href="{{ $isKoperasiAdmin ? route('koperasi.index', ['activeTab' => 'pos_orders']) : route('koperasi.public-catalog', ['activeTab' => 'my_orders']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali</span>
            </a>
            <div>
                <div class="text-xs font-extrabold text-emerald-400">Nota / Kuitansi #{{ $order->order_no }}</div>
                <div class="text-[11px] text-slate-400">Pilih ukuran kertas lalu klik Cetak Nota</div>
            </div>
        </div>

        @php
            $rawSharePhone = preg_replace('/[^0-9]/', '', (string) ($isKoperasiAdmin ? ($order->buyer_phone ?: '') : ($settings['whatsapp_admin'] ?? '')));
            if ($rawSharePhone !== '') {
                if (str_starts_with($rawSharePhone, '0')) {
                    $rawSharePhone = '62' . substr($rawSharePhone, 1);
                } elseif (!str_starts_with($rawSharePhone, '62')) {
                    $rawSharePhone = '62' . $rawSharePhone;
                }
            }
            $notaLines = [
                "*NOTA RESMI KOPERASI KITAB*",
                "*" . ($settings['koperasi_name'] ?? 'Koperasi Kitab Pondok Pesantren Al-Fithroh') . "*",
                "",
                "• No. Nota: *#{$order->order_no}*",
                "• Tanggal: " . ($order->ordered_at ? $order->ordered_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i')) . " WIB",
                "• Pemesan: *{$order->buyer_name}*" . ($order->buyer_unit ? " ({$order->buyer_unit})" : ""),
                "",
                "*Daftar Kitab (" . $order->items->count() . " Judul / " . (int) $order->items->sum('quantity') . " Eks):*",
            ];
            foreach ($order->items as $idx => $nIt) {
                $notaLines[] = ($idx + 1) . ". {$nIt->product_name_snapshot} — *{$nIt->quantity} Eks* (Rp " . number_format((float) $nIt->subtotal, 0, ',', '.') . ")";
            }
            $notaLines[] = "";
            $notaLines[] = "• Total Tagihan: *Rp " . number_format((float) $order->grand_total, 0, ',', '.') . "*";
            $notaLines[] = "• Sudah Dibayar: *Rp " . number_format((float) $order->paid_amount, 0, ',', '.') . "*";
            $notaLines[] = "• Sisa Tagihan: *Rp " . number_format((float) $order->remaining_amount, 0, ',', '.') . "*";
            $notaLines[] = "• Status: *" . ($order->payment_status === 'paid' ? 'LUNAS' : ($order->payment_status === 'partial' ? 'CICILAN / DP' : 'BELUM BAYAR')) . "*";
            $waShareNotaUrl = 'https://wa.me/' . $rawSharePhone . '?text=' . rawurlencode(implode("\n", $notaLines));
        @endphp

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl bg-slate-800 p-1 text-xs font-bold">
                <a href="{{ route('koperasi.nota', ['orderNo' => $order->order_no, 'format' => 'a5']) }}"
                    class="px-3 py-1.5 rounded-lg transition-colors {{ $format === 'a5' ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white' }}">
                    Nota Standar (A5/A4)
                </a>
                <a href="{{ route('koperasi.nota', ['orderNo' => $order->order_no, 'format' => 'thermal']) }}"
                    class="px-3 py-1.5 rounded-lg transition-colors {{ $format === 'thermal' ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white' }}">
                    Struk Kasir (80mm)
                </a>
            </div>

            <a href="{{ $waShareNotaUrl }}" target="_blank" rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-emerald-400 text-xs font-extrabold transition-colors">
                <svg class="w-3.5 h-3.5 fill-current flex-shrink-0" viewBox="0 0 24 24">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
                <span>Kirim Nota via WA</span>
            </a>

            <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold shadow-md cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    @php
        $orderStatusLabel = match($order->order_status) {
            'pending_confirm' => 'Menunggu Konfirmasi',
            'waiting_print'   => 'Pre-Order / Menunggu Cetak',
            'ready_pickup'    => 'Siap Diambil di Koperasi',
            'completed'       => 'Sudah Diambil / Diserahkan',
            'cancelled'       => 'Dibatalkan',
            default           => $order->order_status,
        };

        $paymentStatusLabel = match($order->payment_status) {
            'paid'    => 'LUNAS',
            'partial' => 'CICILAN / DP SEBAGIAN',
            default   => 'BELUM BAYAR / TEMPO',
        };

        $buyerTypeLabel = match($order->buyer_type) {
            'santri_putra' => 'Santri Putra',
            'santri_putri' => 'Santri Putri',
            'pengurus'     => 'Pengurus / Asatidz',
            default        => 'Umum',
        };

        $verifiedPayments = $order->payments->where('status', 'verified');
    @endphp

    @if($format === 'thermal')
        {{-- ================================================================= --}}
        {{-- FORMAT 2: STRUK KASIR THERMAL 80MM                                --}}
        {{-- ================================================================= --}}
        <div class="print-sheet max-w-[310px] mx-auto bg-white p-4 rounded-xl border border-slate-200 shadow-sm font-mono text-[11px] leading-snug text-slate-900">
            <div class="text-center border-b border-dashed border-slate-400 pb-2.5 mb-2.5">
                <div class="font-extrabold text-xs uppercase">{{ $settings['koperasi_name'] ?? 'KOPERASI KITAB PONDOK' }}</div>
                <div class="text-[10px] text-slate-600 mt-0.5">{{ $settings['pickup_location'] ?? 'Kantor Koperasi Kitab' }}</div>
                @if(!empty($settings['whatsapp_admin']))
                    <div class="text-[10px] text-slate-600">WA: {{ $settings['whatsapp_admin'] }}</div>
                @endif
            </div>

            <div class="space-y-0.5 border-b border-dashed border-slate-400 pb-2.5 mb-2.5 text-[10px]">
                <div class="flex justify-between">
                    <span>No. Nota:</span>
                    <span class="font-bold">{{ $order->order_no }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Tanggal:</span>
                    <span>{{ $order->ordered_at ? $order->ordered_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Pemesan:</span>
                    <span class="font-bold text-right">{{ $order->buyer_name }}</span>
                </div>
                @if($order->buyer_unit)
                    <div class="flex justify-between">
                        <span>Unit/Kls:</span>
                        <span class="text-right">{{ $order->buyer_unit }}</span>
                    </div>
                @endif
                <div class="flex justify-between">
                    <span>Status Kitab:</span>
                    <span class="font-bold">{{ $orderStatusLabel }}</span>
                </div>
            </div>

            {{-- Items --}}
            <div class="space-y-2 border-b border-dashed border-slate-400 pb-2.5 mb-2.5">
                @foreach($order->items as $item)
                    <div>
                        <div class="font-bold">{{ $item->product_name_snapshot }}</div>
                        <div class="flex justify-between text-[10px]">
                            <span>{{ $item->quantity }} x Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span>
                            <span class="font-bold">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if($item->deficit_qty > 0)
                            <div class="text-[9px] text-slate-600 italic">* Termasuk {{ $item->deficit_qty }} Eks Pre-Order Cetak</div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Totals --}}
            <div class="space-y-1 border-b border-dashed border-slate-400 pb-2.5 mb-2.5">
                <div class="flex justify-between">
                    <span>Subtotal ({{ $order->items->sum('quantity') }} Eks):</span>
                    <span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                </div>
                @if((float) $order->discount_amount > 0)
                    <div class="flex justify-between">
                        <span>Potongan Diskon:</span>
                        <span>- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between font-extrabold text-xs pt-0.5">
                    <span>TOTAL TAGIHAN:</span>
                    <span>Rp {{ number_format((float) $order->grand_total, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Sudah Dibayar:</span>
                    <span>Rp {{ number_format((float) $order->paid_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between font-extrabold">
                    <span>Sisa Tagihan:</span>
                    <span>Rp {{ number_format((float) $order->remaining_amount, 0, ',', '.') }}</span>
                </div>
                <div class="text-center pt-1.5">
                    <span class="inline-block px-2 py-0.5 border border-slate-900 font-extrabold text-[10px]">
                        STATUS: {{ $paymentStatusLabel }}
                    </span>
                </div>
                @if($order->due_date && (float) $order->remaining_amount > 0)
                    <div class="text-center text-[10px] pt-0.5">
                        Jatuh Tempo: <strong>{{ $order->due_date->format('d/m/Y') }}</strong>
                    </div>
                @endif
            </div>

            <div class="text-center text-[10px] space-y-1">
                <p>{{ $settings['receipt_footer_note'] ?? 'Semoga ilmu yang dipelajari bermanfaat dan barokah.' }}</p>
                <p class="text-[9px] text-slate-500 pt-1">Dicetak: {{ now()->format('d/m/Y H:i') }}</p>
            </div>
        </div>
    @else
        {{-- ================================================================= --}}
        {{-- FORMAT 1: NOTA / KUITANSI STANDAR A5 / A4                         --}}
        {{-- ================================================================= --}}
        <div class="print-sheet max-w-3xl mx-auto bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm">
            {{-- Header Nota --}}
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b-2 border-slate-900 pb-4">
                <div>
                    <div class="text-[10px] font-extrabold uppercase tracking-widest text-emerald-700">
                        NOTA RESMI &amp; BUKTI TRANSAKSI KOPERASI
                    </div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-900 mt-0.5">
                        {{ $settings['koperasi_name'] ?? 'Koperasi Kitab Pondok Pesantren Al-Fithroh' }}
                    </h1>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Lokasi Layanan: {{ $settings['pickup_location'] ?? 'Kantor Koperasi Kitab' }}
                        @if(!empty($settings['whatsapp_admin']))
                            • WhatsApp: {{ $settings['whatsapp_admin'] }}
                        @endif
                    </p>
                </div>

                <div class="sm:text-right flex-shrink-0">
                    <div class="inline-block px-3 py-1 rounded-lg border-2 font-black text-xs {{ $order->payment_status === 'paid' ? 'border-emerald-600 text-emerald-700 bg-emerald-50' : ($order->payment_status === 'partial' ? 'border-amber-600 text-amber-800 bg-amber-50' : 'border-rose-600 text-rose-700 bg-rose-50') }}">
                        {{ $paymentStatusLabel }}
                    </div>
                    <div class="font-mono font-black text-sm text-slate-900 mt-1.5">
                        #{{ $order->order_no }}
                    </div>
                    <div class="text-[11px] text-slate-500">
                        Tanggal: {{ $order->ordered_at ? $order->ordered_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }} WIB
                    </div>
                </div>
            </div>

            {{-- Info Pemesan & Status --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 py-4 border-b border-slate-200 text-xs">
                <div class="space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Data Pemesan / Pembeli</div>
                    <div class="font-extrabold text-sm text-slate-900">{{ $order->buyer_name }}</div>
                    <div class="text-slate-600">
                        Kategori: <strong>{{ $buyerTypeLabel }}</strong>
                        @if($order->buyer_unit)
                            • Unit/Komplek: <strong>{{ $order->buyer_unit }}</strong>
                        @endif
                    </div>
                    @if($order->buyer_phone)
                        <div class="text-slate-600">No. WhatsApp: <strong>{{ $order->buyer_phone }}</strong></div>
                    @endif
                </div>

                <div class="space-y-1 sm:text-right">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Status Penyerahan Kitab</div>
                    <div class="font-extrabold text-sm text-slate-900">{{ $orderStatusLabel }}</div>
                    <div class="text-slate-600">
                        Sumber Transaksi: <strong>{{ $order->source === 'pos' ? 'Kasir Langsung (POS)' : 'Pemesanan Katalog Online' }}</strong>
                    </div>
                    @if($order->due_date && (float) $order->remaining_amount > 0)
                        <div class="text-rose-700 font-bold">
                            Jatuh Tempo Pelunasan: {{ $order->due_date->format('d/m/Y') }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Tabel Daftar Kitab --}}
            <div class="py-4">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b-2 border-slate-800 text-left text-[11px] uppercase tracking-wider text-slate-600">
                            <th class="py-2 pr-2 w-8">No</th>
                            <th class="py-2 px-2">Judul Kitab</th>
                            <th class="py-2 px-2 text-center">Jumlah</th>
                            <th class="py-2 px-2 text-right">Harga Satuan</th>
                            <th class="py-2 pl-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($order->items as $idx => $item)
                            <tr>
                                <td class="py-2.5 pr-2 text-slate-500 font-semibold">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-2">
                                    <div class="font-bold text-slate-900">
                                        @if($item->product?->sku)
                                            <span class="font-mono text-[10px] text-slate-500 mr-1">[{{ $item->product->sku }}]</span>
                                        @endif
                                        {{ $item->product_name_snapshot }}
                                    </div>
                                    @if($item->deficit_qty > 0)
                                        <div class="text-[10px] text-amber-700 font-semibold mt-0.5">
                                            * Alokasi: {{ max(0, $item->quantity - $item->deficit_qty) }} Eks Stok Rak + {{ $item->deficit_qty }} Eks Pre-Order Cetak
                                        </div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-2 text-center font-bold text-slate-900">
                                    {{ number_format($item->quantity) }} {{ $item->product?->unit ?? 'Eks' }}
                                </td>
                                <td class="py-2.5 px-2 text-right text-slate-700">
                                    Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 pl-2 text-right font-bold text-slate-900">
                                    Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Ringkasan Pembayaran & Riwayat Cicilan --}}
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 pt-3 border-t-2 border-slate-800 text-xs">
                <div class="sm:col-span-7 space-y-2.5">
                    @if($verifiedPayments->count() > 0)
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Riwayat Pembayaran / Cicilan Diterima
                            </div>
                            <div class="border border-slate-200 rounded-xl overflow-hidden">
                                <table class="w-full text-[11px]">
                                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="py-1.5 px-2.5 text-left">No. Kuitansi</th>
                                            <th class="py-1.5 px-2 text-left">Tanggal</th>
                                            <th class="py-1.5 px-2 text-left">Metode</th>
                                            <th class="py-1.5 px-2.5 text-right">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($verifiedPayments as $pay)
                                            <tr>
                                                <td class="py-1.5 px-2.5 font-mono font-semibold">{{ $pay->payment_no }}</td>
                                                <td class="py-1.5 px-2">{{ $pay->payment_date ? $pay->payment_date->format('d/m/Y') : '-' }}</td>
                                                <td class="py-1.5 px-2 uppercase font-semibold">{{ $pay->payment_method }}</td>
                                                <td class="py-1.5 px-2.5 text-right font-bold">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if($order->notes)
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">
                            <span class="font-bold text-slate-700">Catatan Pesanan:</span> {{ $order->notes }}
                        </div>
                    @endif

                    @if((float) $order->remaining_amount > 0 && !empty($settings['bank_account_number']))
                        <div class="p-2.5 rounded-xl bg-amber-50/70 border border-amber-200 text-[11px] text-slate-700">
                            <span class="font-bold text-amber-900">Info Pelunasan Transfer:</span>
                            {{ $settings['bank_name'] }} • No. Rek: <strong class="font-mono">{{ $settings['bank_account_number'] }}</strong>
                            (a.n. {{ $settings['bank_account_holder'] }})
                        </div>
                    @endif
                </div>

                <div class="sm:col-span-5 space-y-1.5">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal ({{ number_format($order->items->sum('quantity')) }} Eks)</span>
                        <span class="font-semibold text-slate-900">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                    </div>

                    @if((float) $order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700">
                            <span>
                                Potongan Diskon
                                @if($order->discount_note)
                                    <span class="text-[10px] text-slate-500">({{ $order->discount_note }})</span>
                                @endif
                            </span>
                            <span class="font-bold">- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="flex justify-between text-sm font-black text-slate-900 pt-1.5 border-t border-slate-200">
                        <span>Total Tagihan</span>
                        <span>Rp {{ number_format((float) $order->grand_total, 0, ',', '.') }}</span>
                    </div>

                    <div class="flex justify-between text-slate-700">
                        <span>Total Sudah Dibayar</span>
                        <span class="font-bold text-emerald-700">Rp {{ number_format((float) $order->paid_amount, 0, ',', '.') }}</span>
                    </div>

                    <div class="flex justify-between text-sm font-black pt-1.5 border-t border-slate-200 {{ (float) $order->remaining_amount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                        <span>Sisa Tagihan / Piutang</span>
                        <span>Rp {{ number_format((float) $order->remaining_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            {{-- Tanda Tangan & Catatan Kaki --}}
            <div class="grid grid-cols-2 gap-6 pt-8 mt-6 border-t border-dashed border-slate-300 text-xs text-center">
                <div>
                    <div class="text-slate-500">Penerima / Pemesan Kitab,</div>
                    <div class="h-14"></div>
                    <div class="font-bold text-slate-900 underline">( {{ $order->buyer_name }} )</div>
                </div>
                <div>
                    <div class="text-slate-500">Petugas Koperasi Kitab,</div>
                    <div class="h-14"></div>
                    <div class="font-bold text-slate-900 underline">
                        ( {{ $order->handler?->name ?? ($settings['admin_contact_name'] ?? 'Admin Koperasi') }} )
                    </div>
                </div>
            </div>

            <div class="mt-5 pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[10px] text-slate-500 italic">
                <span>"{{ $settings['receipt_footer_note'] ?? 'Semoga ilmu yang dipelajari bermanfaat dan barokah.' }}"</span>
                <span>Dicetak dari Sistem Elvith.id pada {{ now()->format('d/m/Y H:i') }} WIB</span>
            </div>
        </div>
    @endif
</body>
</html>
