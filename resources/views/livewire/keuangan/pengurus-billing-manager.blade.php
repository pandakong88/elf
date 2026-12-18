<div x-data="{ showTop: false }"
     x-on:scroll.window="showTop = window.scrollY > 280"
     class="space-y-4 sm:space-y-6 pb-28 sm:pb-12">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white dark:bg-slate-900 p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-cyan-50 dark:bg-cyan-950/50 text-cyan-700 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-500"></span>
                    Internal • Tersembunyi dari Portal Wali
                </span>
                @if($userGenderScope)
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $userGenderScope === 'L' ? 'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/50 dark:text-blue-300' : 'bg-pink-50 text-pink-700 border border-pink-200 dark:bg-pink-950/50 dark:text-pink-300' }}">
                        {{ $userGenderScope === 'L' ? 'Unit Putra' : 'Unit Putri' }}
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Putra &amp; Putri
                    </span>
                @endif
                @if(!$canManage)
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300">
                        Lihat Saja
                    </span>
                @endif
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">Syahriah Pengurus</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Kelola pengurus wajib syahriah, tarif Putra/Putri, generate rentang bulan, dan kasir pembayaran internal.</p>
        </div>

        @if($canManage)
            <div class="grid grid-cols-2 sm:flex items-center gap-2 shrink-0">
                <button type="button"
                        wire:click="setTab('pengurus')"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl sm:rounded-2xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs sm:text-sm transition-all">
                    <span>Kurasi Akun</span>
                </button>
                <button type="button"
                        wire:click="openManualPengurusModal"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl sm:rounded-2xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs sm:text-sm shadow-sm shadow-cyan-600/20 active:scale-95 transition-all">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                    <span>Tambah Pengurus</span>
                </button>
            </div>
        @endif
    </div>

    {{-- KPI Summary (2x2 rapi di HP, 4 kolom di desktop) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider block">Pengurus Aktif</span>
            <div class="mt-1 flex items-baseline gap-1.5">
                <span class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tabular-nums">{{ number_format($totalActivePengurus) }}</span>
                <span class="text-[11px] font-semibold text-slate-500">org</span>
            </div>
            <span class="text-[11px] text-slate-500 block mt-1 leading-tight">{{ max(0, $totalActivePengurus - $totalWaivedPengurus) }} wajib • {{ $totalWaivedPengurus }} bebas</span>
        </div>

        <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider block">Belum Lunas</span>
            <div class="mt-1">
                <span class="text-base sm:text-2xl font-black text-rose-600 dark:text-rose-400 tracking-tight tabular-nums break-words">Rp {{ number_format($unpaidPengurusAmount, 0, ',', '.') }}</span>
            </div>
            <span class="text-[11px] text-slate-500 block mt-1">{{ number_format($unpaidPengurusCount) }} lembar tagihan</span>
        </div>

        <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider block">Masuk Bulan Ini</span>
            <div class="mt-1">
                <span class="text-base sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight tabular-nums break-words">Rp {{ number_format($paidThisMonthAmount, 0, ',', '.') }}</span>
            </div>
            <span class="text-[11px] text-slate-500 block mt-1">Sinkron Settlement</span>
        </div>

        <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider block">Tarif / Bulan</span>
            <div class="mt-1.5 space-y-1 text-[11px] sm:text-sm font-bold tabular-nums">
                @if(!$userGenderScope || $userGenderScope === 'L')
                    <div class="flex items-center justify-between gap-1 text-blue-600 dark:text-blue-400">
                        <span>Putra</span>
                        <span>Rp {{ number_format((float)$tariffAmountPutra, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if(!$userGenderScope || $userGenderScope === 'P')
                    <div class="flex items-center justify-between gap-1 text-pink-600 dark:text-pink-400">
                        <span>Putri</span>
                        <span>Rp {{ number_format((float)$tariffAmountPutri, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Navigation Tabs (6 tab: Grid 3x2 rapi di HP, 1 baris di desktop) --}}
    <div class="grid grid-cols-3 lg:inline-flex gap-1.5 bg-white dark:bg-slate-900 p-1.5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
        <button type="button" wire:click="setTab('kolektif')"
                class="px-2 sm:px-3.5 py-2.5 rounded-xl text-[11px] sm:text-xs xl:text-sm font-bold transition-all text-center leading-tight {{ $activeTab === 'kolektif' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Kolektif Syahriah
        </button>
        <button type="button" wire:click="setTab('event')"
                class="px-2 sm:px-3.5 py-2.5 rounded-xl text-[11px] sm:text-xs xl:text-sm font-bold transition-all text-center leading-tight {{ $activeTab === 'event' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Kolektif Event
        </button>
        <button type="button" wire:click="setTab('kasir')"
                class="px-2 sm:px-3.5 py-2.5 rounded-xl text-[11px] sm:text-xs xl:text-sm font-bold transition-all text-center leading-tight {{ $activeTab === 'kasir' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Kasir
        </button>
        <button type="button" wire:click="setTab('generate')"
                class="px-2 sm:px-3.5 py-2.5 rounded-xl text-[11px] sm:text-xs xl:text-sm font-bold transition-all text-center leading-tight {{ $activeTab === 'generate' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Config Syahriah
        </button>
        <button type="button" wire:click="setTab('config_event')"
                class="px-2 sm:px-3.5 py-2.5 rounded-xl text-[11px] sm:text-xs xl:text-sm font-bold transition-all text-center leading-tight {{ $activeTab === 'config_event' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Config Event
        </button>
        <button type="button" wire:click="setTab('pengurus')"
                class="px-2 sm:px-3.5 py-2.5 rounded-xl text-[11px] sm:text-xs xl:text-sm font-bold transition-all text-center leading-tight {{ $activeTab === 'pengurus' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Data Pengurus
        </button>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 0: LEMBAR KOLEKTIF 12 BULAN (WAJIB URUT FIFO)                     --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'kolektif')
        <div class="space-y-4">
            {{-- Banner Hasil Setoran Kolektif --}}
            @if($kolektifLastResult)
                <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-extrabold text-emerald-700 dark:text-emerald-300 uppercase">Setoran Kolektif Berhasil Dicatat ({{ $kolektifLastResult['method'] }})</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">
                                {{ $kolektifLastResult['count_bills'] }} bulan dari {{ $kolektifLastResult['count_persons'] }} pengurus — Total Rp {{ number_format($kolektifLastResult['total_amount'], 0, ',', '.') }}
                            </div>
                        </div>
                        <button type="button" wire:click="$set('kolektifLastResult', null)" class="text-emerald-700/70 hover:text-emerald-900 text-xs font-bold">✕</button>
                    </div>
                    @if(!empty($kolektifLastResult['receipts']))
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @foreach(array_slice($kolektifLastResult['receipts'], 0, 8) as $rc)
                                <a href="{{ route('bukti-bayar.kuitansi', $rc['receipt_no']) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800 text-[11px] font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100">
                                    <span>{{ $rc['person_name'] }} ({{ $rc['count'] }} bln)</span>
                                    <span class="text-emerald-500">↗</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- Toolbar Lembar Kolektif --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-3.5">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        {{-- Year Stepper --}}
                        <div class="inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 p-0.5">
                            <button type="button" wire:click="decrementKolektifYear"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800">◀</button>
                            <span class="px-3 text-sm font-black text-slate-900 dark:text-white">{{ $kolektifYear }}</span>
                            <button type="button" wire:click="incrementKolektifYear"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800">▶</button>
                        </div>

                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                            Wajib Urut (FIFO)
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:flex items-center gap-2">
                        <input type="text" wire:model.live.debounce.300ms="kolektifSearch" placeholder="Cari pengurus..."
                               class="col-span-2 sm:w-52 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs">
                        @if(!$userGenderScope)
                            <select wire:model.live="kolektifGenderFilter" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                                <option value="">Semua Unit</option>
                                <option value="L">Putra (L)</option>
                                <option value="P">Putri (P)</option>
                            </select>
                        @endif
                        @if($canManage)
                            <select wire:model="kolektifPayMethod" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                                <option value="cash">Tunai</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        @endif
                        <a href="{{ route('print.checklist-pengurus-bulanan', ['year' => $kolektifYear, 'gender' => $userGenderScope ?: $kolektifGenderFilter]) }}"
                           target="_blank"
                           class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white text-xs font-bold shadow-xs transition-all">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Cetak Kertas</span>
                        </a>
                    </div>
                </div>

                {{-- Legenda Ringkas --}}
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-[11px] text-slate-500 pt-1 border-t border-slate-100 dark:border-slate-800">
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Lunas</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-cyan-500"></span> Dicentang</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm border border-rose-300 bg-rose-50"></span> Belum Lunas</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-indigo-400"></span> Bebas</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-slate-200 dark:bg-slate-700"></span> Belum Generate</span>
                    <span class="text-slate-400 hidden sm:inline">• Ketuk bulan mana saja untuk otomatis mencentang urut dari bulan terlama.</span>
                </div>
            </div>

            {{-- MOBILE VIEW (< lg): Kartu per Pengurus dengan Grid 4x3 Tombol Bulan --}}
            <div class="lg:hidden space-y-3">
                @forelse($kolektifPersons as $p)
                    @php
                        $priorYear  = $kolektifPriorYearMap[$p->id] ?? null;
                        $isWaived   = in_array($p->id, $waivedPersonIds, true);
                        $evReminder = $kolektifEventUnpaidMap[$p->id] ?? null;
                    @endphp
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-3 shadow-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $p->name }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $p->gender === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }}">{{ $p->gender }}</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    @if($priorYear)
                                        <button type="button" wire:click="jumpKolektifYear({{ $priorYear }})"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800 text-[10px] font-bold">
                                            ⚠️ Tunggakan {{ $priorYear }} • Buka {{ $priorYear }} →
                                        </button>
                                    @elseif($isWaived)
                                        <span class="inline-block px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-bold">Bebas Syahriah</span>
                                    @endif

                                    @if($evReminder)
                                        <button type="button" wire:click="openKasirForPerson('{{ $p->id }}')"
                                                title="Buka Kasir Detail untuk bayar bulanan & event sekaligus"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold">
                                            <span>●</span>
                                            <span>{{ $evReminder['count'] > 1 ? $evReminder['count'] . ' Event' : \Illuminate\Support\Str::limit($evReminder['first_label'], 18) }} • Rp {{ number_format($evReminder['total'], 0, ',', '.') }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-4 gap-1.5">
                            @for($m = 1; $m <= 12; $m++)
                                @php
                                    $b = $kolektifBillsMap[$p->id][$m] ?? null;
                                    $isPaid     = $b && $b->status === 'paid';
                                    $isExempt   = $b && $b->status === 'exempt';
                                    $isUnpaid   = $b && in_array($b->status, ['unpaid', 'partial'], true);
                                    $isSelected = $b && in_array((string)$b->id, $kolektifSelectedBillIds, true);
                                    $rem        = $b ? max(0, (float)$b->amount - (float)$b->amount_paid) : 0;
                                @endphp

                                @if($isPaid)
                                    @if($canManage)
                                        <button type="button" wire:click="openManageBillModal('{{ $b->id }}')"
                                                title="Lunas — ketuk untuk lihat kuitansi, edit, atau batalkan (void)"
                                                class="py-2 px-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 hover:border-emerald-400 text-center transition-all active:scale-95">
                                            <div class="text-[11px] font-extrabold text-emerald-700 dark:text-emerald-300">{{ $shortMonths[$m] }}</div>
                                            <div class="text-[10px] font-bold text-emerald-600">✓ Lunas</div>
                                        </button>
                                    @else
                                        <div class="py-2 px-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-center">
                                            <div class="text-[11px] font-extrabold text-emerald-700 dark:text-emerald-300">{{ $shortMonths[$m] }}</div>
                                            <div class="text-[10px] font-bold text-emerald-600">✓ Lunas</div>
                                        </div>
                                    @endif
                                @elseif($isExempt)
                                    @if($canManage)
                                        <button type="button" wire:click="openManageBillModal('{{ $b->id }}')"
                                                title="Bebas Syahriah — ketuk untuk edit atau hapus"
                                                class="py-2 px-1 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 hover:border-indigo-400 text-center transition-all active:scale-95">
                                            <div class="text-[11px] font-extrabold text-indigo-700 dark:text-indigo-300">{{ $shortMonths[$m] }}</div>
                                            <div class="text-[10px] font-bold text-indigo-500">Bebas</div>
                                        </button>
                                    @else
                                        <div class="py-2 px-1 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 text-center">
                                            <div class="text-[11px] font-extrabold text-indigo-700 dark:text-indigo-300">{{ $shortMonths[$m] }}</div>
                                            <div class="text-[10px] font-bold text-indigo-500">Bebas</div>
                                        </div>
                                    @endif
                                @elseif($isUnpaid)
                                    <button type="button"
                                            @if($canManage) wire:click="toggleKolektifBill('{{ $b->id }}')" @endif
                                            @disabled(!$canManage)
                                            class="py-2 px-1 rounded-xl border text-center transition-all active:scale-95 {{ $isSelected ? 'bg-cyan-600 border-cyan-600 text-white shadow-sm ring-2 ring-cyan-300 dark:ring-cyan-800' : ($priorYear ? 'bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800 text-slate-400 opacity-60' : 'bg-rose-50/60 dark:bg-rose-950/20 border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 hover:border-cyan-400') }}">
                                        <div class="text-[11px] font-extrabold">{{ $shortMonths[$m] }}</div>
                                        <div class="text-[10px] font-bold">
                                            @if($isSelected)
                                                ✓ Pilih
                                            @else
                                                {{ $rem >= 1000 ? round($rem / 1000) . 'rb' : number_format($rem, 0) }}
                                            @endif
                                        </div>
                                    </button>
                                @else
                                    <div class="py-2 px-1 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-center text-slate-300 dark:text-slate-700">
                                        <div class="text-[11px] font-bold">{{ $shortMonths[$m] }}</div>
                                        <div class="text-[10px]">—</div>
                                    </div>
                                @endif
                            @endfor
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-sm text-slate-500">
                        Belum ada pengurus aktif pada filter ini.
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP VIEW (lg+): Matriks 12 Kolom (Jan–Des) --}}
            <div class="hidden lg:block bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-50 dark:bg-slate-950/80 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="py-3 px-4 font-extrabold text-slate-600 dark:text-slate-300 uppercase tracking-wider min-w-[210px] sticky left-0 z-10 bg-slate-50 dark:bg-slate-950">
                                    Pengurus
                                </th>
                                @for($m = 1; $m <= 12; $m++)
                                    @php
                                        $mStat = $kolektifMonthStats[$m] ?? ['unpaid' => 0, 'selected' => 0];
                                        $colAllSelected = $mStat['unpaid'] > 0 && $mStat['selected'] === $mStat['unpaid'];
                                    @endphp
                                    <th class="py-2.5 px-1 text-center min-w-[66px]">
                                        @if($canManage && $mStat['unpaid'] > 0)
                                            <button type="button" wire:click="toggleKolektifMonthColumn({{ $m }})"
                                                    title="Klik untuk centang/lepas semua pengurus hingga bulan {{ $months[$m] }} (FIFO)"
                                                    class="w-full py-1 px-1.5 rounded-lg font-extrabold uppercase transition-all {{ $colAllSelected ? 'bg-cyan-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-cyan-50 dark:hover:bg-cyan-950/40 hover:text-cyan-700' }}">
                                                <div>{{ $shortMonths[$m] }}</div>
                                                <div class="text-[9px] font-semibold opacity-75">{{ $mStat['selected'] }}/{{ $mStat['unpaid'] }}</div>
                                            </button>
                                        @else
                                            <div class="font-extrabold uppercase text-slate-500">{{ $shortMonths[$m] }}</div>
                                        @endif
                                    </th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($kolektifPersons as $p)
                                @php
                                    $priorYear  = $kolektifPriorYearMap[$p->id] ?? null;
                                    $isWaived   = in_array($p->id, $waivedPersonIds, true);
                                    $evReminder = $kolektifEventUnpaidMap[$p->id] ?? null;
                                @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                    <td class="py-2.5 px-4 sticky left-0 z-10 bg-white dark:bg-slate-900 border-r border-slate-100 dark:border-slate-800">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-slate-900 dark:text-white truncate max-w-[165px]" title="{{ $p->name }}">{{ $p->name }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 {{ $p->gender === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }}">{{ $p->gender }}</span>
                                        </div>
                                        @if($priorYear)
                                            <button type="button" wire:click="jumpKolektifYear({{ $priorYear }})"
                                                    class="mt-0.5 block text-[10px] font-bold text-amber-600 hover:underline">
                                                ⚠️ Tunggakan {{ $priorYear }} →
                                            </button>
                                        @elseif($isWaived)
                                            <span class="block text-[10px] font-semibold text-indigo-600">Bebas Syahriah</span>
                                        @endif
                                        @if($evReminder)
                                            <button type="button" wire:click="openKasirForPerson('{{ $p->id }}')"
                                                    title="Klik untuk membuka Kasir Detail & bayar event ini"
                                                    class="mt-0.5 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[9.5px] font-bold">
                                                <span>●</span>
                                                <span class="truncate max-w-[155px]">{{ $evReminder['count'] > 1 ? $evReminder['count'] . ' Event' : \Illuminate\Support\Str::limit($evReminder['first_label'], 16) }} • Rp {{ number_format($evReminder['total'], 0, ',', '.') }}</span>
                                            </button>
                                        @endif
                                    </td>
                                    @for($m = 1; $m <= 12; $m++)
                                        @php
                                            $b = $kolektifBillsMap[$p->id][$m] ?? null;
                                            $isPaid     = $b && $b->status === 'paid';
                                            $isExempt   = $b && $b->status === 'exempt';
                                            $isUnpaid   = $b && in_array($b->status, ['unpaid', 'partial'], true);
                                            $isSelected = $b && in_array((string)$b->id, $kolektifSelectedBillIds, true);
                                            $rem        = $b ? max(0, (float)$b->amount - (float)$b->amount_paid) : 0;
                                        @endphp
                                        <td class="py-2 px-1 text-center">
                                            @if($isPaid)
                                                @if($canManage)
                                                    <button type="button" wire:click="openManageBillModal('{{ $b->id }}')"
                                                            title="Lunas — klik untuk lihat kuitansi, edit, atau batalkan (void)"
                                                            class="inline-flex items-center justify-center w-full py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 font-extrabold border border-emerald-200/70 dark:border-emerald-800 transition-all active:scale-95">✓</button>
                                                @else
                                                    <span class="inline-flex items-center justify-center w-full py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-extrabold border border-emerald-200/70 dark:border-emerald-800" title="Lunas">✓</span>
                                                @endif
                                            @elseif($isExempt)
                                                @if($canManage)
                                                    <button type="button" wire:click="openManageBillModal('{{ $b->id }}')"
                                                            title="Bebas Syahriah — klik untuk edit atau hapus"
                                                            class="inline-flex items-center justify-center w-full py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-300 font-bold text-[10px] transition-all">Bebas</button>
                                                @else
                                                    <span class="inline-flex items-center justify-center w-full py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-300 font-bold text-[10px]" title="Bebas Syahriah">Bebas</span>
                                                @endif
                                            @elseif($isUnpaid)
                                                <button type="button"
                                                        @if($canManage) wire:click="toggleKolektifBill('{{ $b->id }}')" @endif
                                                        @disabled(!$canManage)
                                                        title="{{ $isSelected ? 'Tercentang — klik untuk batal' : 'Belum lunas Rp ' . number_format($rem, 0, ',', '.') . ' — klik untuk centang (FIFO)' }}"
                                                        class="w-full py-1.5 px-1 rounded-xl font-bold border transition-all active:scale-95 {{ $isSelected ? 'bg-cyan-600 border-cyan-600 text-white shadow-xs' : ($priorYear ? 'bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800 text-slate-400 opacity-50' : 'bg-rose-50/60 dark:bg-rose-950/20 border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 hover:border-cyan-400 hover:bg-cyan-50/50') }}">
                                                    @if($isSelected)
                                                        ✓
                                                    @else
                                                        {{ $rem >= 1000 ? round($rem / 1000) . 'k' : number_format($rem, 0) }}
                                                    @endif
                                                </button>
                                            @else
                                                <span class="text-slate-300 dark:text-slate-700">—</span>
                                            @endif
                                        </td>
                                    @endfor
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13" class="py-10 text-center text-sm text-slate-500">Belum ada pengurus aktif pada filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if(method_exists($kolektifPersons, 'links'))
                <div>{{ $kolektifPersons->links() }}</div>
            @endif

            {{-- Kotak Melayang Bawah (Fixed di HP agar tidak perlu scroll ke bawah, Sticky di Desktop) --}}
            @if($canManage && ($kolektifSummary['count_bills'] ?? 0) > 0)
                <div class="fixed bottom-3 inset-x-3 lg:sticky lg:bottom-3 lg:inset-x-auto z-40">
                    <div class="bg-slate-900/95 dark:bg-slate-800/95 backdrop-blur-md text-white p-3.5 sm:px-5 sm:py-4 rounded-2xl shadow-2xl ring-1 ring-white/15 border border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
                        <div class="flex items-center justify-between sm:justify-start gap-3">
                            <div>
                                <div class="text-[11px] text-cyan-300 font-bold uppercase">{{ $kolektifSummary['count_bills'] }} Bulan • {{ $kolektifSummary['count_persons'] }} Pengurus</div>
                                <div class="text-base sm:text-xl font-black tabular-nums">Rp {{ number_format($kolektifSummary['total_amount'], 0, ',', '.') }}</div>
                            </div>
                            <button type="button" wire:click="clearKolektifSelection"
                                    class="sm:hidden px-3 py-1.5 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">
                                Reset
                            </button>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="clearKolektifSelection"
                                    class="hidden sm:inline-flex px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 dark:bg-slate-700 text-slate-300 text-xs font-bold">
                                Reset
                            </button>
                            <button type="button" wire:click="openKolektifConfirmModal"
                                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-black shadow-md active:scale-95 transition-all">
                                Proses Setoran Kolektif
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 2: KOLEKTIF EVENT (FOKUS PENCATATAN SETORAN CEPAT PER EVENT)      --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'event')
        <div class="space-y-4">
            {{-- Pemilih Event Tahan Puluhan Event (Filter Tahun + Dropdown Event — Rapi di HP) --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-3 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 flex-1">
                        <select wire:model.live="selectedEventConfigId"
                                class="col-span-2 w-full sm:w-auto sm:flex-1 sm:min-w-[220px] px-3.5 py-2.5 rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50/40 dark:bg-indigo-950/30 text-xs sm:text-sm font-black text-indigo-950 dark:text-indigo-200">
                            @forelse($eventConfigs as $ec)
                                @php
                                    $st = $eventConfigStats[$ec->id] ?? ['year' => now()->year, 'unpaid_count' => 0, 'total_bills' => 0];
                                    $statusText = $st['total_bills'] > 0 && $st['unpaid_count'] === 0 ? '✓ Selesai' : "Sisa {$st['unpaid_count']} blm bayar";
                                @endphp
                                <option value="{{ $ec->id }}">
                                    {{ $ec->label }} ({{ $st['year'] }}) — {{ $statusText }}{{ !$ec->is_active ? ' [ARSIP]' : '' }}
                                </option>
                            @empty
                                <option value="">Belum ada event aktif pada filter ini</option>
                            @endforelse
                        </select>

                        <select wire:model.live="eventYearFilter"
                                class="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200">
                            <option value="">Semua Tahun</option>
                            @foreach($eventAvailableYears as $yr)
                                <option value="{{ $yr }}">Tahun {{ $yr }}</option>
                            @endforeach
                        </select>

                        <label class="inline-flex items-center justify-center sm:justify-start gap-1.5 px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model.live="eventOnlyActive" class="w-4 h-4 rounded border-slate-300 text-indigo-600">
                            <span>Aktif Saja</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 sm:flex items-center gap-2 shrink-0">
                        @if($selectedEventConfig)
                            <a href="{{ route('print.checklist-pengurus-event', ['configId' => $selectedEventConfig->id, 'gender' => $userGenderScope ?: $eventGenderFilter]) }}"
                               target="_blank"
                               class="{{ !$canManage ? 'col-span-2' : '' }} inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white text-xs font-bold shadow-xs transition-all">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>Cetak Kertas</span>
                            </a>
                        @endif
                        @if($canManage)
                            <button type="button" wire:click="setTab('config_event')"
                                    class="{{ !$selectedEventConfig ? 'col-span-2' : '' }} px-3.5 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-xs font-bold text-center">
                                Config Event →
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            @if($eventLastPayResult)
                <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-extrabold text-emerald-700 dark:text-emerald-300 uppercase">Setoran Event Kolektif Tercatat</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">
                                {{ $eventLastPayResult['count_persons'] }} pengurus — Total Rp {{ number_format($eventLastPayResult['total_amount'], 0, ',', '.') }} ({{ $eventLastPayResult['method'] }})
                            </div>
                        </div>
                        <button type="button" wire:click="$set('eventLastPayResult', null)" class="text-slate-400 hover:text-slate-600 text-xs font-bold px-2 py-1">✕</button>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($eventLastPayResult['receipts'] as $rc)
                            <a href="{{ route('bukti-bayar.kuitansi', $rc['receipt_no']) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100">
                                <span>{{ $rc['person_name'] }}</span>
                                <span class="text-[10px] opacity-75">({{ $rc['receipt_no'] }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($selectedEventConfig)
                <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-4 shadow-xs">
                    {{-- KPI Ringkas Event --}}
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                        <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800">
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Total Tagihan</div>
                            <div class="text-sm sm:text-base font-black text-slate-900 dark:text-white mt-0.5">Rp {{ number_format($eventSummary['total_billed'], 0, ',', '.') }}</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/50">
                            <div class="text-[10px] font-bold text-emerald-600 uppercase">Terkumpul</div>
                            <div class="text-sm sm:text-base font-black text-emerald-700 dark:text-emerald-400 mt-0.5">Rp {{ number_format($eventSummary['total_paid'], 0, ',', '.') }}</div>
                            <div class="text-[10px] text-emerald-600/80">{{ $eventSummary['count_paid'] }} lunas</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-100 dark:border-rose-900/50">
                            <div class="text-[10px] font-bold text-rose-600 uppercase">Belum Lunas</div>
                            <div class="text-sm sm:text-base font-black text-rose-700 dark:text-rose-400 mt-0.5">{{ $eventSummary['count_unpaid'] }} org</div>
                            <div class="text-[10px] text-rose-600/80">Sisa Rp {{ number_format(max(0, $eventSummary['total_billed'] - $eventSummary['total_paid']), 0, ',', '.') }}</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900/50">
                            <div class="text-[10px] font-bold text-indigo-600 uppercase">Bebas Event</div>
                            <div class="text-sm sm:text-base font-black text-indigo-700 dark:text-indigo-400 mt-0.5">{{ $eventSummary['count_exempt'] }} org</div>
                            <div class="text-[10px] text-indigo-600/80">Bebas iuran event</div>
                        </div>
                    </div>

                    {{-- Filter Bar Kolektif Event (Grid 2 kolom rapi di HP) --}}
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 pt-1 border-t border-slate-100 dark:border-slate-800">
                        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 flex-1">
                            <input type="text" wire:model.live.debounce.300ms="eventSearch"
                                   placeholder="Cari nama pengurus..."
                                   class="col-span-2 sm:flex-1 sm:min-w-[160px] px-3.5 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white">

                            @if(!$userGenderScope)
                                <select wire:model.live="eventGenderFilter" class="px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                                    <option value="">Semua Unit</option>
                                    <option value="L">Putra (L)</option>
                                    <option value="P">Putri (P)</option>
                                </select>
                            @endif

                            <select wire:model.live="eventStatusFilter" class="px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                                <option value="">Semua Status</option>
                                <option value="unpaid">Belum Bayar</option>
                                <option value="partial">Cicilan / Sebagian</option>
                                <option value="paid">Lunas</option>
                                <option value="exempt">Bebas Event</option>
                            </select>

                            @if($canManage)
                                <select wire:model="eventPayMethod" class="{{ $userGenderScope ? 'col-span-2 sm:col-span-1' : '' }} px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                                    <option value="cash">Tunai</option>
                                    <option value="transfer">Transfer</option>
                                </select>
                            @endif
                        </div>

                        @if($canManage && !empty($eventUnpaidPageIds))
                            <button type="button" wire:click="selectAllUnpaidEventBills(@js($eventUnpaidPageIds))"
                                    class="w-full md:w-auto px-3.5 py-2.5 sm:py-2 rounded-xl bg-cyan-50 hover:bg-cyan-100 dark:bg-cyan-950/40 border border-cyan-200 dark:border-cyan-800 text-cyan-700 dark:text-cyan-300 text-xs font-bold shrink-0">
                                Pilih Semua Belum Bayar
                            </button>
                        @endif
                    </div>

                    <div class="text-[11px] text-slate-400">
                        Ketuk langsung tombol nominal di kanan nama pengurus untuk memilih bayar (bisa isi nominal cicilan jika bayar sebagian). Urut A–Z 1:1 sama dengan kertas cetak offline.
                    </div>

                    {{-- Lembar Kolektif Event (Unified Responsive List — Tap-Friendly di HP & Laptop) --}}
                    <div class="divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200/80 dark:border-slate-800 rounded-2xl overflow-hidden">
                        @forelse($eventBills as $eb)
                            @php
                                $rem = max(0.0, (float) $eb->amount - (float) $eb->amount_paid);
                                $canCheck = $canManage && in_array($eb->status, ['unpaid', 'partial'], true) && $rem > 0;
                                $isChecked = in_array((string) $eb->id, $eventSelectedBillIds, true);
                            @endphp
                            <div wire:key="kevt-row-{{ $eb->id }}"
                                 class="p-3 sm:px-4 sm:py-3 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 {{ $isChecked ? 'bg-cyan-50/70 dark:bg-cyan-950/25' : 'bg-white dark:bg-slate-900 hover:bg-slate-50/70 dark:hover:bg-slate-800/30' }}">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <span class="text-xs font-extrabold text-slate-400 w-6 shrink-0 pt-0.5">{{ ($eventBills->firstItem() ?? 1) + $loop->index }}.</span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $eb->person?->name ?? '-' }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $eb->person?->gender === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }}">{{ $eb->person?->gender }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            Tagihan Rp {{ number_format((float)$eb->amount, 0, ',', '.') }}
                                            @if((float)$eb->amount_paid > 0)
                                                • Terbayar <span class="text-emerald-600 font-semibold">Rp {{ number_format((float)$eb->amount_paid, 0, ',', '.') }}</span>
                                            @endif
                                            @if($eb->notes)
                                                • <span class="italic">{{ $eb->notes }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2 sm:pl-0 shrink-0 w-full sm:w-auto">
                                    @if($isChecked && $canCheck)
                                        <input type="number" min="1" max="{{ (int)$rem }}"
                                               wire:model.live.debounce.300ms="eventCustomAmounts.{{ $eb->id }}"
                                               placeholder="{{ (int)$rem }}"
                                               title="Kosongkan untuk lunas penuh, atau isi sebagian untuk cicilan"
                                               class="flex-1 sm:flex-none sm:w-28 px-2.5 py-2 rounded-xl border border-cyan-300 dark:border-cyan-700 bg-white dark:bg-slate-950 text-xs font-bold text-right text-slate-900 dark:text-white">
                                    @endif

                                    @if($eb->status === 'paid')
                                        @if($canManage)
                                            <button type="button" wire:click="openManageBillModal('{{ $eb->id }}')"
                                                    title="Lunas — ketuk untuk lihat kuitansi, edit, atau batalkan (void)"
                                                    class="w-full sm:w-auto px-4 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-extrabold transition-all active:scale-95">
                                                ✓ Lunas
                                            </button>
                                        @else
                                            <span class="w-full sm:w-auto text-center px-4 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-extrabold">
                                                ✓ Lunas
                                            </span>
                                        @endif
                                    @elseif($eb->status === 'exempt')
                                        @if($canManage)
                                            <button type="button" wire:click="openManageBillModal('{{ $eb->id }}')"
                                                    class="w-full sm:w-auto px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-xs font-extrabold">
                                                Bebas
                                            </button>
                                        @else
                                            <span class="w-full sm:w-auto text-center px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 text-xs font-extrabold">Bebas</span>
                                        @endif
                                    @elseif($canCheck)
                                        <button type="button"
                                                wire:key="kevt-btn-{{ $eb->id }}-{{ $isChecked ? '1' : '0' }}"
                                                wire:click="toggleEventBillSelection('{{ $eb->id }}')"
                                                class="{{ $isChecked ? 'flex-1 sm:flex-none' : 'w-full sm:w-auto' }} sm:min-w-[130px] px-4 py-2.5 sm:py-2 rounded-xl border text-xs font-extrabold transition-all active:scale-95 {{ $isChecked ? 'bg-cyan-600 border-cyan-600 text-white shadow-sm ring-2 ring-cyan-300 dark:ring-cyan-800' : ($eb->status === 'partial' ? 'bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/30 border-amber-300 dark:border-amber-800 text-amber-800 dark:text-amber-300' : 'bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300') }}">
                                            @if($isChecked)
                                                ✓ Pilih Bayar
                                            @elseif($eb->status === 'partial')
                                                Sisa Rp {{ number_format($rem, 0, ',', '.') }}
                                            @else
                                                Rp {{ number_format($rem, 0, ',', '.') }}
                                            @endif
                                        </button>
                                    @else
                                        <span class="w-full sm:w-auto text-center px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 text-xs font-bold">Rp {{ number_format($rem, 0, ',', '.') }}</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-sm text-slate-500">Belum ada tagihan pada event ini sesuai filter.</div>
                        @endforelse
                    </div>

                    @if(method_exists($eventBills, 'links'))
                        <div class="pt-1">{{ $eventBills->links() }}</div>
                    @endif
                </div>

                {{-- Kotak Melayang Bawah Setoran Kolektif Event (Fixed di HP, Sticky di Desktop) --}}
                @if($canManage && $eventSummary['selected_count'] > 0)
                    <div class="fixed bottom-3 inset-x-3 lg:sticky lg:bottom-3 lg:inset-x-auto z-40">
                        <div class="p-3.5 sm:px-5 sm:py-4 rounded-2xl bg-slate-900/95 dark:bg-slate-800/95 backdrop-blur-md text-white shadow-2xl ring-1 ring-white/15 border border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
                            <div class="flex items-center justify-between sm:justify-start gap-3">
                                <div>
                                    <div class="text-[11px] font-bold text-cyan-300 uppercase">Setoran Event ({{ strtoupper($eventPayMethod) }})</div>
                                    <div class="text-base sm:text-lg font-black tabular-nums">
                                        {{ $eventSummary['selected_count'] }} org • Rp {{ number_format($eventSummary['selected_amount'], 0, ',', '.') }}
                                    </div>
                                </div>
                                <button type="button" wire:click="clearEventSelection" class="px-3 py-1.5 rounded-xl bg-slate-800 text-xs font-bold text-slate-300 hover:text-white">Reset</button>
                            </div>
                            <button type="button" wire:click="openEventPayConfirmModal"
                                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-black shadow-sm active:scale-95 transition-all">
                                Catat Setoran Event
                            </button>
                        </div>
                    </div>
                @endif
            @else
                <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-dashed border-slate-300 dark:border-slate-700 p-8 sm:p-12 text-center space-y-3">
                    <div class="text-base font-black text-slate-800 dark:text-white">Belum Ada Event Aktif</div>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                        Buat event pengurus baru di tab <strong>Config Event</strong> (misal Akhirussanah, Bukhorian, Haul, atau Ziarah), lalu lakukan pencatatan setoran cepat di sini.
                    </p>
                    @if($canManage)
                        <button type="button" wire:click="setTab('config_event')"
                                class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-bold shadow-sm">
                            Buka Config Event →
                        </button>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 1: KASIR & TAGIHAN PENGURUS                                       --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'kasir')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6">
            {{-- Panel Kiri: Daftar Pengurus (di HP otomatis sembunyi saat pengurus dipilih) --}}
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-3.5 {{ $selectedPerson ? 'hidden lg:block' : '' }}">
                <div class="space-y-2.5">
                    <input type="text" wire:model.live.debounce.300ms="kasirSearch"
                           placeholder="Cari nama pengurus..."
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-cyan-500">

                    <div class="flex flex-wrap items-center gap-2">
                        @if(!$userGenderScope)
                            <select wire:model.live="kasirGenderFilter" class="flex-1 sm:flex-none px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                <option value="">Semua Unit</option>
                                <option value="L">Putra (L)</option>
                                <option value="P">Putri (P)</option>
                            </select>
                        @endif

                        <select wire:model.live="kasirStatusFilter" class="flex-1 sm:flex-none px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <option value="all">Semua Status</option>
                            <option value="unpaid">Ada Tunggakan</option>
                            <option value="paid">Lunas / Aman</option>
                            <option value="bebas">Bebas Syahriah</option>
                        </select>

                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-400 cursor-pointer py-1">
                            <input type="checkbox" wire:model.live="kasirShowDemisioner" class="w-4 h-4 rounded border-slate-300 text-cyan-600">
                            <span>Demisioner</span>
                        </label>
                    </div>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-[420px] lg:max-h-[540px] overflow-y-auto pr-0.5">
                    @forelse($kasirList as $p)
                        @php
                            $isWaived = in_array($p->id, $waivedPersonIds, true);
                            $isSelected = $selectedPersonId === $p->id;
                        @endphp
                        <button type="button" wire:click="selectPengurus('{{ $p->id }}')"
                                class="w-full text-left py-3 px-3 rounded-xl transition-all flex items-center justify-between gap-3 {{ $isSelected ? 'bg-cyan-50 dark:bg-cyan-950/40 ring-1 ring-cyan-400' : 'hover:bg-slate-50 dark:hover:bg-slate-800/60' }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $p->name }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $p->gender === 'L' ? 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300' : 'bg-pink-100 text-pink-700 dark:bg-pink-950 dark:text-pink-300' }}">
                                        {{ $p->gender }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    @if($isWaived)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Bebas Syahriah</span>
                                    @elseif($p->unpaid_pengurus_count > 0)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300">{{ $p->unpaid_pengurus_count }} belum lunas</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">Aman / Lunas</span>
                                    @endif

                                    @if(!$p->activePengurusRole)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">Demisioner</span>
                                    @endif
                                </div>
                            </div>
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    @empty
                        <div class="py-10 text-center text-sm text-slate-500">
                            Belum ada data pengurus yang sesuai filter.
                            @if($canManage)
                                <div class="mt-2">
                                    <button type="button" wire:click="setTab('pengurus')" class="text-cyan-600 font-bold hover:underline">Buka Tab Kurasi Pengurus →</button>
                                </div>
                            @endif
                        </div>
                    @endforelse
                </div>

                @if(method_exists($kasirList, 'links'))
                    <div class="pt-1">{{ $kasirList->links() }}</div>
                @endif
            </div>

            {{-- Panel Kanan: Detail Tagihan & Kasir (di HP langsung tampil dengan tombol Kembali) --}}
            <div class="lg:col-span-7 space-y-4 {{ !$selectedPerson ? 'hidden lg:block' : '' }}">
                @if($selectedPerson)
                    <button type="button" wire:click="$set('selectedPersonId', null)"
                            class="lg:hidden inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 shadow-xs active:scale-95 transition-all">
                        <span>←</span>
                        <span>Kembali ke Daftar Pengurus</span>
                    </button>
                @endif
                @if($lastReceiptNo && $lastReceiptSummary)
                    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="text-[11px] font-extrabold text-emerald-700 dark:text-emerald-300 uppercase">Pembayaran Tercatat • {{ $lastReceiptSummary['receipt_no'] }}</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">
                                {{ $lastReceiptSummary['person_name'] }} — Rp {{ number_format($lastReceiptSummary['total_paid'], 0, ',', '.') }} ({{ $lastReceiptSummary['count'] }} tagihan, {{ $lastReceiptSummary['method'] }})
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:flex items-center gap-2 shrink-0">
                            <a href="{{ route('bukti-bayar.kuitansi', $lastReceiptNo) }}" target="_blank"
                               class="text-center px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold">Lihat Kuitansi</a>
                            <a href="{{ route('bukti-bayar.kuitansi.pdf', $lastReceiptNo) }}" target="_blank"
                               class="text-center px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 text-xs font-bold">Unduh PDF</a>
                        </div>
                    </div>
                @endif

                @if($selectedPerson)
                    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 space-y-5">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                            <div>
                                <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ $selectedPerson->name }}</h2>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1 text-xs text-slate-500">
                                    <span>{{ $selectedPerson->gender === 'L' ? 'Pengurus Putra' : 'Pengurus Putri' }}</span>
                                    @if($selectedPerson->activePengurusRole?->valid_from)
                                        <span>• Dilantik {{ $selectedPerson->activePengurusRole->valid_from->format('d M Y') }}</span>
                                    @endif
                                    @if($selectedPerson->userAccount)
                                        <span class="truncate max-w-full">• {{ $selectedPerson->userAccount->email }} ({{ $selectedPerson->userAccount->is_active ? 'Aktif' : 'Belum Aktif' }})</span>
                                    @else
                                        <span>• Tanpa Akun Login</span>
                                    @endif
                                </div>
                            </div>
                            @if(in_array($selectedPerson->id, $waivedPersonIds, true))
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Bebas Syahriah</span>
                            @endif
                        </div>

                        {{-- Tagihan Syahriah Pengurus (Urut Kronologis FIFO) --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-[11px] font-extrabold text-slate-400 uppercase tracking-wider">Tagihan Syahriah Pengurus (Urut FIFO)</h3>
                                <span class="text-[10px] font-semibold text-slate-400">Ketuk centang otomatis urut dari bulan terlama</span>
                            </div>

                            @forelse($selectedPengurusBills as $bill)
                                @php
                                    $remaining = max(0, (float)$bill->amount - (float)$bill->amount_paid);
                                    $canSelect = in_array($bill->status, ['unpaid', 'partial'], true) && $remaining > 0;
                                    $checked = in_array((string)$bill->id, $selectedBillIds, true);
                                    $isLastSelected = $checked && ((string)$bill->id === $lastSelectedPengurusBillId);
                                @endphp
                                <div wire:key="kasir-bill-row-{{ $bill->id }}"
                                     class="p-3.5 rounded-2xl border transition-all {{ $checked ? 'border-cyan-400 bg-cyan-50/60 dark:bg-cyan-950/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        @if($canSelect && $canManage)
                                            <button type="button"
                                                    wire:key="kasir-chk-{{ $bill->id }}-{{ $checked ? '1' : '0' }}"
                                                    wire:click="toggleBillSelection('{{ $bill->id }}')"
                                                    role="checkbox"
                                                    aria-checked="{{ $checked ? 'true' : 'false' }}"
                                                    class="mt-0.5 w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition-all active:scale-90 {{ $checked ? 'bg-cyan-600 border-cyan-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border-slate-300 dark:border-slate-600 hover:border-cyan-400' }}">
                                                @if($checked)
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                @endif
                                            </button>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="text-sm font-bold text-slate-900 dark:text-white">
                                                {{ $bill->period_formatted }}
                                            </div>
                                            <div class="text-xs text-slate-500 mt-0.5">
                                                Rp {{ number_format((float)$bill->amount, 0, ',', '.') }}
                                                @if((float)$bill->amount_paid > 0)
                                                    • Terbayar Rp {{ number_format((float)$bill->amount_paid, 0, ',', '.') }}
                                                @endif
                                                @if($bill->notes)
                                                    • {{ $bill->notes }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0 pl-8 sm:pl-0">
                                        @if($checked && $canSelect && $canManage)
                                            @if($isLastSelected)
                                                <input type="number" min="1" max="{{ (int)$remaining }}" wire:model.live.debounce.300ms="customAmounts.{{ $bill->id }}"
                                                       placeholder="{{ (int)$remaining }}"
                                                       title="Nominal bayar (kosongkan untuk lunas penuh, atau isi sebagian untuk cicilan)"
                                                       class="w-28 px-2.5 py-1.5 rounded-xl border border-cyan-300 dark:border-cyan-700 bg-white dark:bg-slate-900 text-xs font-bold text-right">
                                            @else
                                                <span class="px-2 py-1 rounded-lg bg-cyan-100/80 dark:bg-cyan-950/60 text-cyan-800 dark:text-cyan-300 text-[10px] font-bold">Lunas Penuh</span>
                                            @endif
                                        @endif

                                        @if($bill->status === 'paid')
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Lunas</span>
                                        @elseif($bill->status === 'exempt')
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">Bebas</span>
                                        @elseif($bill->status === 'partial')
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">Sisa Rp {{ number_format($remaining, 0, ',', '.') }}</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300">Rp {{ number_format($remaining, 0, ',', '.') }}</span>
                                        @endif

                                        @if($canManage)
                                            <button type="button" wire:click="openManageBillModal('{{ $bill->id }}')"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 text-[11px] font-bold">
                                                Kelola
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500 py-4 text-center border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">Belum ada tagihan syahriah pengurus untuk orang ini.</p>
                            @endforelse
                        </div>

                        {{-- Tagihan Event / Insidental Pengurus (Bebas dipilih tanpa mengunci FIFO bulanan) --}}
                        @if($selectedPengurusEventBills->isNotEmpty())
                            <div class="space-y-2.5 pt-2">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-[11px] font-extrabold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Tagihan Event / Insidental Pengurus</h3>
                                    <span class="text-[10px] font-semibold text-slate-400">Bebas pilih (terpisah dari urutan FIFO bulanan)</span>
                                </div>
                                @foreach($selectedPengurusEventBills as $evBill)
                                    @php
                                        $remEv = max(0, (float)$evBill->amount - (float)$evBill->amount_paid);
                                        $canSelectEv = in_array($evBill->status, ['unpaid', 'partial'], true) && $remEv > 0;
                                        $checkedEv = in_array((string)$evBill->id, $selectedBillIds, true);
                                    @endphp
                                    <div wire:key="kasir-ev-row-{{ $evBill->id }}"
                                         class="p-3.5 rounded-2xl border transition-all {{ $checkedEv ? 'border-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/30' : 'border-indigo-200/80 dark:border-indigo-900/60 bg-indigo-50/30 dark:bg-indigo-950/10' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex items-start gap-3">
                                            @if($canSelectEv && $canManage)
                                                <button type="button"
                                                        wire:key="kasir-ev-chk-{{ $evBill->id }}-{{ $checkedEv ? '1' : '0' }}"
                                                        wire:click="toggleBillSelection('{{ $evBill->id }}')"
                                                        role="checkbox"
                                                        aria-checked="{{ $checkedEv ? 'true' : 'false' }}"
                                                        class="mt-0.5 w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition-all active:scale-90 {{ $checkedEv ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border-indigo-300 dark:border-indigo-700 hover:border-indigo-500' }}">
                                                    @if($checkedEv)
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                    @endif
                                                </button>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="text-sm font-bold text-slate-900 dark:text-white">
                                                    {{ $evBill->config?->label ?? 'Event Pengurus' }}
                                                    @if($evBill->period_year)
                                                        <span class="text-xs font-semibold text-slate-400">({{ $evBill->period_year }})</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-slate-500 mt-0.5">
                                                    Rp {{ number_format((float)$evBill->amount, 0, ',', '.') }}
                                                    @if((float)$evBill->amount_paid > 0)
                                                        • Terbayar Rp {{ number_format((float)$evBill->amount_paid, 0, ',', '.') }}
                                                    @endif
                                                    @if($evBill->notes)
                                                        • {{ $evBill->notes }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0 pl-8 sm:pl-0">
                                            @if($checkedEv && $canSelectEv && $canManage)
                                                <input type="number" min="1" max="{{ (int)$remEv }}" wire:model.live.debounce.300ms="customAmounts.{{ $evBill->id }}"
                                                       placeholder="{{ (int)$remEv }}"
                                                       title="Nominal bayar event (kosongkan untuk lunas penuh)"
                                                       class="w-28 px-2.5 py-1.5 rounded-xl border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-900 text-xs font-bold text-right">
                                            @endif

                                            @if($evBill->status === 'paid')
                                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Lunas</span>
                                            @elseif($evBill->status === 'exempt')
                                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-700">Bebas</span>
                                            @elseif($evBill->status === 'partial')
                                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700">Sisa Rp {{ number_format($remEv, 0, ',', '.') }}</span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700">Rp {{ number_format($remEv, 0, ',', '.') }}</span>
                                            @endif

                                            @if($canManage)
                                                <button type="button" wire:click="openManageBillModal('{{ $evBill->id }}')"
                                                        class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-[11px] font-bold">
                                                    Kelola
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Tunggakan Lama Eks-Santri --}}
                        @if($selectedOldSantriBills->isNotEmpty())
                            <div class="space-y-2.5 pt-2">
                                <h3 class="text-[11px] font-extrabold text-amber-600 dark:text-amber-400 uppercase tracking-wider">Tunggakan Lama (Eks-Santri — Tetap Utuh)</h3>
                                @foreach($selectedOldSantriBills as $oldBill)
                                    @php
                                        $remOld = max(0, (float)$oldBill->amount - (float)$oldBill->amount_paid);
                                        $checkedOld = in_array((string)$oldBill->id, $selectedBillIds, true);
                                    @endphp
                                    <div wire:key="kasir-old-row-{{ $oldBill->id }}"
                                         class="p-3 rounded-2xl border transition-all {{ $checkedOld ? 'border-amber-400 bg-amber-50 dark:bg-amber-950/30' : 'border-amber-200 dark:border-amber-900/60 bg-amber-50/40 dark:bg-amber-950/15' }} flex items-center justify-between gap-3">
                                        <div class="flex items-start gap-3">
                                            @if($canManage)
                                                <button type="button"
                                                        wire:key="kasir-old-chk-{{ $oldBill->id }}-{{ $checkedOld ? '1' : '0' }}"
                                                        wire:click="toggleBillSelection('{{ $oldBill->id }}')"
                                                        role="checkbox"
                                                        aria-checked="{{ $checkedOld ? 'true' : 'false' }}"
                                                        class="mt-0.5 w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition-all active:scale-90 {{ $checkedOld ? 'bg-amber-600 border-amber-600 text-white' : 'bg-white dark:bg-slate-900 border-amber-400' }}">
                                                    @if($checkedOld)
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                    @endif
                                                </button>
                                            @endif
                                            <div>
                                                <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $oldBill->config?->label ?? ucwords(str_replace('_', ' ', $oldBill->bill_type)) }} — {{ $oldBill->period_formatted }}</div>
                                                <div class="text-xs text-slate-500">Sisa tunggakan: Rp {{ number_format($remOld, 0, ',', '.') }}</div>
                                            </div>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 shrink-0">Eks-Santri</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Form Bayar Kasir --}}
                        @if($canManage && count($selectedBillIds) > 0)
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Metode Pembayaran</label>
                                        <select wire:model="payMethod" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-semibold">
                                            <option value="cash">Tunai (Kasir)</option>
                                            <option value="transfer">Transfer Bank</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan (Opsional)</label>
                                        <input type="text" wire:model="payNotes" placeholder="Contoh: Setoran bendahara..."
                                               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm">
                                    </div>
                                </div>
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-slate-200/70 dark:border-slate-800">
                                    <div>
                                        <span class="text-[11px] font-semibold text-slate-500 block">{{ count($selectedBillIds) }} tagihan dipilih</span>
                                        <span class="text-base font-black text-emerald-600 dark:text-emerald-400">Total: Rp {{ number_format($kasirLiveTotal, 0, ',', '.') }}</span>
                                    </div>
                                    <button type="button" wire:click="openKasirConfirmModal" wire:loading.attr="disabled"
                                            class="w-full sm:w-auto px-5 py-3 sm:py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold shadow-sm active:scale-95 transition-all">
                                        Lanjut Konfirmasi Bayar
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- Riwayat Pembayaran Pengurus --}}
                        @if($selectedPaymentHistory->isNotEmpty())
                            <div class="space-y-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <h3 class="text-[11px] font-extrabold text-slate-400 uppercase tracking-wider">Riwayat Pembayaran Terakhir</h3>
                                <div class="space-y-2">
                                    @foreach($selectedPaymentHistory as $pay)
                                        <div class="flex items-center justify-between gap-2 text-xs p-3 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-100 dark:border-slate-800">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-800 dark:text-slate-200 truncate">
                                                    {{ $pay->bill?->bill_type === 'event_pengurus' ? ($pay->bill?->config?->label ?? 'Event Pengurus') : ($pay->bill?->period_formatted ?? '-') }}
                                                </div>
                                                <div class="text-[11px] text-slate-500">{{ strtoupper($pay->payment_method) }} • {{ $pay->payment_date?->format('d M Y') }}</div>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="font-bold text-emerald-600">Rp {{ number_format((float)$pay->amount_paid, 0, ',', '.') }}</span>
                                                @if($pay->receipt_no)
                                                    <a href="{{ route('bukti-bayar.kuitansi', $pay->receipt_no) }}" target="_blank" class="px-2 py-1 rounded-lg bg-cyan-50 dark:bg-cyan-950 text-cyan-700 dark:text-cyan-300 font-bold">Kuitansi</a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-8 sm:p-12 text-center space-y-2">
                        <div class="text-base font-bold text-slate-700 dark:text-slate-200">Pilih Pengurus Terlebih Dahulu</div>
                        <p class="text-xs sm:text-sm text-slate-500">Ketuk nama pengurus untuk melihat tagihan bulanan, tunggakan lama eks-santri, dan mencatat pembayaran kasir.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Kotak Melayang Mobile Tab Kasir (agar tidak perlu scroll panjang ke bawah untuk klik Bayar) --}}
        @if($selectedPerson && $canManage && count($selectedBillIds) > 0)
            <div class="lg:hidden fixed bottom-3 inset-x-3 z-40">
                <div class="p-3.5 rounded-2xl bg-slate-900/95 dark:bg-slate-800/95 backdrop-blur-md text-white shadow-2xl ring-1 ring-white/15 border border-slate-700 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[10px] font-bold text-emerald-300 uppercase">{{ count($selectedBillIds) }} Tagihan • {{ $payMethod === 'transfer' ? 'Transfer' : 'Tunai' }}</div>
                        <div class="text-base font-black tabular-nums truncate">Rp {{ number_format($kasirLiveTotal, 0, ',', '.') }}</div>
                    </div>
                    <button type="button" wire:click="openKasirConfirmModal" wire:loading.attr="disabled"
                            class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black shadow-md active:scale-95 transition-all shrink-0">
                        Bayar Sekarang →
                    </button>
                </div>
            </div>
        @endif
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 2: TARIF & GENERATE RENTANG BULAN + REKAP & HAPUS MASSAL          --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'generate')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            {{-- Pengaturan Tarif Putra & Putri --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">Pengaturan Nominal Tarif Pengurus</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Nominal Putra &amp; Putri terpisah. Otomatis tersembunyi dari Portal Wali.</p>
                </div>

                @if(!$userGenderScope || $userGenderScope === 'L')
                    <div class="p-4 rounded-2xl border border-blue-200 dark:border-blue-900/60 bg-blue-50/40 dark:bg-blue-950/20 space-y-3">
                        <div class="text-sm font-extrabold text-blue-700 dark:text-blue-300">Syahriah Pengurus Putra</div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Nominal / Bulan (Rp)</label>
                                <input type="number" min="0" step="1000" wire:model="tariffAmountPutra" @disabled(!$canManage)
                                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Jatuh Tempo (Tgl 1–28)</label>
                                <input type="number" min="1" max="28" wire:model="tariffDueDayPutra" @disabled(!$canManage)
                                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-bold">
                            </div>
                        </div>
                        @if($canManage)
                            <button type="button" wire:click="saveTariff('L')"
                                    class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold active:scale-95 transition-all">
                                Simpan Tarif Putra
                            </button>
                        @endif
                    </div>
                @endif

                @if(!$userGenderScope || $userGenderScope === 'P')
                    <div class="p-4 rounded-2xl border border-pink-200 dark:border-pink-900/60 bg-pink-50/40 dark:bg-pink-950/20 space-y-3">
                        <div class="text-sm font-extrabold text-pink-700 dark:text-pink-300">Syahriah Pengurus Putri</div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Nominal / Bulan (Rp)</label>
                                <input type="number" min="0" step="1000" wire:model="tariffAmountPutri" @disabled(!$canManage)
                                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Jatuh Tempo (Tgl 1–28)</label>
                                <input type="number" min="1" max="28" wire:model="tariffDueDayPutri" @disabled(!$canManage)
                                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-bold">
                            </div>
                        </div>
                        @if($canManage)
                            <button type="button" wire:click="saveTariff('P')"
                                    class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-pink-600 hover:bg-pink-500 text-white text-xs font-bold active:scale-95 transition-all">
                                Simpan Tarif Putri
                            </button>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Panel Generate Rentang Bulan (Dari Bulan s/d Sampai Bulan) --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">Generate Tagihan (Rentang Bulan)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Bisa sekaligus beberapa bulan atau 1 tahun penuh. Bulan yang sudah ada otomatis dilewati.</p>
                </div>

                {{-- Tombol Pintas Cepat --}}
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" wire:click="setGenPreset('this_month')"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition-all {{ ($genMonth == now()->month && $genMonthEnd == now()->month) ? 'bg-cyan-600 text-white border-cyan-600' : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-cyan-400' }}">
                        Bulan Ini
                    </button>
                    <button type="button" wire:click="setGenPreset('sem1')"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition-all {{ ($genMonth == 1 && $genMonthEnd == 6) ? 'bg-cyan-600 text-white border-cyan-600' : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-cyan-400' }}">
                        Sem 1 (Jan–Jun)
                    </button>
                    <button type="button" wire:click="setGenPreset('sem2')"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition-all {{ ($genMonth == 7 && $genMonthEnd == 12) ? 'bg-cyan-600 text-white border-cyan-600' : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-cyan-400' }}">
                        Sem 2 (Jul–Des)
                    </button>
                    <button type="button" wire:click="setGenPreset('full_year')"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition-all {{ ($genMonth == 1 && $genMonthEnd == 12) ? 'bg-cyan-600 text-white border-cyan-600' : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-cyan-400' }}">
                        Full 1 Tahun
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Dari Bulan</label>
                        <select wire:model.live="genMonth" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            @foreach($months as $mNum => $mName)
                                <option value="{{ $mNum }}">{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Sampai Bulan</label>
                        <select wire:model.live="genMonthEnd" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            @foreach($months as $mNum => $mName)
                                <option value="{{ $mNum }}" @disabled($mNum < $genMonth)>{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Tahun</label>
                        <input type="number" wire:model.live="genYear" min="2020" max="2100"
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Target Unit</label>
                        <select wire:model.live="genGender" @disabled($userGenderScope !== null)
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            @if(!$userGenderScope)
                                <option value="all">Putra &amp; Putri</option>
                            @endif
                            @if(!$userGenderScope || $userGenderScope === 'L')
                                <option value="L">Khusus Putra</option>
                            @endif
                            @if(!$userGenderScope || $userGenderScope === 'P')
                                <option value="P">Khusus Putri</option>
                            @endif
                        </select>
                    </div>
                </div>

                @php
                    $genRangeLabel = $genMonth === $genMonthEnd
                        ? (($months[$genMonth] ?? $genMonth) . ' ' . $genYear)
                        : (($months[$genMonth] ?? $genMonth) . ' – ' . ($months[$genMonthEnd] ?? $genMonthEnd) . ' ' . $genYear);
                @endphp

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-extrabold text-slate-600 dark:text-slate-300 uppercase">Pratinjau {{ $genRangeLabel }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-cyan-100 dark:bg-cyan-950 text-cyan-700 dark:text-cyan-300 font-bold text-[10px]">{{ $genPreview['months_count'] }} bulan</span>
                    </div>
                    @if(!$userGenderScope || $userGenderScope === 'L')
                        <div class="flex justify-between">
                            <span class="text-slate-500">Pengurus Putra:</span>
                            <span class="font-bold">{{ $genPreview['putra_wajib'] }} wajib • {{ $genPreview['putra_bebas'] }} bebas</span>
                        </div>
                    @endif
                    @if(!$userGenderScope || $userGenderScope === 'P')
                        <div class="flex justify-between">
                            <span class="text-slate-500">Pengurus Putri:</span>
                            <span class="font-bold">{{ $genPreview['putri_wajib'] }} wajib • {{ $genPreview['putri_bebas'] }} bebas</span>
                        </div>
                    @endif
                </div>

                @if($canManage)
                    <button type="button" wire:click="generatePengurusBills" wire:loading.attr="disabled"
                            class="w-full py-3 rounded-2xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-sm shadow-md shadow-cyan-600/20 active:scale-95 transition-all">
                        <span wire:loading.remove wire:target="generatePengurusBills">Generate Tagihan ({{ $genRangeLabel }})</span>
                        <span wire:loading wire:target="generatePengurusBills">Memproses Generate...</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Rekap Tagihan Periode + Hapus Massal (Checkbox & Batch) --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 space-y-4">
            <div class="flex flex-col gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Rekap &amp; Manajemen Tagihan</h3>
                        <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                            Ditagih: <strong>Rp {{ number_format($rekapSummary['total_billed'], 0, ',', '.') }}</strong> •
                            Terbayar: <strong class="text-emerald-600">Rp {{ number_format($rekapSummary['total_paid'], 0, ',', '.') }}</strong> •
                            Lunas: <strong>{{ $rekapSummary['count_paid'] }}</strong> •
                            Belum: <strong class="text-rose-600">{{ $rekapSummary['count_unpaid'] }}</strong> •
                            Bebas: <strong>{{ $rekapSummary['count_exempt'] }}</strong>
                        </p>
                    </div>

                    @php
                        $nowMonthDefault = (int) now()->month;
                        $nowYearDefault  = (int) now()->year;
                        $hasActiveRekapFilter = ($rekapMonth !== $nowMonthDefault)
                            || ($rekapMonthEnd !== $nowMonthDefault)
                            || ((int) $rekapYear !== $nowYearDefault)
                            || (!$userGenderScope && $rekapGenderFilter !== '')
                            || ($rekapStatusFilter !== '')
                            || (trim($rekapSearch) !== '');
                    @endphp
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                wire:click="resetRekapFilters"
                                @disabled(!$hasActiveRekapFilter)
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-bold transition-all {{ $hasActiveRekapFilter ? 'border-slate-300 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer' : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-400 dark:text-slate-600 opacity-60 cursor-not-allowed' }}"
                                title="Kembalikan filter ke bulan berjalan & kosongkan pencarian">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Reset Filter</span>
                        </button>

                        @if($canManage && ($rekapSummary['count_deletable'] ?? 0) > 0)
                            <button type="button" wire:click="openBatchDeletePeriodModal"
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-rose-200 dark:border-rose-900 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-950 text-rose-700 dark:text-rose-300 text-xs font-bold shrink-0 transition-all">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus Massal Periode ({{ $rekapSummary['count_deletable'] }})</span>
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Filter Rekap (grid rapi di HP) --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                    <select wire:model.live="rekapMonth" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                        @foreach($months as $mNum => $mName)
                            <option value="{{ $mNum }}">Dari: {{ $mName }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="rekapMonthEnd" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                        @foreach($months as $mNum => $mName)
                            <option value="{{ $mNum }}" @disabled($mNum < $rekapMonth)>S/d: {{ $mName }}</option>
                        @endforeach
                    </select>
                    <input type="number" wire:model.live="rekapYear" min="2020" max="2100"
                           class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                    @if(!$userGenderScope)
                        <select wire:model.live="rekapGenderFilter" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                            <option value="">Semua Unit</option>
                            <option value="L">Putra (L)</option>
                            <option value="P">Putri (P)</option>
                        </select>
                    @endif
                    <select wire:model.live="rekapStatusFilter" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                        <option value="">Semua Status</option>
                        <option value="unpaid">Belum Lunas</option>
                        <option value="partial">Sebagian</option>
                        <option value="paid">Lunas</option>
                        <option value="exempt">Bebas</option>
                    </select>
                    <input type="text" wire:model.live.debounce.300ms="rekapSearch" placeholder="Cari nama..."
                           class="col-span-2 sm:col-span-1 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs">
                </div>

                {{-- Bulk Selection Action Bar (Melayang di HP saat ada tagihan dicentang) --}}
                @if($canManage && count($selectedRekapBillIds) > 0)
                    <div class="fixed bottom-3 inset-x-3 md:static z-40 p-3.5 md:p-3 rounded-2xl bg-rose-950/95 md:bg-rose-50 dark:bg-rose-950/95 md:dark:bg-rose-950/40 backdrop-blur-md border border-rose-500/40 md:border-rose-200 dark:border-rose-800 shadow-2xl md:shadow-none flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="text-xs font-bold text-white md:text-rose-800 dark:text-rose-200">
                            {{ count($selectedRekapBillIds) }} tagihan belum dibayar dipilih
                        </div>
                        <div class="grid grid-cols-2 sm:flex items-center gap-2">
                            <button type="button" wire:click="clearRekapSelection"
                                    class="px-3 py-2 rounded-xl bg-white/15 md:bg-white dark:bg-slate-800 border border-white/20 md:border-slate-200 dark:border-slate-700 text-white md:text-slate-600 dark:text-slate-300 text-xs font-bold">
                                Batal Pilih
                            </button>
                            <button type="button" wire:click="openBulkDeleteSelectedModal"
                                    class="px-3.5 py-2 rounded-xl bg-rose-500 md:bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-xs">
                                Hapus {{ count($selectedRekapBillIds) }} Terpilih
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            @php
                $allPageDeletableSelected = !empty($rekapDeletablePageIds)
                    && count(array_intersect($rekapDeletablePageIds, $selectedRekapBillIds)) === count($rekapDeletablePageIds);
            @endphp

            {{-- Tampilan Mobile (Card List — bebas scroll horizontal!) --}}
            <div class="md:hidden space-y-2.5">
                @if($canManage && !empty($rekapDeletablePageIds))
                    <label class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox"
                               wire:key="rekap-mob-all-{{ $allPageDeletableSelected ? '1' : '0' }}"
                               wire:click="selectAllDeletableOnPage(@js($rekapDeletablePageIds))"
                               @checked($allPageDeletableSelected)
                               class="w-4.5 h-4.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                        <span>Pilih Semua Belum Dibayar di Halaman Ini ({{ count($rekapDeletablePageIds) }})</span>
                    </label>
                @endif

                @forelse($rekapBills as $b)
                    @php
                        $isDeletable = (float)$b->amount_paid <= 0 && (int)($b->payments_count ?? 0) === 0;
                        $isChecked   = in_array((string)$b->id, $selectedRekapBillIds, true);
                    @endphp
                    <div wire:key="rekap-mob-row-{{ $b->id }}" class="p-3.5 rounded-2xl border {{ $isChecked ? 'border-rose-400 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-950/30' }} space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start gap-2.5 min-w-0">
                                @if($canManage && $isDeletable)
                                    <input type="checkbox" wire:key="rekap-mob-chk-{{ $b->id }}-{{ $isChecked ? '1' : '0' }}" wire:click="toggleRekapBillSelection('{{ $b->id }}')" @checked($isChecked)
                                           class="mt-0.5 w-5 h-5 rounded-md border-slate-300 text-rose-600 focus:ring-rose-500 shrink-0">
                                @endif
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $b->person?->name ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $b->period_formatted }} • {{ $b->person?->gender === 'L' ? 'Putra' : 'Putri' }}
                                    </div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0
                                {{ $b->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($b->status === 'exempt' ? 'bg-indigo-100 text-indigo-700' : ($b->status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700')) }}">
                                {{ strtoupper($b->status) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-1 border-t border-slate-100 dark:border-slate-800">
                            <div>
                                <span class="text-slate-500">Tagihan:</span>
                                <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format((float)$b->amount, 0, ',', '.') }}</span>
                                @if((float)$b->amount_paid > 0)
                                    <span class="text-emerald-600 font-semibold ml-1">(Bayar Rp {{ number_format((float)$b->amount_paid, 0, ',', '.') }})</span>
                                @endif
                            </div>
                            @if($canManage)
                                <div class="flex items-center gap-1.5">
                                    <button type="button" wire:click="openManageBillModal('{{ $b->id }}')"
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold text-[11px]">
                                        {{ $isDeletable ? 'Edit' : 'Edit / Void' }}
                                    </button>
                                    @if($isDeletable)
                                        <button type="button" wire:click="deleteUnpaidBill('{{ $b->id }}')"
                                                class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-bold text-[11px]">Hapus</button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-sm text-slate-500 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">Belum ada tagihan pada periode ini.</div>
                @endforelse
            </div>

            {{-- Tampilan Desktop (Tabel rapi dengan checkbox massal) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            @if($canManage)
                                <th class="py-3 px-3 w-10">
                                    @if(!empty($rekapDeletablePageIds))
                                        <input type="checkbox"
                                               wire:key="rekap-dsk-all-{{ $allPageDeletableSelected ? '1' : '0' }}"
                                               wire:click="selectAllDeletableOnPage(@js($rekapDeletablePageIds))"
                                               @checked($allPageDeletableSelected)
                                               title="Pilih semua tagihan belum dibayar di halaman ini"
                                               class="w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                    @endif
                                </th>
                            @endif
                            <th class="py-3 px-3">Pengurus</th>
                            <th class="py-3 px-3">Periode</th>
                            <th class="py-3 px-3">Unit</th>
                            <th class="py-3 px-3 text-right">Tagihan</th>
                            <th class="py-3 px-3 text-right">Terbayar</th>
                            <th class="py-3 px-3">Status</th>
                            @if($canManage)
                                <th class="py-3 px-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($rekapBills as $b)
                            @php
                                $isDeletable = (float)$b->amount_paid <= 0 && (int)($b->payments_count ?? 0) === 0;
                                $isChecked   = in_array((string)$b->id, $selectedRekapBillIds, true);
                            @endphp
                            <tr wire:key="rekap-dsk-row-{{ $b->id }}" class="{{ $isChecked ? 'bg-rose-50/50 dark:bg-rose-950/20' : '' }}">
                                @if($canManage)
                                    <td class="py-3 px-3">
                                        @if($isDeletable)
                                            <input type="checkbox" wire:key="rekap-dsk-chk-{{ $b->id }}-{{ $isChecked ? '1' : '0' }}" wire:click="toggleRekapBillSelection('{{ $b->id }}')" @checked($isChecked)
                                                   class="w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                        @else
                                            <span class="text-xs text-slate-300 dark:text-slate-600" title="Sudah ada pembayaran — dilindungi">🔒</span>
                                        @endif
                                    </td>
                                @endif
                                <td class="py-3 px-3 font-bold text-slate-900 dark:text-white">{{ $b->person?->name ?? '-' }}</td>
                                <td class="py-3 px-3 text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $b->period_formatted }}</td>
                                <td class="py-3 px-3 text-xs">{{ $b->person?->gender === 'L' ? 'Putra' : 'Putri' }}</td>
                                <td class="py-3 px-3 text-right font-semibold">Rp {{ number_format((float)$b->amount, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-semibold text-emerald-600">Rp {{ number_format((float)$b->amount_paid, 0, ',', '.') }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                        {{ $b->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($b->status === 'exempt' ? 'bg-indigo-100 text-indigo-700' : ($b->status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700')) }}">
                                        {{ strtoupper($b->status) }}
                                    </span>
                                </td>
                                @if($canManage)
                                    <td class="py-3 px-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button type="button" wire:click="openManageBillModal('{{ $b->id }}')"
                                                    class="text-xs font-bold text-cyan-600 hover:underline">
                                                {{ $isDeletable ? 'Edit' : 'Edit / Void' }}
                                            </button>
                                            @if($isDeletable)
                                                <button type="button" wire:click="deleteUnpaidBill('{{ $b->id }}')"
                                                        class="text-xs font-bold text-rose-600 hover:underline">Hapus</button>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-sm text-slate-500">Belum ada tagihan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($rekapBills, 'links'))
                <div>{{ $rekapBills->links() }}</div>
            @endif
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 5: CONFIG EVENT (BUAT, EDIT, ARSIP, SUSULAN, & HAPUS EVENT)       --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'config_event')
        <div class="space-y-4">
            {{-- Header & Filter Config Event --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-3.5 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">Config Event Pengurus</h2>
                        <p class="text-xs text-slate-500">Buat event baru (atau salin dari Event Santri), edit nama/jatuh tempo, arsipkan event selesai, tambah pengurus susulan, dan kelola tagihan custom/bebas.</p>
                    </div>
                    @if($canManage)
                        <button type="button" wire:click="openCreateEventModal"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-bold shadow-sm shadow-indigo-600/20 active:scale-95 transition-all shrink-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                            <span>Buat Event Pengurus</span>
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 pt-1 border-t border-slate-100 dark:border-slate-800">
                    <input type="text" wire:model.live.debounce.250ms="configEventSearch"
                           placeholder="Cari nama event..."
                           class="col-span-2 sm:flex-1 sm:min-w-[180px] px-3.5 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs sm:text-sm">

                    <select wire:model.live="configEventYearFilter"
                            class="px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                        <option value="">Semua Tahun</option>
                        @foreach($eventAvailableYears as $yr)
                            <option value="{{ $yr }}">Tahun {{ $yr }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="configEventStatusFilter"
                            class="px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                        <option value="active">Event Aktif</option>
                        <option value="archived">Diarsipkan</option>
                        <option value="all">Semua Status</option>
                    </select>
                </div>
            </div>

            {{-- Grid Kartu Daftar Event --}}
            @if($configEventList->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach($configEventList as $ec)
                        @php
                            $isSelectedCfg = $selectedEventConfig && $selectedEventConfig->id === $ec->id;
                            $ecFilters = is_array($ec->target_filters) ? $ec->target_filters : [];
                            $ecGenders = is_array($ecFilters['genders'] ?? null) ? $ecFilters['genders'] : ['L', 'P'];
                            $amtL = (float) ($ecFilters['amount_putra'] ?? $ec->amount);
                            $amtP = (float) ($ecFilters['amount_putri'] ?? $ec->amount);
                            $st   = $eventConfigStats[$ec->id] ?? ['year' => now()->year, 'total_bills' => 0, 'paid_count' => 0, 'unpaid_count' => 0, 'exempt_count' => 0, 'total_billed' => 0, 'total_paid' => 0];
                            $pct  = $st['total_billed'] > 0 ? min(100, round(($st['total_paid'] / $st['total_billed']) * 100)) : ($st['total_bills'] > 0 ? 100 : 0);
                        @endphp
                        <div wire:key="cfgevt-{{ $ec->id }}"
                             class="bg-white dark:bg-slate-900 rounded-2xl border p-4 space-y-3 shadow-xs transition-all {{ $isSelectedCfg ? 'border-indigo-400 ring-1 ring-indigo-300 dark:ring-indigo-800' : 'border-slate-200 dark:border-slate-800' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $ec->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                            {{ $ec->is_active ? 'AKTIF' : 'ARSIP' }}
                                        </span>
                                        <span class="text-[11px] font-bold text-slate-400">{{ $st['year'] }}</span>
                                        @if($ec->due_date_specific)
                                            <span class="text-[11px] text-slate-400">• Tempo {{ $ec->due_date_specific->format('d M Y') }}</span>
                                        @endif
                                    </div>
                                    <h3 class="text-sm sm:text-base font-black text-slate-900 dark:text-white mt-1 truncate">{{ $ec->label }}</h3>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        @if($ecGenders === ['L'])
                                            Putra • Rp {{ number_format($amtL, 0, ',', '.') }}
                                        @elseif($ecGenders === ['P'])
                                            Putri • Rp {{ number_format($amtP, 0, ',', '.') }}
                                        @elseif($amtL === $amtP)
                                            Putra &amp; Putri • Rp {{ number_format($amtL, 0, ',', '.') }}
                                        @else
                                            L: Rp {{ number_format($amtL, 0, ',', '.') }} • P: Rp {{ number_format($amtP, 0, ',', '.') }}
                                        @endif
                                    </div>
                                </div>
                                <span class="text-xs font-black {{ $pct >= 100 ? 'text-emerald-600' : 'text-indigo-600' }} shrink-0">{{ $pct }}%</span>
                            </div>

                            {{-- Progress Bar --}}
                            <div class="space-y-1">
                                <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                    <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}" style="width: {{ $pct }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-500">
                                    <span>{{ $st['paid_count'] }} lunas • {{ $st['unpaid_count'] }} blm bayar • {{ $st['exempt_count'] }} bebas</span>
                                    <span class="font-bold text-slate-700 dark:text-slate-300">Rp {{ number_format($st['total_paid'], 0, ',', '.') }} / {{ number_format($st['total_billed'], 0, ',', '.') }}</span>
                                </div>
                            </div>

                            {{-- Tombol Aksi Event (Grid 2x2 rapi di HP) --}}
                            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" wire:click="openEventInKolektif('{{ $ec->id }}')"
                                        class="px-3 py-2 sm:py-1.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-[11px] font-bold text-center">
                                    Kolektif Bayar
                                </button>
                                <button type="button" wire:click="selectEventConfig('{{ $ec->id }}')"
                                        class="px-3 py-2 sm:py-1.5 rounded-xl {{ $isSelectedCfg ? 'bg-indigo-600 text-white' : 'bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300' }} text-[11px] font-bold text-center">
                                    Peserta ({{ $st['total_bills'] }})
                                </button>
                                @if($canManage)
                                    <button type="button" wire:click="openEditEventModal('{{ $ec->id }}')"
                                            class="px-3 py-2 sm:py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-[11px] font-bold text-center">
                                        Edit / Arsip
                                    </button>
                                @endif
                                <a href="{{ route('print.checklist-pengurus-event', ['configId' => $ec->id, 'gender' => $userGenderScope ?: '']) }}"
                                   target="_blank"
                                   class="{{ !$canManage ? 'col-span-2 sm:col-span-1' : '' }} px-3 py-2 sm:py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-[11px] font-bold text-center">
                                    🖨️ Cetak
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center space-y-3">
                    <div class="text-sm font-black text-slate-700 dark:text-slate-200">Tidak ada event pada filter ini.</div>
                    @if($canManage)
                        <button type="button" wire:click="openCreateEventModal"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">
                            + Buat Event Baru
                        </button>
                    @endif
                </div>
            @endif

            {{-- Panel Kelola Peserta Event Terpilih (Tambah Susulan, Edit Custom/Bebas, Hapus Belum Bayar) --}}
            @if($selectedEventConfig)
                <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-4 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="text-[10px] font-extrabold text-indigo-600 uppercase tracking-wider">Peserta Event Terpilih</span>
                            <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $selectedEventConfig->label }}</h3>
                        </div>
                        @if($canManage)
                            <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2">
                                <button type="button" wire:click="openAddEventMemberModal"
                                        class="px-3.5 py-2.5 sm:py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold text-center">
                                    + Tambah Pengurus Susulan
                                </button>
                                @if($eventSummary['count_deletable'] > 0)
                                    <button type="button" wire:click="openEventBulkDeleteModal('event_all_unpaid')"
                                            class="px-3.5 py-2.5 sm:py-2 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs font-bold text-center">
                                        Hapus Belum Bayar ({{ $eventSummary['count_deletable'] }})
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                        <input type="text" wire:model.live.debounce.300ms="eventSearch"
                               placeholder="Cari peserta..."
                               class="col-span-2 sm:flex-1 sm:min-w-[160px] px-3.5 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs">
                        @if(!$userGenderScope)
                            <select wire:model.live="eventGenderFilter" class="px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                                <option value="">Semua Unit</option>
                                <option value="L">Putra (L)</option>
                                <option value="P">Putri (P)</option>
                            </select>
                        @endif
                        <select wire:model.live="eventStatusFilter" class="{{ $userGenderScope ? 'col-span-2 sm:col-span-1' : '' }} px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                            <option value="">Semua Status</option>
                            <option value="unpaid">Belum Bayar</option>
                            <option value="partial">Cicilan</option>
                            <option value="paid">Lunas</option>
                            <option value="exempt">Bebas</option>
                        </select>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200/80 dark:border-slate-800 rounded-2xl overflow-hidden">
                        @forelse($eventBills as $eb)
                            @php $rem = max(0.0, (float)$eb->amount - (float)$eb->amount_paid); @endphp
                            <div wire:key="cfgevt-bill-{{ $eb->id }}" class="p-3 sm:px-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white dark:bg-slate-900">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-bold text-slate-400 w-5">{{ ($eventBills->firstItem() ?? 1) + $loop->index }}.</span>
                                        <span class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $eb->person?->name ?? '-' }}</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $eb->person?->gender === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }}">{{ $eb->person?->gender }}</span>
                                    </div>
                                    <div class="text-xs text-slate-500 pl-6">
                                        Nominal Rp {{ number_format((float)$eb->amount, 0, ',', '.') }}
                                        @if((float)$eb->amount_paid > 0)
                                            • Terbayar Rp {{ number_format((float)$eb->amount_paid, 0, ',', '.') }}
                                        @endif
                                        @if($eb->notes)
                                            • <span class="italic">{{ $eb->notes }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center justify-end gap-2 pl-6 sm:pl-0 shrink-0">
                                    @if($eb->status === 'paid')
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Lunas</span>
                                    @elseif($eb->status === 'exempt')
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-700">Bebas</span>
                                    @elseif($eb->status === 'partial')
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700">Sisa Rp {{ number_format($rem, 0, ',', '.') }}</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700">Belum Bayar</span>
                                    @endif

                                    @if($canManage)
                                        <button type="button" wire:click="openManageBillModal('{{ $eb->id }}')"
                                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold">
                                            Edit / Custom / Void
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-sm text-slate-500">Belum ada peserta pada event ini sesuai filter.</div>
                        @endforelse
                    </div>

                    @if(method_exists($eventBills, 'links'))
                        <div>{{ $eventBills->links() }}</div>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 3: DATA & KURASI PENGURUS                                         --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'pengurus')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6">
            {{-- Daftar Pengurus Terdaftar --}}
            <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">Daftar Pengurus Terdaftar</h2>
                    <p class="text-xs text-slate-500">Status kepengurusan terpisah dari status aktif login akun <code>elvith.id</code>.</p>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                    <input type="text" wire:model.live.debounce.300ms="pengurusSearch" placeholder="Cari pengurus..."
                           class="col-span-2 sm:flex-1 sm:min-w-[160px] px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs">
                    @if(!$userGenderScope)
                        <select wire:model.live="pengurusGenderFilter" class="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                            <option value="">Putra &amp; Putri</option>
                            <option value="L">Putra (L)</option>
                            <option value="P">Putri (P)</option>
                        </select>
                    @endif
                    <select wire:model.live="pengurusStatusFilter" class="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                        <option value="aktif">Aktif</option>
                        <option value="bebas">Bebas Syahriah</option>
                        <option value="demisioner">Demisioner</option>
                        <option value="all">Semua</option>
                    </select>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($registeredPengurus as $p)
                        @php
                            $pRole = $p->pengurusRoles->first();
                            $isActiveRole = (bool) $pRole?->is_active;
                            $isWaived = in_array($p->id, $waivedPersonIds, true);
                            $isAlsoSantri = $p->activeRoles->contains('role_type', 'santri');
                        @endphp
                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-sm text-slate-900 dark:text-white">{{ $p->name }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $p->gender === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }}">{{ $p->gender }}</span>
                                    @if($isAlsoSantri)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Eks-Santri</span>
                                    @endif
                                    @if(!$isActiveRole)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">Demisioner</span>
                                    @elseif($isWaived)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">Bebas</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Wajib</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 mt-1 break-all sm:break-normal">
                                    Dilantik {{ $pRole?->valid_from?->format('d M Y') ?? '-' }}
                                    @if($p->userAccount)
                                        • {{ $p->userAccount->email }} ({{ $p->userAccount->is_active ? 'Aktif' : 'Belum Aktif' }})
                                    @else
                                        • Manual
                                    @endif
                                </div>
                            </div>

                            @if($canManage)
                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    @if($isActiveRole && !$isWaived)
                                        <button type="button" wire:click="setPengurusStatus('{{ $p->id }}', 'bebas')"
                                                class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold">Set Bebas</button>
                                    @elseif($isActiveRole && $isWaived)
                                        <button type="button" wire:click="setPengurusStatus('{{ $p->id }}', 'wajib')"
                                                class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold">Set Wajib</button>
                                    @else
                                        <button type="button" wire:click="setPengurusStatus('{{ $p->id }}', 'wajib')"
                                                class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold">Aktifkan Lagi</button>
                                    @endif
                                    <button type="button" wire:click="openEditPengurusModal('{{ $p->id }}')"
                                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold">Edit</button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-slate-500">Belum ada pengurus terdaftar pada filter ini.</div>
                    @endforelse
                </div>

                @if(method_exists($registeredPengurus, 'links'))
                    <div>{{ $registeredPengurus->links() }}</div>
                @endif
            </div>

            {{-- Kurasi dari Akun Users Production --}}
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">Kurasi dari Akun Users</h2>
                    <p class="text-xs text-slate-500">Pilih manual akun <code>elvith.id</code> (aktif maupun belum aktif login) untuk didaftarkan.</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" wire:model.live.debounce.300ms="userSearch" placeholder="Cari nama / email / username..."
                           class="flex-1 px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs">
                    <select wire:model.live="userActiveFilter" class="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                        <option value="all">Semua Akun</option>
                        <option value="inactive">Belum Aktif Login</option>
                        <option value="active">Aktif Login</option>
                    </select>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-[460px] overflow-y-auto">
                    @forelse($uncuratedUsers as $u)
                        <div class="py-3 flex items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $u->name }}</span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Belum Aktif' }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $u->email }}</div>
                                @if($u->roles->isNotEmpty())
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @foreach($u->roles as $r)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-semibold text-slate-600 dark:text-slate-300">{{ $r->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @if($canManage)
                                <button type="button" wire:click="openCurateFromUser('{{ $u->id }}')"
                                        class="px-3 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold shrink-0 active:scale-95 transition-all">
                                    Angkat
                                </button>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-500">Semua akun sesuai filter sudah masuk daftar pengurus.</div>
                    @endforelse
                </div>

                @if(method_exists($uncuratedUsers, 'links'))
                    <div>{{ $uncuratedUsers->links() }}</div>
                @endif
            </div>
        </div>
    @endif

    {{-- Tombol Melayang "Kembali ke Atas" saat scroll panjang di HP --}}
    <button type="button"
            x-show="showTop"
            x-transition.opacity.duration.200ms
            x-cloak
            x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            aria-label="Kembali ke atas"
            class="fixed right-3.5 bottom-24 lg:bottom-6 z-30 inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-full bg-white/95 dark:bg-slate-800/95 backdrop-blur-md text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 shadow-lg text-xs font-extrabold active:scale-95 transition-all">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
        <span>Atas</span>
    </button>

    {{-- ===================================================================== --}}
    {{-- MODAL: KONFIRMASI PEMBAYARAN KASIR DETAIL                             --}}
    {{-- ===================================================================== --}}
    @if($showKasirConfirmModal && !empty($kasirConfirmSummary))
        <div wire:click.self="closeKasirConfirmModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6 space-y-4 max-h-[90vh] overflow-y-auto shadow-2xl">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto -mt-1 sm:hidden"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 uppercase">Konfirmasi Pembayaran Kasir</span>
                        <h3 class="text-lg font-black text-slate-900 dark:text-white mt-1">{{ $kasirConfirmSummary['person_name'] ?? '-' }}</h3>
                        <p class="text-xs text-slate-500">{{ $kasirConfirmSummary['gender_label'] ?? '' }} • {{ $kasirConfirmSummary['method_label'] ?? '' }}</p>
                    </div>
                    <button type="button" wire:click="closeKasirConfirmModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2 max-h-52 overflow-y-auto">
                    @foreach(($kasirConfirmSummary['items'] ?? []) as $item)
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-700 dark:text-slate-300 truncate">
                                {{ $item['label'] }}
                                @if(!empty($item['is_partial']))
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[9px] font-bold ml-1">Parsial</span>
                                @endif
                            </span>
                            <span class="font-bold text-slate-900 dark:text-white shrink-0">Rp {{ number_format((float)$item['amount'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 flex items-center justify-between">
                    <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">Total Dibayar ({{ $kasirConfirmSummary['count'] ?? 0 }} tagihan)</span>
                    <span class="text-base font-black text-emerald-700 dark:text-emerald-200">Rp {{ number_format((float)($kasirConfirmSummary['total_amount'] ?? 0), 0, ',', '.') }}</span>
                </div>

                @if(!empty($kasirConfirmSummary['notes']))
                    <div class="text-xs text-slate-500">
                        Catatan: <strong class="text-slate-700 dark:text-slate-300">{{ $kasirConfirmSummary['notes'] }}</strong>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <button type="button" wire:click="closeKasirConfirmModal"
                            class="py-3 sm:py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">
                        Batal
                    </button>
                    <button type="button" wire:click="processPayment" wire:loading.attr="disabled"
                            class="py-3 sm:py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm active:scale-95 transition-all">
                        Ya, Simpan Pembayaran
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: KELOLA TAGIHAN & PEMBAYARAN (EDIT, VOID / BATALKAN, HAPUS)     --}}
    {{-- ===================================================================== --}}
    @if($showManageBillModal && $managedBill)
        @php
            $managedHasPayments = $managedBill->payments->isNotEmpty() || (float)$managedBill->amount_paid > 0;
        @endphp
        <div wire:click.self="closeManageBillModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-lg w-full max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 pt-3.5 pb-3 sm:px-6 sm:pt-5 border-b border-slate-100 dark:border-slate-800 shrink-0">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto mb-2.5 sm:hidden"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase
                                    {{ $managedBill->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($managedBill->status === 'exempt' ? 'bg-indigo-100 text-indigo-700' : ($managedBill->status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700')) }}">
                                    {{ strtoupper($managedBill->status) }}
                                </span>
                                <span class="text-xs font-bold text-slate-500 truncate">
                                    {{ $managedBill->bill_type === 'event_pengurus' ? ($managedBill->config?->label ?? 'Event Pengurus') : $managedBill->period_formatted }}
                                </span>
                            </div>
                            <h3 class="text-lg font-black text-slate-900 dark:text-white mt-1 truncate">{{ $managedBill->person?->name ?? '-' }}</h3>
                            <p class="text-xs text-slate-500">
                                Tagihan: <strong>Rp {{ number_format((float)$managedBill->amount, 0, ',', '.') }}</strong> •
                                Terbayar: <strong class="text-emerald-600">Rp {{ number_format((float)$managedBill->amount_paid, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                        <button type="button" wire:click="closeManageBillModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                    </div>
                </div>
                <div class="p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6 space-y-4 overflow-y-auto flex-1">

                {{-- Section A: Riwayat Pembayaran (Edit / Batalkan Void) --}}
                @if($managedBill->payments->isNotEmpty())
                    <div class="space-y-2.5">
                        <div class="text-[11px] font-extrabold text-slate-400 uppercase tracking-wider">Pembayaran Tercatat</div>

                        @foreach($managedBill->payments as $pay)
                            @php
                                $canModifyThisPayment = $canVoidGeneral;
                            @endphp
                            <div class="p-3.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-sm font-black text-emerald-600">Rp {{ number_format((float)$pay->amount_paid, 0, ',', '.') }}</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            {{ strtoupper($pay->payment_method) }} • {{ $pay->payment_date?->format('d M Y') }}
                                            @if($pay->receipt_no)
                                                • {{ $pay->receipt_no }}
                                            @endif
                                        </div>
                                        @if($pay->notes)
                                            <div class="text-[11px] text-slate-500 italic mt-0.5">"{{ $pay->notes }}"</div>
                                        @endif
                                    </div>
                                    @if($pay->receipt_no)
                                        <a href="{{ route('bukti-bayar.kuitansi', $pay->receipt_no) }}" target="_blank"
                                           class="px-2.5 py-1 rounded-lg bg-cyan-50 dark:bg-cyan-950 text-cyan-700 dark:text-cyan-300 text-[11px] font-bold shrink-0">Kuitansi</a>
                                    @endif
                                </div>

                                @if($canModifyThisPayment && $editingPaymentId !== $pay->id && $voidingPaymentId !== $pay->id)
                                    <div class="flex flex-wrap gap-2 pt-1">
                                        <button type="button" wire:click="startEditPayment('{{ $pay->id }}')"
                                                class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold hover:border-cyan-400">
                                            Edit Pembayaran
                                        </button>
                                        <button type="button" wire:click="startVoidPayment('{{ $pay->id }}')"
                                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-900 text-xs font-bold">
                                            Batalkan (Void)
                                        </button>
                                    </div>
                                @elseif(!$canModifyThisPayment)
                                    <div class="text-[11px] text-slate-400 pt-1">
                                        🔒 Memerlukan izin <code>void-tagihan-pengurus</code> di Role &amp; Permission Manager untuk mengedit atau membatalkan pembayaran.
                                    </div>
                                @endif

                                {{-- Form Inline Edit Pembayaran --}}
                                @if($editingPaymentId === $pay->id)
                                    <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-cyan-300 dark:border-cyan-800 space-y-2.5">
                                        <div class="text-xs font-extrabold text-cyan-700 dark:text-cyan-300">Edit Detail Pembayaran</div>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Nominal Bayar (Rp)</label>
                                                <input type="number" min="1" wire:model="editPaymentAmount"
                                                       class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-bold">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Metode</label>
                                                <select wire:model="editPaymentMethod"
                                                        class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold">
                                                    <option value="cash">Tunai</option>
                                                    <option value="transfer">Transfer</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Tanggal Bayar</label>
                                                <input type="date" wire:model="editPaymentDate"
                                                       class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Catatan</label>
                                                <input type="text" wire:model="editPaymentNotes"
                                                       class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs">
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2 pt-1">
                                            <button type="button" wire:click="cancelEditPayment" class="py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold">Batal</button>
                                            <button type="button" wire:click="savePaymentEdit" class="py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold">Simpan Pembayaran</button>
                                        </div>
                                    </div>
                                @endif

                                {{-- Form Inline Konfirmasi Void --}}
                                @if($voidingPaymentId === $pay->id)
                                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 space-y-2.5">
                                        <div class="text-xs font-extrabold text-rose-700 dark:text-rose-300">Konfirmasi Batalkan (Void) Pembayaran</div>
                                        <p class="text-[11px] text-rose-700/90 dark:text-rose-300/90">
                                            Pembayaran Rp {{ number_format((float)$pay->amount_paid, 0, ',', '.') }} akan dihapus dari kas &amp; Settlement, status tagihan kembali <strong>UNPAID</strong> agar bisa diedit atau dihapus, dan aksi ini dicatat di Audit Log.
                                        </p>
                                        <input type="text" wire:model="voidReason" placeholder="Alasan pembatalan (opsional, misal: salah centang)"
                                               class="w-full px-3 py-2 rounded-xl border border-rose-200 dark:border-rose-800 bg-white dark:bg-slate-900 text-xs">
                                        <div class="grid grid-cols-2 gap-2">
                                            <button type="button" wire:click="cancelVoidPayment" class="py-2 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold">Kembali</button>
                                            <button type="button" wire:click="executeVoidPayment" class="py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold">Ya, Batalkan (Void)</button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Section B: Edit Nominal & Status Tagihan --}}
                <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div class="text-[11px] font-extrabold text-slate-400 uppercase tracking-wider">Edit Detail Tagihan</div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Nominal Tagihan (Rp)</label>
                            <input type="number" min="0" step="1000" wire:model="editBillAmount"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Status Tagihan</label>
                            <select wire:model="editBillStatus" @disabled($managedHasPayments)
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold disabled:opacity-60">
                                <option value="unpaid">Wajib Bayar</option>
                                <option value="exempt">Bebas Syahriah (Rp 0)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan Tagihan</label>
                        <input type="text" wire:model="editBillNotes" placeholder="Catatan opsional..."
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs">
                    </div>

                    @if($managedHasPayments)
                        <p class="text-[11px] text-amber-700 dark:text-amber-400">
                            ℹ️ Untuk menghapus tagihan atau mengubahnya menjadi <strong>Bebas</strong>, batalkan (Void) pembayarannya di atas terlebih dahulu.
                        </p>
                    @endif

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
                        @if(!$managedHasPayments)
                            <button type="button" wire:click="deleteManagedBill"
                                    class="px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs font-bold">
                                Hapus Tagihan Ini
                            </button>
                        @else
                            <span></span>
                        @endif

                        <div class="grid grid-cols-2 sm:flex gap-2">
                            <button type="button" wire:click="closeManageBillModal" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">Tutup</button>
                            <button type="button" wire:click="saveBillEdit" class="px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold">Simpan Tagihan</button>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: KONFIRMASI SETORAN KOLEKTIF PENGURUS (FIFO)                    --}}
    {{-- ===================================================================== --}}
    @if($showKolektifConfirmModal)
        <div wire:click.self="closeKolektifConfirmModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full max-h-[90vh] overflow-y-auto p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6 space-y-4 shadow-2xl">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto -mt-1 sm:hidden"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 uppercase">Konfirmasi Setoran Kolektif</span>
                        <h3 class="text-lg font-black text-slate-900 dark:text-white mt-1">Catat Pembayaran Massal</h3>
                    </div>
                    <button type="button" wire:click="closeKolektifConfirmModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                </div>

                <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-emerald-700 dark:text-emerald-300">Jumlah pengurus:</span>
                        <span class="font-black text-emerald-900 dark:text-emerald-200">{{ $kolektifSummary['count_persons'] }} orang</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-emerald-700 dark:text-emerald-300">Total lembar bulan:</span>
                        <span class="font-black text-emerald-900 dark:text-emerald-200">{{ $kolektifSummary['count_bills'] }} bulan</span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-emerald-200 dark:border-emerald-800 text-sm">
                        <span class="font-bold text-emerald-800 dark:text-emerald-300">Total Setoran:</span>
                        <span class="font-black text-emerald-700 dark:text-emerald-200">Rp {{ number_format($kolektifSummary['total_amount'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Metode Pembayaran</label>
                        <select wire:model="kolektifPayMethod" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            <option value="cash">Tunai (Kasir)</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan Setoran (Opsional)</label>
                        <input type="text" wire:model="kolektifNotes" placeholder="Contoh: Setoran rapat pengurus..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                    </div>
                </div>

                <p class="text-[11px] text-slate-500">Setiap pengurus otomatis mendapatkan nomor kuitansi terpisah dan langsung tercatat di Rekap Settlement.</p>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <button type="button" wire:click="closeKolektifConfirmModal"
                            class="py-3 sm:py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">
                        Batal
                    </button>
                    <button type="button" wire:click="processKolektifPayment" wire:loading.attr="disabled"
                            class="py-3 sm:py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm active:scale-95 transition-all">
                        Ya, Catat Sekarang
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: KONFIRMASI HAPUS MASSAL (CHECKBOX / BATCH PERIODE)             --}}
    {{-- ===================================================================== --}}
    @if($showBulkDeleteModal)
        <div wire:click.self="closeBulkDeleteModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full max-h-[90vh] overflow-y-auto p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6 space-y-4 shadow-2xl">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto -mt-1 sm:hidden"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700 uppercase">Konfirmasi Hapus Massal</span>
                        <h3 class="text-lg font-black text-slate-900 dark:text-white mt-1">{{ $bulkDeletePreview['label'] ?? 'Hapus Tagihan' }}</h3>
                    </div>
                    <button type="button" wire:click="closeBulkDeleteModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                </div>

                <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-rose-700 dark:text-rose-300">Tagihan akan dihapus:</span>
                        <span class="font-black text-rose-700 dark:text-rose-200">{{ number_format((int)($bulkDeletePreview['deletable_count'] ?? 0)) }} lembar</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-rose-700 dark:text-rose-300">Total nominal dihapus:</span>
                        <span class="font-black text-rose-700 dark:text-rose-200">Rp {{ number_format((float)($bulkDeletePreview['total_amount'] ?? 0), 0, ',', '.') }}</span>
                    </div>
                </div>

                @if((int)($bulkDeletePreview['protected_count'] ?? 0) > 0)
                    <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-xs text-emerald-800 dark:text-emerald-300">
                        <strong>🔒 {{ number_format((int)$bulkDeletePreview['protected_count']) }} tagihan otomatis dilindungi</strong> karena sudah memiliki pembayaran (lunas / sebagian) dan tidak akan ikut terhapus.
                    </div>
                @else
                    <p class="text-xs text-slate-500">Hanya tagihan yang belum memiliki pembayaran sama sekali yang akan dihapus. Setelah dihapus, Anda dapat memperbaiki tarif lalu melakukan generate ulang.</p>
                @endif

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <button type="button" wire:click="closeBulkDeleteModal"
                            class="py-3 sm:py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">
                        Batal
                    </button>
                    <button type="button" wire:click="executeBulkDelete" wire:loading.attr="disabled"
                            class="py-3 sm:py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-sm active:scale-95 transition-all">
                        Ya, Hapus Sekarang
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: KURASI / ANGKAT PENGURUS (Bottom-sheet nyaman di HP)           --}}
    {{-- ===================================================================== --}}
    @if($showCurateModal)
        <div wire:click.self="closeCurateModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-lg w-full max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 pt-3.5 pb-3 sm:px-6 sm:pt-5 border-b border-slate-100 dark:border-slate-800 shrink-0">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto mb-2.5 sm:hidden"></div>
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">
                            {{ $curateSource === 'user' ? 'Daftarkan Akun sebagai Pengurus' : 'Tambah Pengurus Baru' }}
                        </h3>
                        <button type="button" wire:click="closeCurateModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                    </div>
                </div>
                <div class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1">

                @if($curateSource === 'user')
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs">
                        <div class="font-bold text-slate-900 dark:text-white">{{ $curateName }} ({{ $curateEmail }})</div>
                        <div class="text-slate-500 mt-0.5">Status login: <strong>{{ $curateUserIsActive ? 'Aktif' : 'Belum Aktif (tetap bisa dicatat syahriahnya)' }}</strong></div>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="$set('curateLinkMode', 'new')"
                            class="p-3 rounded-2xl border text-left text-xs font-bold transition-all {{ $curateLinkMode === 'new' ? 'border-cyan-500 bg-cyan-50 dark:bg-cyan-950/30 text-cyan-800 dark:text-cyan-300' : 'border-slate-200 dark:border-slate-800 text-slate-600' }}">
                        Profil Pengurus Baru
                        <span class="block text-[10px] font-normal mt-0.5 opacity-80">Bukan dari santri aktif</span>
                    </button>
                    <button type="button" wire:click="$set('curateLinkMode', 'link_santri')"
                            class="p-3 rounded-2xl border text-left text-xs font-bold transition-all {{ $curateLinkMode === 'link_santri' ? 'border-cyan-500 bg-cyan-50 dark:bg-cyan-950/30 text-cyan-800 dark:text-cyan-300' : 'border-slate-200 dark:border-slate-800 text-slate-600' }}">
                        Tautkan ke Santri
                        <span class="block text-[10px] font-normal mt-0.5 opacity-80">Tunggakan lama utuh</span>
                    </button>
                </div>

                @if($curateLinkMode === 'link_santri')
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400">Cari &amp; Pilih Data Santri</label>
                        <input type="text" wire:model.live.debounce.300ms="curateSantriSearch" placeholder="Ketik nama santri..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                        <div class="max-h-40 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-xl">
                            @forelse($santriLinkOptions as $s)
                                <button type="button" wire:click="selectSantriForLink('{{ $s->id }}')"
                                        class="w-full text-left px-3 py-2.5 text-xs flex items-center justify-between {{ $curateSelectedSantriId === $s->id ? 'bg-cyan-50 dark:bg-cyan-950/40 font-bold text-cyan-800 dark:text-cyan-300' : 'hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                                    <span>{{ $s->name }} ({{ $s->gender }})</span>
                                    <span class="text-[10px] text-slate-500">{{ $s->activeRoomAssignment?->room?->dormitory?->name ?? 'Santri' }}</span>
                                </button>
                            @empty
                                <div class="p-3 text-center text-xs text-slate-500">Santri tidak ditemukan.</div>
                            @endforelse
                        </div>
                        @error('curateSelectedSantriId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                @else
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Nama Lengkap Pengurus</label>
                            <input type="text" wire:model="curateName"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                            @error('curateName') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Unit / Gender</label>
                                <select wire:model="curateGender" @disabled($userGenderScope !== null)
                                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                                    @if(!$userGenderScope || $userGenderScope === 'L')
                                        <option value="L">Putra (L)</option>
                                    @endif
                                    @if(!$userGenderScope || $userGenderScope === 'P')
                                        <option value="P">Putri (P)</option>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">No. HP / WA</label>
                                <input type="text" wire:model="curatePhone" placeholder="08..."
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                            </div>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Tanggal Pelantikan</label>
                        <input type="date" wire:model="curateValidFrom"
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Status Syahriah</label>
                        <select wire:model.live="curateBillingStatus"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            <option value="wajib">Wajib Bayar</option>
                            <option value="bebas">Bebas (Gratis)</option>
                        </select>
                    </div>
                </div>

                @if($curateBillingStatus === 'bebas')
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Alasan Bebas Syahriah</label>
                        <input type="text" wire:model="curateWaivedNotes" placeholder="Contoh: Pengurus Inti / Khadim"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                    </div>
                @endif

                @if($curateLinkMode === 'link_santri')
                    <label class="flex items-start gap-2.5 p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 text-xs cursor-pointer">
                        <input type="checkbox" wire:model="curateSwitchCurrentMonth" class="mt-0.5 w-4 h-4 rounded border-amber-400 text-amber-600 shrink-0">
                        <span>
                            <strong class="block text-amber-900 dark:text-amber-300">Alihkan Syahriah Santri mulai bulan pelantikan &amp; seterusnya</strong>
                            <span class="text-amber-700 dark:text-amber-400">Tagihan santri pada bulan pelantikan hingga bulan-bulan ke depan yang sudah terlanjur terbit (jika belum dibayar) otomatis dibatalkan &amp; dialihkan ke Syahriah Pengurus. Tunggakan bulan sebelumnya tetap utuh, dan tagihan yang sudah dibayar di muka tetap dilindungi.</span>
                        </span>
                    </label>
                @endif

                </div>
                <div class="px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-4 border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0 grid grid-cols-2 gap-2.5">
                    <button type="button" wire:click="closeCurateModal" class="py-3 sm:py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">Batal</button>
                    <button type="button" wire:click="saveCuratedPengurus" class="py-3 sm:py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold">Simpan Pengurus</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: EDIT PENGURUS TERDAFTAR                                        --}}
    {{-- ===================================================================== --}}
    @if($showEditModal)
        <div wire:click.self="$set('showEditModal', false)" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 pt-3.5 pb-3 sm:px-6 sm:pt-5 border-b border-slate-100 dark:border-slate-800 shrink-0">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto mb-2.5 sm:hidden"></div>
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">Edit Data Pengurus</h3>
                        <button type="button" wire:click="$set('showEditModal', false)" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                    </div>
                </div>

                <div class="p-5 sm:p-6 space-y-3 overflow-y-auto flex-1">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Nama Lengkap</label>
                        <input type="text" wire:model="editName" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Unit / Gender</label>
                            <select wire:model="editGender" @disabled($userGenderScope !== null) class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                                @if(!$userGenderScope || $userGenderScope === 'L')
                                    <option value="L">Putra (L)</option>
                                @endif
                                @if(!$userGenderScope || $userGenderScope === 'P')
                                    <option value="P">Putri (P)</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Tanggal Pelantikan</label>
                            <input type="date" wire:model="editValidFrom" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Status Syahriah / Kepengurusan</label>
                        <select wire:model.live="editStatus" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            <option value="wajib">Aktif — Wajib Syahriah</option>
                            <option value="bebas">Aktif — Bebas Syahriah (Gratis)</option>
                            <option value="demisioner">Demisioner / Non-Aktif</option>
                        </select>
                    </div>
                    @if($editStatus === 'bebas')
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan Bebas Syahriah</label>
                            <input type="text" wire:model="editWaivedNotes" placeholder="Alasan bebas syahriah..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                        </div>
                    @endif
                    @if($editStatus === 'demisioner')
                        <div class="space-y-2.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Tanggal Efektif Demisioner</label>
                                <input type="date" wire:model="editDemisionerDate" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                            </div>
                            <label class="flex items-start gap-2.5 p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 text-xs cursor-pointer">
                                <input type="checkbox" wire:model="editCancelFutureBills" class="mt-0.5 w-4 h-4 rounded border-amber-400 text-amber-600 shrink-0">
                                <span>
                                    <strong class="block text-amber-900 dark:text-amber-300">Batalkan tagihan bulan-bulan setelah demisioner</strong>
                                    <span class="text-amber-700 dark:text-amber-400">Tagihan Syahriah Pengurus pada bulan setelah tanggal demisioner yang masih belum dibayar otomatis dibatalkan. Tunggakan sebelum demisioner tetap utuh.</span>
                                </span>
                            </label>
                        </div>
                    @endif
                </div>

                <div class="px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-4 border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0 grid grid-cols-2 gap-2.5">
                    <button type="button" wire:click="$set('showEditModal', false)" class="py-3 sm:py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">Batal</button>
                    <button type="button" wire:click="saveEditPengurus" class="py-3 sm:py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold">Simpan Perubahan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: BUAT EVENT / INSIDENTAL PENGURUS                               --}}
    {{-- ===================================================================== --}}
    @if($showCreateEventModal)
        <div wire:click.self="closeCreateEventModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-lg w-full max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 pt-3.5 pb-3 sm:px-6 sm:pt-5 border-b border-slate-100 dark:border-slate-800 shrink-0">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto mb-2.5 sm:hidden"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-700 uppercase">Event / Insidental Pengurus</span>
                            <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white mt-1">Buat Tagihan Event Baru</h3>
                        </div>
                        <button type="button" wire:click="closeCreateEventModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                    </div>
                </div>
                <div class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1">

                {{-- Salin Cepat dari Event Santri --}}
                @if($santriEventConfigs->isNotEmpty())
                    <div class="p-3.5 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900 space-y-2.5">
                        <label class="block text-xs font-extrabold text-indigo-800 dark:text-indigo-300">Salin Cepat dari Event Santri (Opsional)</label>
                        <select wire:model.live="newEventSourceSantriId"
                                class="w-full px-3 py-2 rounded-xl border border-indigo-200 dark:border-indigo-800 bg-white dark:bg-slate-900 text-xs sm:text-sm font-semibold">
                            <option value="">-- Buat baru dari nol (tidak menyalin) --</option>
                            @foreach($santriEventConfigs as $sc)
                                <option value="{{ $sc->id }}">{{ $sc->label }} (Rp {{ number_format((float)$sc->amount, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                        @if($newEventSourceSantriId !== '')
                            <label class="flex items-start gap-2 text-[11px] text-indigo-900 dark:text-indigo-200 cursor-pointer">
                                <input type="checkbox" wire:model="newEventExcludeSourceSantri" class="mt-0.5 w-4 h-4 rounded border-indigo-400 text-indigo-600 shrink-0">
                                <span>
                                    <strong>Cegah tagihan ganda:</strong> otomatis aktifkan <em>Kecualikan Pengurus Aktif</em> di Event Santri sumber &amp; batalkan tagihan event santri pengurus yang belum dibayar.
                                </span>
                            </label>
                        @endif
                    </div>
                @endif

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Nama Event Pengurus</label>
                        <input type="text" wire:model="newEventLabel" placeholder="Contoh: Akhirussanah 2026 (Pengurus)"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                        @error('newEventLabel') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Tahun</label>
                            <input type="number" min="2020" max="2100" wire:model="newEventYear"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Jatuh Tempo (Opsional)</label>
                            <input type="date" wire:model="newEventDueDate"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                        </div>
                    </div>

                    {{-- Unit & Nominal --}}
                    @php
                        $activeEventGenders = $userGenderScope ? [$userGenderScope] : $newEventGenders;
                        $evtHasL = in_array('L', $activeEventGenders, true);
                        $evtHasP = in_array('P', $activeEventGenders, true);
                        $evtBothGenders = $evtHasL && $evtHasP;
                    @endphp

                    @if(!$userGenderScope)
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-600 dark:text-slate-400">Unit:</span>
                                <button type="button" wire:click="toggleNewEventGender('L')"
                                        class="px-3 py-1 rounded-lg text-xs font-bold border transition-all {{ $evtHasL ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-50 dark:bg-slate-800 text-slate-500 border-slate-200 dark:border-slate-700' }}">
                                    Putra (L)
                                </button>
                                <button type="button" wire:click="toggleNewEventGender('P')"
                                        class="px-3 py-1 rounded-lg text-xs font-bold border transition-all {{ $evtHasP ? 'bg-pink-600 text-white border-pink-600' : 'bg-slate-50 dark:bg-slate-800 text-slate-500 border-slate-200 dark:border-slate-700' }}">
                                    Putri (P)
                                </button>
                            </div>
                            @if($evtBothGenders)
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" wire:model.live="newEventSameAmount" class="w-4 h-4 rounded border-slate-300 text-indigo-600">
                                    <span>Nominal Putra &amp; Putri sama</span>
                                </label>
                            @endif
                        </div>
                    @endif

                    @if($evtBothGenders && !$newEventSameAmount)
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-blue-600 dark:text-blue-400 mb-1">Nominal Putra (Rp)</label>
                                <input type="number" min="0" step="1000" wire:model="newEventAmountPutra"
                                       class="w-full px-3 py-2.5 rounded-xl border border-blue-200 dark:border-blue-800 bg-slate-50 dark:bg-slate-950 text-sm font-black">
                                @error('newEventAmountPutra') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-pink-600 dark:text-pink-400 mb-1">Nominal Putri (Rp)</label>
                                <input type="number" min="0" step="1000" wire:model="newEventAmountPutri"
                                       class="w-full px-3 py-2.5 rounded-xl border border-pink-200 dark:border-pink-800 bg-slate-50 dark:bg-slate-950 text-sm font-black">
                                @error('newEventAmountPutri') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    @elseif($evtHasP && !$evtHasL)
                        <div>
                            <label class="block text-xs font-bold text-pink-600 dark:text-pink-400 mb-1">Nominal Iuran Event — Pengurus Putri (Rp)</label>
                            <input type="number" min="0" step="1000" wire:model="newEventAmountPutri"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-pink-200 dark:border-pink-800 bg-slate-50 dark:bg-slate-950 text-sm font-black">
                            @error('newEventAmountPutri') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            <p class="text-[11px] text-slate-400 mt-1">Bisa diubah custom per orang atau diset Bebas setelah event dibuat.</p>
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-bold {{ $evtBothGenders ? 'text-slate-600 dark:text-slate-400' : 'text-blue-600 dark:text-blue-400' }} mb-1">
                                Nominal Iuran Event {{ $evtBothGenders ? '— Putra & Putri' : '— Pengurus Putra' }} (Rp)
                            </label>
                            <input type="number" min="0" step="1000" wire:model="newEventAmountPutra"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-black">
                            @error('newEventAmountPutra') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            <p class="text-[11px] text-slate-400 mt-1">Bisa diubah custom per orang atau diset Bebas setelah event dibuat.</p>
                        </div>
                    @endif

                    {{-- Target Pengurus --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Target Pengurus</label>
                        <select wire:model.live="newEventTargetMode"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            <option value="all_active">Semua Pengurus Aktif (termasuk yg bebas syahriah bulanan)</option>
                            <option value="wajib_only">Hanya Pengurus Wajib Syahriah Bulanan</option>
                            <option value="manual">Pilih Manual Pengurus Tertentu</option>
                        </select>
                    </div>

                    @if($newEventTargetMode === 'manual')
                        <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Pilih Pengurus ({{ count($newEventManualPersonIds) }} dipilih)</span>
                                <div class="flex items-center gap-2 text-[11px] font-bold">
                                    @if($manualEventPengurusOptions->isNotEmpty())
                                        <button type="button" wire:click="selectAllManualEventPengurus(@js($manualEventPengurusOptions->pluck('id')->all()))" class="text-indigo-600 hover:underline">Pilih Semua</button>
                                    @endif
                                    @if(count($newEventManualPersonIds) > 0)
                                        <button type="button" wire:click="clearManualEventPengurus" class="text-rose-600 hover:underline">Bersihkan</button>
                                    @endif
                                </div>
                            </div>
                            <input type="text" wire:model.live.debounce.250ms="newEventManualSearch"
                                   placeholder="Cari nama pengurus..."
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                            <div class="max-h-40 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($manualEventPengurusOptions as $mp)
                                    @php $isMP = in_array((string)$mp->id, $newEventManualPersonIds, true); @endphp
                                    <button type="button"
                                            wire:key="evt-man-{{ $mp->id }}-{{ $isMP ? '1' : '0' }}"
                                            wire:click="toggleNewEventManualPerson('{{ $mp->id }}')"
                                            class="w-full flex items-center justify-between gap-2 py-2 px-2 text-left text-xs hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg">
                                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $mp->name }} ({{ $mp->gender }})</span>
                                        <span class="w-4 h-4 rounded border flex items-center justify-center {{ $isMP ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-slate-300' }}">
                                            @if($isMP) ✓ @endif
                                        </span>
                                    </button>
                                @empty
                                    <div class="py-3 text-center text-xs text-slate-400">Tidak ada pengurus aktif ditemukan.</div>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    {{-- Pratinjau Jumlah Target Live --}}
                    <div class="p-3 rounded-2xl border text-xs {{ ($newEventTargetPreview['total'] ?? 0) > 0 ? 'bg-emerald-50/70 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-900 text-emerald-800 dark:text-emerald-300' : 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-300' }}">
                        @if(($newEventTargetPreview['total'] ?? 0) > 0)
                            <strong>Pratinjau Generate:</strong> Akan menerbitkan tagihan untuk <strong>{{ $newEventTargetPreview['total'] }} pengurus aktif</strong>
                            @if($evtBothGenders)
                                ({{ $newEventTargetPreview['putra'] }} Putra, {{ $newEventTargetPreview['putri'] }} Putri).
                            @elseif($evtHasL)
                                (Unit Putra).
                            @else
                                (Unit Putri).
                            @endif
                        @else
                            <strong>Perhatian:</strong> Saat ini ada <strong>0 pengurus</strong> sesuai pilihan unit &amp; mode target ini. Pastikan data pengurus aktif sudah terdaftar atau pilih pengurus pada mode manual.
                        @endif
                    </div>
                </div>

                </div>
                <div class="px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-4 border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0 grid grid-cols-2 gap-2.5">
                    <button type="button" wire:click="closeCreateEventModal"
                            class="py-3 sm:py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">
                        Batal
                    </button>
                    <button type="button" wire:click="createPengurusEvent" wire:loading.attr="disabled"
                            class="py-3 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-sm">
                        Buat &amp; Generate Tagihan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: TAMBAH PENGURUS SUSULAN KE EVENT                               --}}
    {{-- ===================================================================== --}}
    @if($showAddEventMemberModal && $selectedEventConfig)
        <div wire:click.self="closeAddEventMemberModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full max-h-[90vh] overflow-y-auto p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6 space-y-4 shadow-2xl">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto -mt-1 sm:hidden"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-700 uppercase">Tambah Susulan</span>
                        <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white mt-1">{{ $selectedEventConfig->label }}</h3>
                    </div>
                    <button type="button" wire:click="closeAddEventMemberModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Pilih Pengurus Aktif</label>
                        <select wire:model="addEventPersonId"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            <option value="">-- Pilih pengurus --</option>
                            @foreach($availablePengurusForEvent as $ap)
                                <option value="{{ $ap->id }}">{{ $ap->name }} ({{ $ap->gender }})</option>
                            @endforeach
                        </select>
                        @error('addEventPersonId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-xs font-bold text-indigo-700 dark:text-indigo-300 cursor-pointer">
                        <input type="checkbox" wire:model.live="addEventIsExempt" class="w-4 h-4 rounded border-indigo-400 text-indigo-600">
                        <span>Bebas Event (Rp 0 / Exempt)</span>
                    </label>

                    @if(!$addEventIsExempt)
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Nominal Custom (Opsional)</label>
                            <input type="number" min="0" step="1000" wire:model="addEventCustomAmount"
                                   placeholder="Kosongkan untuk ikut tarif default event"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-bold">
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan (Opsional)</label>
                        <input type="text" wire:model="addEventNotes" placeholder="Contoh: Pengurus baru / keringanan..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <button type="button" wire:click="closeAddEventMemberModal" class="py-3 sm:py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">Batal</button>
                    <button type="button" wire:click="saveAddEventMember" class="py-3 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">Tambahkan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: KONFIRMASI SETORAN KOLEKTIF EVENT PENGURUS                     --}}
    {{-- ===================================================================== --}}
    @if($showEventPayConfirmModal)
        <div wire:click.self="closeEventPayConfirmModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full max-h-[90vh] overflow-y-auto p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6 space-y-4 shadow-2xl">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto -mt-1 sm:hidden"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 uppercase">Konfirmasi Setoran Event</span>
                        <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white mt-1">{{ $selectedEventConfig?->label ?? 'Event Pengurus' }}</h3>
                    </div>
                    <button type="button" wire:click="closeEventPayConfirmModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                </div>

                <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-emerald-700 dark:text-emerald-300">Jumlah pengurus dipilih:</span>
                        <span class="font-black text-emerald-900 dark:text-emerald-200">{{ $eventSummary['selected_count'] }} orang</span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-emerald-200 dark:border-emerald-800 text-sm">
                        <span class="font-bold text-emerald-800 dark:text-emerald-300">Total Setoran Event:</span>
                        <span class="font-black text-emerald-700 dark:text-emerald-200">Rp {{ number_format($eventSummary['selected_amount'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Metode Pembayaran</label>
                        <select wire:model="eventPayMethod" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-semibold">
                            <option value="cash">Tunai (Kasir)</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan Setoran (Opsional)</label>
                        <input type="text" wire:model="eventPayNotes" placeholder="Contoh: Setoran kolektif event..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                    </div>
                </div>

                <p class="text-[11px] text-slate-500">Setiap pengurus mendapatkan nomor kuitansi privat terpisah dan otomatis masuk pos <strong>Event / Insidental Pengurus</strong> di Settlement.</p>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <button type="button" wire:click="closeEventPayConfirmModal"
                            class="py-3 sm:py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">
                        Batal
                    </button>
                    <button type="button" wire:click="processEventKolektifPayment" wire:loading.attr="disabled"
                            class="py-3 sm:py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm active:scale-95 transition-all">
                        Ya, Catat Sekarang
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: EDIT / ARSIP / HAPUS EVENT PENGURUS                            --}}
    {{-- ===================================================================== --}}
    @if($showEditEventModal && $editEventConfigId)
        <div wire:click.self="closeEditEventModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs sm:p-4">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full max-h-[90vh] overflow-y-auto p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6 space-y-4 shadow-2xl">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-700 mx-auto -mt-1 sm:hidden"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-700 uppercase">Edit / Arsip Event</span>
                        <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white mt-1">Ubah Detail Event Pengurus</h3>
                    </div>
                    <button type="button" wire:click="closeEditEventModal" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center shrink-0">✕</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Nama Event Pengurus</label>
                        <input type="text" wire:model="editEventLabel"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-bold">
                        @error('editEventLabel') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Tahun Event</label>
                            <input type="number" min="2020" max="2100" wire:model="editEventYear"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Jatuh Tempo (Opsional)</label>
                            <input type="date" wire:model="editEventDueDate"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm">
                        </div>
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs cursor-pointer">
                        <input type="checkbox" wire:model="editEventIsActive" class="mt-0.5 w-4 h-4 rounded border-slate-300 text-indigo-600 shrink-0">
                        <span>
                            <strong class="block text-slate-800 dark:text-slate-200">Status Event Aktif</strong>
                            <span class="text-slate-500">Hapus centang untuk <strong>mengarsipkan</strong> event yang sudah selesai agar tidak memenuhi pilihan di Kolektif Event.</span>
                        </span>
                    </label>

                    @if($editEventHasPayments)
                        <p class="text-[11px] text-amber-700 dark:text-amber-400">
                            🔒 Event ini sudah memiliki pembayaran tercatat sehingga tidak bisa dihapus permanen (silakan arsipkan saja jika sudah selesai).
                        </p>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
                    @if(!$editEventHasPayments)
                        <button type="button" wire:click="deleteEmptyEventConfig('{{ $editEventConfigId }}')"
                                class="px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs font-bold">
                            Hapus Event Ini
                        </button>
                    @else
                        <span></span>
                    @endif
                    <div class="grid grid-cols-2 sm:flex gap-2">
                        <button type="button" wire:click="closeEditEventModal" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">Batal</button>
                        <button type="button" wire:click="saveEditEvent" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">Simpan Perubahan</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
