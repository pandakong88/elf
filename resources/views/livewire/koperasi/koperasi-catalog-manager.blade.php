<div class="space-y-4 sm:space-y-6">
    <style>
        input.no-spinners::-webkit-outer-spin-button,
        input.no-spinners::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input.no-spinners[type=number] {
            -moz-appearance: textfield;
            appearance: textfield;
        }
    </style>

    {{-- ================================================================= --}}
    {{-- HEADER UTAMA KOPERASI KITAB (RESPONSIF MOBILE & DESKTOP)          --}}
    {{-- ================================================================= --}}
    <div class="bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 rounded-2xl sm:rounded-3xl p-5 sm:p-8 text-white shadow-xl border border-emerald-500/20 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-52 h-52 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 sm:gap-6">
            <div>
                <div class="inline-flex flex-wrap items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[11px] sm:text-xs font-bold uppercase tracking-wider mb-2.5">
                    <span>📚 Modul Koperasi Pondok</span>
                    <span class="text-emerald-400/60">•</span>
                    <span>Katalog, Kasir POS, Pesanan &amp; Buku Piutang</span>
                </div>
                <h1 class="text-xl sm:text-3xl font-extrabold tracking-tight text-white">
                    Pusat Kendali Koperasi Kitab
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                    Kelola katalog ~100 kitab, antrean cetak &amp; mutasi stok, kasir langsung (POS), pesanan online santri putri/pengurus, diskon manual, cicilan/tempo, hingga buku piutang &amp; laporan kas bersih.
                </p>
            </div>

            @if($canManage || $canManageOrders)
                <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5 w-full lg:w-auto">
                    @if($canManage && $totalProductsCount === 0)
                        <button type="button" wire:click="seedSampleKitab"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 border border-amber-400/40 text-xs sm:text-sm font-bold transition-all cursor-pointer">
                            <span>⚡ Muat 12 Contoh Kitab Pondok</span>
                        </button>
                    @endif
                    <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
                        <a href="{{ route('koperasi.public-catalog') }}" target="_blank"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs sm:text-sm font-bold transition-all">
                            <span>🌐 Katalog Publik</span>
                        </a>
                        @if($canManageOrders)
                            <button type="button" wire:click="openPosCashier"
                                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs sm:text-sm font-extrabold shadow-lg shadow-amber-500/20 transition-all cursor-pointer">
                                <span>⚡ Buka Kasir POS</span>
                            </button>
                        @endif
                        @if($canManage)
                            <button type="button" wire:click="openCreateModal"
                                class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs sm:text-sm shadow-lg shadow-emerald-500/25 transition-all cursor-pointer">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                <span>Tambah Kitab</span>
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- ================================================================= --}}
    {{-- TAB NAVIGASI MODUL KOPERASI (TEPAT DI BAWAH HEADER UTAMA)         --}}
    {{-- ================================================================= --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-2 border border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5">
            @if($canViewCatalog)
                <button type="button" wire:click="switchTab('catalog')"
                    class="inline-flex items-center justify-center sm:justify-start gap-1.5 px-3 sm:px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'catalog' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>📚 Katalog</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'catalog' ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                        {{ $totalProductsCount }}
                    </span>
                </button>
            @endif

            @if($canViewOrders)
                <button type="button" wire:click="switchTab('pos_orders')"
                    class="inline-flex items-center justify-center sm:justify-start gap-1.5 px-3 sm:px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'pos_orders' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>🛒 {{ $canManageOrders ? 'Kasir & Pesanan' : 'Daftar Pesanan' }}</span>
                    @php
                        $posBadgeCount = $activeOrdersQueueCount + $pendingPaymentVerifyCount;
                    @endphp
                    @if($posBadgeCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $activeTab === 'pos_orders' ? 'bg-white text-emerald-700' : 'bg-rose-600 text-white' }}">
                            {{ $posBadgeCount }}
                        </span>
                    @endif
                </button>
            @endif

            @if($canViewFinance)
                <button type="button" wire:click="switchTab('finance_report')"
                    class="inline-flex items-center justify-center sm:justify-start gap-1.5 px-3 sm:px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'finance_report' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>📊 Piutang &amp; Kas</span>
                    @if($unpaidReceivablesCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $activeTab === 'finance_report' ? 'bg-white text-emerald-700' : 'bg-amber-500 text-slate-950' }}">
                            {{ $unpaidReceivablesCount }}
                        </span>
                    @endif
                </button>
            @endif

            @if($canManageStock)
                <button type="button" wire:click="switchTab('stock_print')"
                    class="inline-flex items-center justify-center sm:justify-start gap-1.5 px-3 sm:px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'stock_print' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>🖨️ Cetak &amp; Stok</span>
                    @if($needsPrintCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $activeTab === 'stock_print' ? 'bg-white text-emerald-700' : 'bg-amber-500 text-slate-950' }}">
                            {{ $needsPrintCount }}
                        </span>
                    @endif
                </button>
            @endif

            @if($canViewCatalog)
                <button type="button" wire:click="switchTab('categories')"
                    class="inline-flex items-center justify-center sm:justify-start gap-1.5 px-3 sm:px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'categories' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>🏷️ Fan Ilmu</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'categories' ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                        {{ count($masterCategories) }}
                    </span>
                </button>
            @endif

            @if($canManage)
                <button type="button" wire:click="switchTab('bulk_import')"
                    class="inline-flex items-center justify-center sm:justify-start gap-1.5 px-3 sm:px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'bulk_import' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>📥 Import &amp; Foto</span>
                </button>
            @endif

            @if($canManageSettings)
                <button type="button" wire:click="switchTab('settings')"
                    class="col-span-2 sm:col-span-1 inline-flex items-center justify-center sm:justify-start gap-1.5 px-3 sm:px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'settings' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>⚙️ Pengaturan</span>
                </button>
            @endif
        </div>

        @if($activeTab === 'catalog' && $canViewCatalog)
            <div class="flex items-center justify-between sm:justify-end gap-1 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl w-full sm:w-auto">
                <button type="button" wire:click="$set('viewMode', 'table')"
                    class="flex-1 sm:flex-initial px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer text-center {{ $viewMode === 'table' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:hover:text-white' }}">
                    📋 <span class="md:hidden">List Detail</span><span class="hidden md:inline">Tabel</span>
                </button>
                <button type="button" wire:click="$set('viewMode', 'grid')"
                    class="flex-1 sm:flex-initial px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer text-center {{ $viewMode === 'grid' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:hover:text-white' }}">
                    🖼️ Kartu Foto
                </button>
            </div>
        @endif
    </div>

    {{-- ================================================================= --}}
    {{-- KONTEN TAB 1: KATALOG & STOK KITAB (KPI KHUSUS TAB KATALOG)       --}}
    {{-- ================================================================= --}}
    @if($activeTab === 'catalog' && $canViewCatalog)
        {{-- 4 Kartu Ringkasan Katalog (Hanya Muncul di Tab Katalog) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <button type="button" wire:click="setStockFilter('all')"
                class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border {{ $stockFilter === 'all' ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200/80 dark:border-slate-800' }} shadow-xs hover:border-emerald-400 transition-all cursor-pointer">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-400 leading-tight">Total Judul</span>
                    <span class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-sm sm:text-base font-bold flex-shrink-0">📖</span>
                </div>
                <div class="mt-2 sm:mt-3 flex flex-wrap items-baseline gap-1 sm:gap-2">
                    <span class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white">{{ number_format($totalProductsCount) }}</span>
                    <span class="text-[11px] sm:text-xs font-semibold text-emerald-600 dark:text-emerald-400">({{ $activeProductsCount }} aktif)</span>
                </div>
                <p class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 mt-1 hidden sm:block">Klik tampilkan semua kitab</p>
            </button>

            <button type="button" wire:click="setStockFilter('available')"
                class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border {{ $stockFilter === 'available' ? 'border-blue-500 ring-2 ring-blue-500/20' : 'border-slate-200/80 dark:border-slate-800' }} shadow-xs hover:border-blue-400 transition-all cursor-pointer">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-400 leading-tight">Stok di Rak</span>
                    <span class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-sm sm:text-base font-bold flex-shrink-0">📦</span>
                </div>
                <div class="mt-2 sm:mt-3 flex items-baseline gap-1">
                    <span class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white">{{ number_format($totalPhysicalStock) }}</span>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500">Eks</span>
                </div>
                <p class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 mt-1 truncate">
                    Rp {{ number_format($totalStockSellingValue, 0, ',', '.') }}
                </p>
            </button>

            <button type="button" wire:click="setStockFilter('low')"
                class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border {{ $stockFilter === 'low' ? 'border-amber-500 ring-2 ring-amber-500/20' : ($lowStockCount > 0 ? 'border-amber-400/60 dark:border-amber-500/40' : 'border-slate-200/80 dark:border-slate-800') }} shadow-xs hover:border-amber-400 transition-all cursor-pointer">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 leading-tight">Stok Menipis</span>
                    <span class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-sm sm:text-base font-bold flex-shrink-0">⚠️</span>
                </div>
                <div class="mt-2 sm:mt-3 flex items-baseline gap-1.5">
                    <span class="text-xl sm:text-2xl font-black {{ $lowStockCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-white' }}">
                        {{ number_format($lowStockCount) }}
                    </span>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500">Kitab</span>
                </div>
                <p class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 mt-1 truncate">Perlu cetak ulang</p>
            </button>

            <button type="button" wire:click="setStockFilter('out')"
                class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border {{ $stockFilter === 'out' ? 'border-rose-500 ring-2 ring-rose-500/20' : ($outOfStockCount > 0 ? 'border-rose-400/60 dark:border-rose-500/40' : 'border-slate-200/80 dark:border-slate-800') }} shadow-xs hover:border-rose-400 transition-all cursor-pointer">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400 leading-tight">Stok Habis</span>
                    <span class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-rose-500/15 text-rose-500 flex items-center justify-center text-sm sm:text-base font-bold flex-shrink-0">🖨️</span>
                </div>
                <div class="mt-2 sm:mt-3 flex items-baseline gap-1.5">
                    <span class="text-xl sm:text-2xl font-black {{ $outOfStockCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-white' }}">
                        {{ number_format($outOfStockCount) }}
                    </span>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500">Kitab</span>
                </div>
                <p class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 mt-1 truncate">Stok 0 eks di rak</p>
            </button>
        </div>

        {{-- Banner Peringatan Stok Kitab Menipis / Habis (Hanya Muncul di Tab Katalog) --}}
        @if($lowStockCount > 0 || $outOfStockCount > 0)
            <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-300/80 dark:border-amber-700/60 rounded-2xl p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-300 flex items-center justify-center flex-shrink-0 font-bold text-base sm:text-lg">
                        🔔
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xs sm:text-sm font-bold text-amber-900 dark:text-amber-200">
                            Pengingat Stok Kitab:
                            @if($outOfStockCount > 0)
                                <span class="text-rose-600 dark:text-rose-400">{{ $outOfStockCount }} kitab habis</span>
                            @endif
                            @if($outOfStockCount > 0 && $lowStockCount > 0) &amp; @endif
                            @if($lowStockCount > 0)
                                <span>{{ $lowStockCount }} kitab menipis</span>
                            @endif
                        </h3>
                        <div class="flex flex-wrap gap-1 mt-1">
                            @foreach($outOfStockProducts->concat($lowStockProducts)->take(3) as $alertKitab)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/80 dark:bg-slate-900/80 border border-amber-300 dark:border-amber-700 text-[10px] sm:text-[11px] font-semibold">
                                    <span class="truncate max-w-[140px] sm:max-w-none">{{ $alertKitab->name }}</span>
                                    <strong class="{{ $alertKitab->stock <= 0 ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        ({{ $alertKitab->stock }})
                                    </strong>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:flex items-center gap-2 flex-shrink-0">
                    <button type="button" wire:click="switchTab('stock_print')"
                        class="col-span-2 sm:col-span-1 px-3.5 py-2 sm:py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold transition-all cursor-pointer text-center shadow-xs">
                        🖨️ Buka Antrean Cetak ({{ $needsPrintCount }})
                    </button>
                    @if($outOfStockCount > 0)
                        <button type="button" wire:click="setStockFilter('out')"
                            class="px-3 py-2 sm:py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition-all cursor-pointer text-center">
                            Lihat Habis ({{ $outOfStockCount }})
                        </button>
                    @endif
                    @if($lowStockCount > 0)
                        <button type="button" wire:click="setStockFilter('low')"
                            class="px-3 py-2 sm:py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold transition-all cursor-pointer text-center">
                            Lihat Menipis ({{ $lowStockCount }})
                        </button>
                    @endif
                </div>
            </div>
        @endif
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            {{-- Baris Filter & Pencarian --}}
            <div class="p-3.5 sm:p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="relative flex-1">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama kitab, SKU, muallif, atau fan ilmu..."
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                    <select wire:model.live="categoryFilter"
                        class="w-full sm:w-auto px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="">Semua Fan Ilmu</option>
                        @foreach($allCategories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="stockFilter"
                        class="w-full sm:w-auto px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="all">Semua Stok</option>
                        <option value="available">✅ Stok Aman</option>
                        <option value="low">⚠️ Menipis</option>
                        <option value="out">🖨️ Habis (0)</option>
                        <option value="inactive">🚫 Disembunyikan</option>
                    </select>

                    <select wire:model.live="perPage"
                        class="w-full sm:w-auto px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 outline-none focus:ring-2 focus:ring-emerald-500"
                        title="Jumlah kitab per halaman">
                        <option value="8">8 / hal</option>
                        <option value="12">12 / hal</option>
                        <option value="24">24 / hal</option>
                        <option value="48">48 / hal</option>
                        <option value="100">100 / hal</option>
                    </select>

                    @if($search !== '' || $categoryFilter !== '' || $stockFilter !== 'all')
                        <button type="button" wire:click="$set('search', ''); $set('categoryFilter', ''); $set('stockFilter', 'all')"
                            class="col-span-2 sm:col-span-1 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 transition-all cursor-pointer">
                            Reset Filter
                        </button>
                    @endif
                </div>
            </div>

            {{-- ========================================================= --}}
            {{-- MODE 1: LIST DETAIL (HP) & TABEL LENGKAP (DESKTOP)        --}}
            {{-- ========================================================= --}}
            @if($viewMode === 'table')
                {{-- Tampilan List Detail 1 Kolom di HP (< 768px) --}}
                <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($products as $kitab)
                        @php
                            $photos = $kitab->all_photos;
                            $photoCount = count($photos);
                        @endphp
                        <div class="p-4 space-y-3 {{ !$kitab->is_active ? 'bg-slate-50/70 dark:bg-slate-900/50 opacity-75' : '' }}">
                            <div class="flex items-start gap-3">
                                @if($photoCount > 0)
                                    <button type="button" wire:click="openGalleryModal('{{ $kitab->id }}', 0)"
                                        class="relative w-16 h-22 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 flex-shrink-0 shadow-xs cursor-pointer">
                                        <img src="{{ route('koperasi.product-photo', ['path' => $photos[0]]) }}" alt="{{ $kitab->name }}" class="w-full h-full object-cover">
                                        @if($photoCount > 1)
                                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-slate-950/85 text-white text-[9px] font-extrabold">
                                                {{ $photoCount }}📷
                                            </span>
                                        @endif
                                    </button>
                                @else
                                    <div class="w-16 h-22 rounded-xl bg-gradient-to-br from-emerald-500/20 to-teal-500/10 border border-emerald-500/30 flex items-center justify-center text-2xl flex-shrink-0">
                                        📗
                                    </div>
                                @endif

                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono font-bold text-slate-600 dark:text-slate-300">
                                            {{ $kitab->sku }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold border border-emerald-200/60 dark:border-emerald-800/60">
                                            {{ $kitab->category }}
                                        </span>
                                    </div>

                                    <h3 class="font-extrabold text-slate-800 dark:text-white text-sm mt-1 leading-snug">
                                        {{ $kitab->name }}
                                    </h3>

                                    @if($kitab->author)
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                                            ✍️ {{ $kitab->author }}
                                        </p>
                                    @endif

                                    @if($kitab->description)
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 italic">
                                            "{{ $kitab->description }}"
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="grid {{ $canViewCostPrice ? 'grid-cols-3' : 'grid-cols-2' }} gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 text-xs">
                                @if($canViewCostPrice)
                                    <div>
                                        <span class="text-[10px] text-slate-400 block">Modal Cetak</span>
                                        <span class="font-bold text-slate-600 dark:text-slate-300">Rp {{ number_format((float) $kitab->cost_price, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Harga Jual</span>
                                    <span class="font-black text-emerald-600 dark:text-emerald-400">Rp {{ number_format((float) $kitab->selling_price, 0, ',', '.') }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 block">Stok Rak</span>
                                    @if($kitab->isOutOfStock())
                                        <span class="font-black text-rose-600 dark:text-rose-400">0 {{ $kitab->unit }} (Habis)</span>
                                    @elseif($kitab->isLowStock())
                                        <span class="font-black text-amber-600 dark:text-amber-400">{{ $kitab->stock }} {{ $kitab->unit }} (Tipis)</span>
                                    @else
                                        <span class="font-black text-slate-800 dark:text-white">{{ $kitab->stock }} {{ $kitab->unit }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-1">
                                @if($canManage)
                                    <button type="button" wire:click="confirmToggleActive('{{ $kitab->id }}')"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $kitab->is_active ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30' : 'bg-slate-200 dark:bg-slate-800 text-slate-500' }}">
                                        <span class="w-2 h-2 rounded-full {{ $kitab->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $kitab->is_active ? 'Ditampilkan' : 'Disembunyikan' }}</span>
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold {{ $kitab->is_active ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30' : 'bg-slate-200 dark:bg-slate-800 text-slate-500' }}">
                                        <span class="w-2 h-2 rounded-full {{ $kitab->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $kitab->is_active ? 'Ditampilkan' : 'Disembunyikan' }}</span>
                                    </span>
                                @endif

                                @if($canManage)
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="openEditModal('{{ $kitab->id }}')"
                                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-emerald-600 hover:text-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold transition-all cursor-pointer">
                                            ✏️ Edit
                                        </button>
                                        <button type="button" wire:click="confirmDeleteProduct('{{ $kitab->id }}')"
                                            class="p-2 rounded-xl bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white transition-all cursor-pointer"
                                            title="Hapus Kitab">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-xl mx-auto">📚</div>
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-200">Belum Ada Kitab yang Ditemukan</p>
                        </div>
                    @endforelse
                </div>

                {{-- Tampilan Tabel Lengkap di Desktop (>= 768px) --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/70 dark:border-slate-800">
                                <th class="py-3.5 px-4">Foto, Kitab &amp; Deskripsi</th>
                                <th class="py-3.5 px-4">Fan Ilmu</th>
                                @if($canViewCostPrice)
                                    <th class="py-3.5 px-4 text-right">Biaya Cetak / Modal</th>
                                @endif
                                <th class="py-3.5 px-4 text-right">Harga Jual</th>
                                <th class="py-3.5 px-4 text-center">Stok Rak</th>
                                <th class="py-3.5 px-4 text-center">Status Katalog</th>
                                @if($canManage)
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-sm">
                            @forelse($products as $kitab)
                                @php
                                    $photos = $kitab->all_photos;
                                    $photoCount = count($photos);
                                @endphp
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors {{ !$kitab->is_active ? 'opacity-60' : '' }}">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-start gap-3.5">
                                            @if($photoCount > 0)
                                                <button type="button" wire:click="openGalleryModal('{{ $kitab->id }}', 0)"
                                                    class="relative group w-12 h-16 rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 flex-shrink-0 shadow-2xs cursor-pointer"
                                                    title="Klik untuk melihat {{ $photoCount }} foto kitab">
                                                    <img src="{{ route('koperasi.product-photo', ['path' => $photos[0]]) }}" alt="{{ $kitab->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                                    @if($photoCount > 1)
                                                        <span class="absolute bottom-0.5 right-0.5 px-1.5 py-0.2 rounded bg-slate-950/80 text-white text-[9px] font-extrabold">
                                                            {{ $photoCount }}📷
                                                        </span>
                                                    @endif
                                                </button>
                                            @else
                                                <div class="w-12 h-16 rounded-lg bg-gradient-to-br from-emerald-500/20 to-teal-500/10 border border-emerald-500/30 flex items-center justify-center text-lg flex-shrink-0">
                                                    📗
                                                </div>
                                            @endif

                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono font-bold text-slate-600 dark:text-slate-300">
                                                        {{ $kitab->sku }}
                                                    </span>
                                                    @if($photoCount > 1)
                                                        <div class="flex items-center gap-1">
                                                            @foreach($photos as $idx => $pPath)
                                                                <button type="button" wire:click="openGalleryModal('{{ $kitab->id }}', {{ $idx }})"
                                                                    class="w-4 h-4 rounded-full bg-emerald-500/15 hover:bg-emerald-500 hover:text-white text-emerald-600 dark:text-emerald-300 text-[9px] font-bold flex items-center justify-center transition-colors cursor-pointer"
                                                                    title="Lihat Foto {{ $idx + 1 }}">
                                                                    {{ $idx + 1 }}
                                                                </button>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">
                                                    {{ $kitab->name }}
                                                </p>
                                                @if($kitab->author)
                                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                                        ✍️ {{ $kitab->author }}
                                                    </p>
                                                @endif
                                                @if($kitab->description)
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 max-w-lg italic">
                                                        "{{ $kitab->description }}"
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/60">
                                            {{ $kitab->category }}
                                        </span>
                                    </td>
                                    @if($canViewCostPrice)
                                        <td class="py-3.5 px-4 text-right font-medium text-slate-500 dark:text-slate-400">
                                            Rp {{ number_format((float) $kitab->cost_price, 0, ',', '.') }}
                                        </td>
                                    @endif
                                    <td class="py-3.5 px-4 text-right">
                                        <span class="font-extrabold text-slate-900 dark:text-white">
                                            Rp {{ number_format((float) $kitab->selling_price, 0, ',', '.') }}
                                        </span>
                                        @if($canViewCostPrice)
                                            @php
                                                $margin = (float) $kitab->selling_price - (float) $kitab->cost_price;
                                            @endphp
                                            @if($margin > 0 && $kitab->cost_price > 0)
                                                <span class="block text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                                    +Rp {{ number_format($margin, 0, ',', '.') }}/{{ $kitab->unit }}
                                                </span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($kitab->isOutOfStock())
                                            <span class="inline-flex flex-col items-center px-3 py-1 rounded-xl bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30 font-extrabold text-xs">
                                                <span>0 {{ $kitab->unit }}</span>
                                                <span class="text-[10px] font-bold uppercase tracking-wider">Habis • Perlu Cetak</span>
                                            </span>
                                        @elseif($kitab->isLowStock())
                                            <span class="inline-flex flex-col items-center px-3 py-1 rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30 font-extrabold text-xs">
                                                <span>{{ $kitab->stock }} {{ $kitab->unit }}</span>
                                                <span class="text-[10px] font-bold">Menipis (Min {{ $kitab->min_stock_alert }})</span>
                                            </span>
                                        @else
                                            <span class="inline-flex flex-col items-center px-3 py-1 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 font-extrabold text-xs">
                                                <span>{{ $kitab->stock }} {{ $kitab->unit }}</span>
                                                <span class="text-[10px] font-normal text-slate-400">Min. {{ $kitab->min_stock_alert }}</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <button type="button" wire:click="confirmToggleActive('{{ $kitab->id }}')"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $kitab->is_active ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500/25' : 'bg-slate-200 dark:bg-slate-800 text-slate-500 hover:bg-slate-300' }}"
                                            title="Klik untuk mengubah status tampil katalog (dengan konfirmasi)">
                                            <span class="w-2 h-2 rounded-full {{ $kitab->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            <span>{{ $kitab->is_active ? 'Ditampilkan' : 'Disembunyikan' }}</span>
                                        </button>
                                    </td>
                                    @if($canManage)
                                        <td class="py-3.5 px-4 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button" wire:click="openEditModal('{{ $kitab->id }}')"
                                                    class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-emerald-500 hover:text-white dark:bg-slate-800 dark:hover:bg-emerald-600 text-slate-700 dark:text-slate-200 text-xs font-bold transition-all cursor-pointer">
                                                    Edit
                                                </button>
                                                <button type="button" wire:click="confirmDeleteProduct('{{ $kitab->id }}')"
                                                    class="p-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 hover:text-white text-rose-500 transition-all cursor-pointer"
                                                    title="Hapus Kitab">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 px-4 text-center">
                                        <div class="max-w-sm mx-auto space-y-3">
                                            <div class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-2xl mx-auto">
                                                📚
                                            </div>
                                            <h4 class="font-bold text-slate-700 dark:text-slate-200">Belum Ada Kitab yang Ditemukan</h4>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                                Tambahkan kitab manual, import dari file Excel, atau muat 12 contoh kitab pondok untuk mencoba fitur katalog.
                                            </p>
                                            @if($canManage && $totalProductsCount === 0)
                                                <div class="pt-2 flex justify-center gap-2">
                                                    <button type="button" wire:click="seedSampleKitab"
                                                        class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs transition-all cursor-pointer">
                                                        ⚡ Muat 12 Contoh Kitab Pondok
                                                    </button>
                                                    <button type="button" wire:click="switchTab('bulk_import')"
                                                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-all cursor-pointer">
                                                        📥 Import dari Excel
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                {{-- ========================================================= --}}
                {{-- MODE 2: KARTU FOTO MARKETPLACE (2 KOLOM DI HP, 4 DESKTOP) --}}
                {{-- ========================================================= --}}
                <div class="p-3 sm:p-5 grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-2.5 sm:gap-4">
                    @forelse($products as $kitab)
                        @php
                            $photos = $kitab->all_photos;
                            $photoCount = count($photos);
                        @endphp
                        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/30 overflow-hidden flex flex-col justify-between hover:border-emerald-500/50 transition-all shadow-2xs {{ !$kitab->is_active ? 'opacity-60' : '' }}">
                            <div>
                                <div class="relative h-36 sm:h-48 bg-slate-100 dark:bg-slate-800 flex items-center justify-center overflow-hidden">
                                    @if($photoCount > 0)
                                        <img src="{{ route('koperasi.product-photo', ['path' => $photos[0]]) }}" alt="{{ $kitab->name }}"
                                            wire:click="openGalleryModal('{{ $kitab->id }}', 0)"
                                            class="w-full h-full object-cover cursor-pointer hover:scale-105 transition-transform">
                                    @else
                                        <div class="text-center p-3">
                                            <span class="text-3xl sm:text-4xl block mb-1">📗</span>
                                            <span class="text-[10px] sm:text-[11px] text-slate-400 font-semibold line-clamp-1">{{ $kitab->category }}</span>
                                        </div>
                                    @endif

                                    <span class="absolute top-2 left-2 px-1.5 sm:px-2 py-0.5 rounded-md bg-slate-900/80 text-white text-[9px] sm:text-[10px] font-mono font-bold">
                                        {{ $kitab->sku }}
                                    </span>

                                    @if($kitab->isOutOfStock())
                                        <span class="absolute top-2 right-2 px-1.5 sm:px-2.5 py-0.5 sm:py-1 rounded-lg bg-rose-600 text-white text-[9px] sm:text-[10px] font-extrabold shadow-sm">
                                            HABIS
                                        </span>
                                    @elseif($kitab->isLowStock())
                                        <span class="absolute top-2 right-2 px-1.5 sm:px-2.5 py-0.5 sm:py-1 rounded-lg bg-amber-500 text-slate-950 text-[9px] sm:text-[10px] font-extrabold shadow-sm">
                                            SISA {{ $kitab->stock }}
                                        </span>
                                    @else
                                        <span class="absolute top-2 right-2 px-1.5 sm:px-2.5 py-0.5 sm:py-1 rounded-lg bg-emerald-600 text-white text-[9px] sm:text-[10px] font-extrabold shadow-sm">
                                            {{ $kitab->stock }} {{ $kitab->unit }}
                                        </span>
                                    @endif

                                    @if($photoCount > 1)
                                        <div class="absolute bottom-1.5 right-1.5 flex items-center gap-1 bg-slate-950/75 p-0.5 sm:p-1 rounded-lg backdrop-blur-xs">
                                            @foreach($photos as $idx => $pPath)
                                                <button type="button" wire:click="openGalleryModal('{{ $kitab->id }}', {{ $idx }})"
                                                    class="w-5 h-5 sm:w-7 sm:h-7 rounded overflow-hidden border border-white/40 hover:border-emerald-400 cursor-pointer">
                                                    <img src="{{ route('koperasi.product-photo', ['path' => $pPath]) }}" class="w-full h-full object-cover">
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="p-2.5 sm:p-4">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-[9px] sm:text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider truncate">
                                            {{ $kitab->category }}
                                        </span>
                                        <button type="button" wire:click="confirmToggleActive('{{ $kitab->id }}')"
                                            class="inline-flex items-center gap-1 px-1.5 sm:px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-bold flex-shrink-0 cursor-pointer {{ $kitab->is_active ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-slate-200 dark:bg-slate-800 text-slate-500' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $kitab->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            <span>{{ $kitab->is_active ? 'Tampil' : 'Off' }}</span>
                                        </button>
                                    </div>
                                    <h3 class="font-bold text-slate-800 dark:text-white text-xs sm:text-sm mt-1 line-clamp-2 leading-snug">
                                        {{ $kitab->name }}
                                    </h3>
                                    @if($kitab->author)
                                        <p class="text-[10px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                                            ✍️ {{ $kitab->author }}
                                        </p>
                                    @endif
                                    @if($kitab->description)
                                        <p class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 italic hidden sm:block">
                                            "{{ $kitab->description }}"
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="p-2.5 sm:p-4 pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between gap-1">
                                <div class="min-w-0">
                                    <span class="text-[9px] sm:text-[10px] text-slate-400 block leading-none">Harga Jual</span>
                                    <span class="text-xs sm:text-base font-black text-emerald-600 dark:text-emerald-400 truncate block mt-0.5">
                                        Rp {{ number_format((float) $kitab->selling_price, 0, ',', '.') }}
                                    </span>
                                </div>
                                @if($canManage)
                                    <div class="flex items-center gap-1 flex-shrink-0">
                                        <button type="button" wire:click="openEditModal('{{ $kitab->id }}')"
                                            class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500 hover:text-white text-emerald-600 dark:text-emerald-400 text-[11px] sm:text-xs font-bold transition-all cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="confirmDeleteProduct('{{ $kitab->id }}')"
                                            class="p-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 hover:text-white text-rose-500 transition-all cursor-pointer sm:hidden"
                                            title="Hapus">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-10 text-center text-sm text-slate-500">
                            Belum ada data kitab.
                        </div>
                    @endforelse
                </div>
            @endif

            {{-- Footer Pagination & Info Jumlah Data --}}
            <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    @if($products->total() > 0)
                        Menampilkan <strong class="text-slate-800 dark:text-white">{{ $products->firstItem() }}–{{ $products->lastItem() }}</strong>
                        dari total <strong class="text-slate-800 dark:text-white">{{ $products->total() }}</strong> kitab
                        (Halaman {{ $products->currentPage() }} dari {{ $products->lastPage() }})
                    @else
                        Tidak ada kitab yang ditampilkan
                    @endif
                </div>
                @if($products->hasPages())
                    <div>
                        {{ $products->links(data: ['scrollTo' => false]) }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- KONTEN TAB BARU TAHAP 2: ANTREAN CETAK, BIAYA CETAK & KARTU STOK  --}}
    {{-- ================================================================= --}}
    @if($activeTab === 'stock_print' && $canManageStock)
        <div class="space-y-6">
            {{-- 4 Kartu Ringkasan Antrean Cetak & Biaya Cetak (Grid 2x2 di HP, 4 Kolom di Desktop) --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl border border-amber-400/50 dark:border-amber-500/30 shadow-xs">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Kitab Perlu Cetak</span>
                        <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-sm font-bold">🖨️</span>
                    </div>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white">{{ number_format($needsPrintCount) }}</span>
                        <span class="text-xs font-semibold text-slate-500">Judul</span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">
                        Rekomendasi: <strong class="text-amber-600 dark:text-amber-400">{{ number_format($totalRecommendedPrintEks) }} Eks</strong>
                    </p>
                </div>

                <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Estimasi Anggaran Cetak</span>
                        <span class="w-8 h-8 rounded-xl bg-blue-500/15 text-blue-500 flex items-center justify-center text-sm font-bold">🧮</span>
                    </div>
                    <div class="mt-2">
                        <span class="text-base sm:text-xl font-black text-slate-800 dark:text-white">
                            Rp {{ number_format($totalEstimatedPrintBudget, 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">Untuk penuhi stok aman &amp; pesanan</p>
                </div>

                <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl border border-emerald-500/30 shadow-xs">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Biaya Cetak Bulan Ini</span>
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-500 flex items-center justify-center text-sm font-bold">💸</span>
                    </div>
                    <div class="mt-2">
                        <span class="text-base sm:text-xl font-black text-emerald-600 dark:text-emerald-400">
                            Rp {{ number_format($thisMonthPrintCost, 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">Total pengeluaran cetak/kulakan bulan ini</p>
                </div>

                <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Total Riwayat Cetak</span>
                        <span class="w-8 h-8 rounded-xl bg-purple-500/15 text-purple-500 flex items-center justify-center text-sm font-bold">📊</span>
                    </div>
                    <div class="mt-2">
                        <span class="text-base sm:text-xl font-black text-slate-800 dark:text-white">
                            Rp {{ number_format($allTimePrintCost, 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">
                        {{ $totalPrintBatchesCount }}x Batch Cetak • {{ $totalDamagedBooksCount }} Eks Rusak/Retur
                    </p>
                </div>
            </div>

            {{-- ============================================================= --}}
            {{-- PANEL 1: DAFTAR ANTREAN CETAK KITAB (PRINT QUEUE)             --}}
            {{-- ============================================================= --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 text-[11px] font-extrabold mb-1.5">
                            🖨️ Antrean Cetak &amp; Restock Kitab
                        </div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                            Daftar Kitab yang Perlu Dicetak / Menipis
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Otomatis mendeteksi kitab yang stoknya habis (0 eks), menyentuh batas pengingat menipis, atau memiliki kekurangan dari pesanan masuk.
                        </p>
                    </div>

                    @if($canManageStock)
                        <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5 w-full lg:w-auto">
                            <button type="button" wire:click="openAdjustmentModal(null, 'adjustment_opname')"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-500/15 hover:bg-indigo-600 text-indigo-600 dark:text-indigo-300 hover:text-white border border-indigo-500/30 dark:border-indigo-400/30 text-xs sm:text-sm font-extrabold shadow-xs transition-all cursor-pointer">
                                <span>📋 Lembar Opname &amp; Retur</span>
                            </button>
                            <button type="button" wire:click="openRestockModal(null)"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-extrabold shadow-md shadow-emerald-600/20 transition-all cursor-pointer">
                                <span>🖨️ + Catat Selesai Cetak &amp; Biaya</span>
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Filter Sub-Tab Antrean Cetak & Bar Aksi Multi-Pilih (Checkbox) --}}
                @php
                    $visibleQueueIds = $filteredPrintQueue->map(fn($item) => $item['product']->id)->values()->toArray();
                    $allVisibleSelected = !empty($visibleQueueIds) && count(array_intersect($visibleQueueIds, $selectedQueueProductIds)) === count($visibleQueueIds);
                @endphp
                <div class="p-3.5 sm:px-5 sm:py-3.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5">
                        <button type="button" wire:click="$set('printQueueFilter', 'needs_print')"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:py-1.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer {{ $printQueueFilter === 'needs_print' ? 'bg-amber-500 text-slate-950 shadow-sm shadow-amber-500/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700 hover:border-amber-400' }}">
                            <span>⚠️ Perlu Cetak</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $printQueueFilter === 'needs_print' ? 'bg-slate-950/15 text-slate-950' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }}">{{ $needsPrintCount }}</span>
                        </button>
                        <button type="button" wire:click="$set('printQueueFilter', 'out_only')"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:py-1.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer {{ $printQueueFilter === 'out_only' ? 'bg-rose-600 text-white shadow-sm shadow-rose-600/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700 hover:border-rose-400' }}">
                            <span>🖨️ Stok Habis</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $printQueueFilter === 'out_only' ? 'bg-white/20 text-white' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400' }}">{{ $outOfStockCount }}</span>
                        </button>
                        <button type="button" wire:click="$set('printQueueFilter', 'low_only')"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:py-1.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer {{ $printQueueFilter === 'low_only' ? 'bg-amber-600 text-white shadow-sm shadow-amber-600/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700 hover:border-amber-400' }}">
                            <span>📉 Menipis</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $printQueueFilter === 'low_only' ? 'bg-white/20 text-white' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }}">{{ $lowStockCount }}</span>
                        </button>
                        <button type="button" wire:click="$set('printQueueFilter', 'all_products')"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:py-1.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer {{ $printQueueFilter === 'all_products' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700 hover:border-emerald-400' }}">
                            <span>📚 Semua Kitab</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $printQueueFilter === 'all_products' ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">{{ $activeProductsCount }}</span>
                        </button>
                    </div>

                    @if($canManageStock && !empty($visibleQueueIds))
                        <button type="button" wire:click="selectAllVisibleQueue({{ json_encode($visibleQueueIds) }})"
                            class="w-full lg:w-auto px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer text-center {{ $allVisibleSelected ? 'bg-emerald-600/15 text-emerald-600 dark:text-emerald-300 border border-emerald-500/40' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                            {{ $allVisibleSelected ? '☑️ Batal Pilih Semua' : '☐ Pilih Semua di Daftar Ini (' . count($visibleQueueIds) . ')' }}
                        </button>
                    @endif
                </div>

                {{-- Banner Aksi Massal Saat Ada Kitab yang Dicentang --}}
                @if($canManageStock && count($selectedQueueProductIds) > 0)
                    <div class="p-3.5 sm:px-5 sm:py-3 bg-emerald-50 dark:bg-emerald-950/60 border-b border-emerald-200 dark:border-emerald-800/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-xs sm:text-sm font-extrabold text-emerald-800 dark:text-emerald-200">
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-xs">{{ count($selectedQueueProductIds) }} Kitab Terpilih</span>
                            <span>Proses sekaligus dalam 1 lembar kerja:</span>
                        </div>
                        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                            <button type="button" wire:click="openBatchRestockFromQueue"
                                class="col-span-2 sm:col-span-1 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer text-center">
                                🖨️ Catat Cetak Masuk ({{ count($selectedQueueProductIds) }})
                            </button>
                            <button type="button" wire:click="openBatchAdjustFromQueue('adjustment_opname')"
                                class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer text-center">
                                📋 Opname ({{ count($selectedQueueProductIds) }})
                            </button>
                            <button type="button" wire:click="openBatchAdjustFromQueue('adjustment_damage')"
                                class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer text-center">
                                🔧 Retur Rusak ({{ count($selectedQueueProductIds) }})
                            </button>
                            <button type="button" wire:click="clearQueueSelection"
                                class="col-span-2 sm:col-span-1 px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-500 hover:text-slate-800 dark:hover:text-white cursor-pointer text-center">
                                Batal Pilih
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Tampilan Mobile (< 768px) untuk Antrean Cetak --}}
                <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($filteredPrintQueue as $qItem)
                        @php
                            /** @var \App\Modules\Koperasi\Models\KoperasiProduct $p */
                            $p = $qItem['product'];
                            $deficit = $qItem['pending_deficit'];
                            $recQty = $qItem['recommended_print_qty'];
                            $estCost = $qItem['estimated_print_cost'];
                            $isSelected = in_array($p->id, $selectedQueueProductIds, true);
                        @endphp
                        <div class="p-4 space-y-3 {{ $isSelected ? 'bg-emerald-50/40 dark:bg-emerald-950/20' : '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    @if($canManageStock)
                                        <input type="checkbox"
                                            wire:click="toggleQueueSelection('{{ $p->id }}')"
                                            @checked($isSelected)
                                            class="mt-1 w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 cursor-pointer flex-shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono text-[10px] font-bold">{{ $p->sku }}</span>
                                            <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">{{ $p->category }}</span>
                                        </div>
                                        <h4 class="font-extrabold text-slate-800 dark:text-white text-sm mt-1 leading-snug">{{ $p->name }}</h4>
                                    </div>
                                </div>
                                @if($p->isOutOfStock())
                                    <span class="px-2.5 py-1 rounded-lg bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30 text-[10px] font-extrabold flex-shrink-0">
                                        HABIS (0)
                                    </span>
                                @elseif($p->isLowStock())
                                    <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30 text-[10px] font-extrabold flex-shrink-0">
                                        SISA {{ $p->stock }} {{ $p->unit }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25 text-[10px] font-extrabold flex-shrink-0">
                                        {{ $p->stock }} {{ $p->unit }}
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-3 gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 text-xs">
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Batas Min.</span>
                                    <span class="font-bold">{{ $p->min_stock_alert }} {{ $p->unit }}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Saran Cetak</span>
                                    <span class="font-black text-emerald-600 dark:text-emerald-400">
                                        {{ $recQty > 0 ? '+' . $recQty . ' ' . $p->unit : 'Cukup' }}
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 block">Est. Biaya</span>
                                    <span class="font-bold text-slate-700 dark:text-slate-200">
                                        {{ $recQty > 0 ? 'Rp ' . number_format($estCost, 0, ',', '.') : '-' }}
                                    </span>
                                </div>
                            </div>

                            @if($canManageStock)
                                <div class="grid grid-cols-2 gap-2 pt-0.5">
                                    <button type="button" wire:click="openRestockModal('{{ $p->id }}')"
                                        class="px-3 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold text-center shadow-xs transition-all cursor-pointer">
                                        🖨️ Catat Cetak
                                    </button>
                                    <button type="button" wire:click="openAdjustmentModal('{{ $p->id }}', 'adjustment_opname')"
                                        class="px-3 py-2.5 rounded-xl bg-indigo-500/15 hover:bg-indigo-600 text-indigo-600 dark:text-indigo-300 hover:text-white border border-indigo-500/30 dark:border-indigo-400/30 text-xs font-extrabold text-center transition-all cursor-pointer">
                                        📋 Opname / Retur
                                    </button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-500">
                            🎉 Alhamdulillah, seluruh stok kitab saat ini dalam kondisi aman (di atas batas minimum).
                        </div>
                    @endforelse
                </div>

                {{-- Tampilan Tabel Desktop (>= 768px) untuk Antrean Cetak --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200/70 dark:border-slate-800">
                                @if($canManageStock)
                                    <th class="py-3.5 px-4 w-10 text-center">
                                        <input type="checkbox"
                                            wire:click="selectAllVisibleQueue({{ json_encode($visibleQueueIds) }})"
                                            @checked($allVisibleSelected)
                                            class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                            title="Pilih Semua">
                                    </th>
                                @endif
                                <th class="py-3.5 px-4">Kitab &amp; Fan Ilmu</th>
                                <th class="py-3.5 px-4 text-center">Stok Rak Saat Ini</th>
                                <th class="py-3.5 px-4 text-center">Batas Min. Alert</th>
                                <th class="py-3.5 px-4 text-center">Defisit Pesanan (Indent)</th>
                                <th class="py-3.5 px-4 text-center">Saran Jumlah Cetak</th>
                                <th class="py-3.5 px-4 text-right">Estimasi Biaya Cetak</th>
                                @if($canManageStock)
                                    <th class="py-3.5 px-4 text-right">Aksi Cepat</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            @forelse($filteredPrintQueue as $qItem)
                                @php
                                    /** @var \App\Modules\Koperasi\Models\KoperasiProduct $p */
                                    $p = $qItem['product'];
                                    $deficit = $qItem['pending_deficit'];
                                    $recQty = $qItem['recommended_print_qty'];
                                    $estCost = $qItem['estimated_print_cost'];
                                    $isSelected = in_array($p->id, $selectedQueueProductIds, true);
                                @endphp
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors {{ $isSelected ? 'bg-emerald-50/50 dark:bg-emerald-950/20' : '' }}">
                                    @if($canManageStock)
                                        <td class="py-3.5 px-4 text-center">
                                            <input type="checkbox"
                                                wire:click="toggleQueueSelection('{{ $p->id }}')"
                                                @checked($isSelected)
                                                class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                                        </td>
                                    @endif
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono text-[10px] font-bold">{{ $p->sku }}</span>
                                            <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold border border-emerald-200/50 dark:border-emerald-800/50">{{ $p->category }}</span>
                                        </div>
                                        <p class="font-bold text-slate-800 dark:text-white mt-1">{{ $p->name }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($p->isOutOfStock())
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-xl bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30 font-extrabold text-xs">
                                                0 {{ $p->unit }} (Habis)
                                            </span>
                                        @elseif($p->isLowStock())
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30 font-extrabold text-xs">
                                                {{ $p->stock }} {{ $p->unit }} (Menipis)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 font-bold text-xs">
                                                {{ $p->stock }} {{ $p->unit }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center text-xs font-semibold text-slate-500">
                                        {{ $p->min_stock_alert }} {{ $p->unit }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($deficit > 0)
                                            <span class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-extrabold text-xs">
                                                Kurang {{ $deficit }} {{ $p->unit }}
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($recQty > 0)
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 font-black text-xs border border-emerald-500/20">
                                                +{{ $recQty }} {{ $p->unit }}
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">Cukup</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        @if($recQty > 0)
                                            <span class="font-extrabold text-slate-800 dark:text-slate-100 text-xs">
                                                Rp {{ number_format($estCost, 0, ',', '.') }}
                                            </span>
                                            <span class="block text-[10px] text-slate-400">
                                                @ Rp {{ number_format((float) $p->cost_price, 0, ',', '.') }}/{{ $p->unit }}
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                    @if($canManageStock)
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                <button type="button" wire:click="openRestockModal('{{ $p->id }}')"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                                                    <span>🖨️ Catat Cetak</span>
                                                </button>
                                                <button type="button" wire:click="openAdjustmentModal('{{ $p->id }}', 'adjustment_opname')"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-500/15 hover:bg-indigo-600 text-indigo-600 dark:text-indigo-300 hover:text-white border border-indigo-500/30 dark:border-indigo-400/30 text-xs font-extrabold transition-all cursor-pointer"
                                                    title="Lembar Opname Fisik atau Koreksi Kitab Rusak">
                                                    <span>📋 Opname / Retur</span>
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-10 text-center text-sm text-slate-500">
                                        🎉 Alhamdulillah, seluruh stok kitab saat ini dalam kondisi aman (di atas batas minimum).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ============================================================= --}}
            {{-- PANEL 2: RIWAYAT KARTU STOK & PENGELUARAN BIAYA CETAK         --}}
            {{-- ============================================================= --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                            📋 Riwayat Kartu Stok &amp; Catatan Biaya Cetak Kitab
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Jejak audit lengkap setiap kitab masuk (hasil cetak/kulakan beserta nominal biayanya), kitab terjual, retur kitab rusak, dan stok opname.
                        </p>
                    </div>

                    <button type="button" wire:click="exportStockMovementsExcel"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-600 text-emerald-600 dark:text-emerald-300 hover:text-white border border-emerald-500/30 text-xs font-extrabold transition-all cursor-pointer">
                        <span>📊 Export Kartu Stok &amp; Biaya Cetak (.xlsx)</span>
                    </button>
                </div>

                {{-- Filter Bar Kartu Stok (Dengan Searchable Select2 Dropdown untuk 100+ Kitab) --}}
                @php
                    $selectedFilterKitab = $movementProductFilter ? $allProductsList->firstWhere('id', $movementProductFilter) : null;
                    $kitabSelectOptions = $allProductsList->map(fn($p) => [
                        'id'    => $p->id,
                        'sku'   => $p->sku,
                        'name'  => $p->name,
                        'stock' => $p->stock . ' ' . $p->unit,
                    ])->values()->toArray();
                @endphp
                <div class="p-3.5 sm:p-4 bg-slate-50/50 dark:bg-slate-800/30 border-b border-slate-100 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <input type="text" wire:model.live.debounce.300ms="movementSearch"
                        placeholder="Cari nama kitab, kode SKU, kode mutasi, atau catatan..."
                        class="w-full px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm outline-none focus:ring-2 focus:ring-emerald-500">

                    <select wire:model.live="movementTypeFilter"
                        class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-medium">
                        <option value="all">Semua Jenis Mutasi Stok</option>
                        <option value="restock_print">🖨️ Masuk Selesai Cetak Kitab</option>
                        <option value="restock_buy">📦 Masuk Kulakan / Beli Kitab</option>
                        <option value="adjustment_damage">🔧 Koreksi Kitab Rusak / Retur Cetak</option>
                        <option value="adjustment_opname">📋 Penyesuaian Stok Opname</option>
                        <option value="initial">🏁 Stok Awal Katalog</option>
                        <option value="sale">🛒 Keluar Penjualan / Pesanan</option>
                    </select>

                    {{-- Searchable Select2-Style Kitab Filter (Alpine.js) --}}
                    <div x-data="{
                            open: false,
                            q: '',
                            items: {{ Js::from($kitabSelectOptions) }},
                            get filtered() {
                                if (!this.q) return this.items;
                                const s = this.q.toLowerCase();
                                return this.items.filter(i => i.name.toLowerCase().includes(s) || i.sku.toLowerCase().includes(s));
                            }
                        }"
                        @click.outside="open = false"
                        class="relative">
                        <button type="button" @click="open = !open; if(open) $nextTick(() => $refs.filterKitabInput.focus())"
                            class="w-full px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-medium flex items-center justify-between gap-2 text-left cursor-pointer">
                            <span class="truncate">
                                @if($selectedFilterKitab)
                                    <strong class="font-mono text-emerald-600 dark:text-emerald-400">[{{ $selectedFilterKitab->sku }}]</strong> {{ $selectedFilterKitab->name }}
                                @else
                                    🔍 Filter Judul Kitab (Semua {{ count($allProductsList) }} Kitab)
                                @endif
                            </span>
                            <span class="text-slate-400 text-xs">▾</span>
                        </button>

                        <div x-show="open" x-cloak
                            class="absolute z-30 mt-1 w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
                            <div class="p-2 border-b border-slate-100 dark:border-slate-800">
                                <input x-ref="filterKitabInput" type="text" x-model="q"
                                    placeholder="Ketik nama kitab atau SKU..."
                                    class="w-full px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs outline-none focus:border-emerald-500">
                            </div>
                            <div class="max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/60 text-xs">
                                <button type="button"
                                    wire:click="$set('movementProductFilter', '')"
                                    @click="open = false; q = ''"
                                    class="w-full px-3.5 py-2 text-left font-bold text-emerald-600 dark:text-emerald-400 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">
                                    ✨ Tampilkan Semua Kitab ({{ count($allProductsList) }})
                                </button>
                                <template x-for="item in filtered" :key="item.id">
                                    <button type="button"
                                        @click="$wire.set('movementProductFilter', item.id); open = false; q = ''"
                                        class="w-full px-3.5 py-2 text-left hover:bg-emerald-50 dark:hover:bg-emerald-950/40 flex items-center justify-between gap-2 cursor-pointer">
                                        <span class="truncate">
                                            <strong class="font-mono text-[11px] text-slate-500" x-text="'[' + item.sku + ']'"></strong>
                                            <span class="font-semibold text-slate-800 dark:text-slate-200 ml-1" x-text="item.name"></span>
                                        </span>
                                        <span class="text-[10px] font-bold text-slate-400 flex-shrink-0" x-text="item.stock"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tampilan Mobile (< 768px) untuk Riwayat Kartu Stok --}}
                <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($stockMovements as $mov)
                        <div class="p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[10px] text-slate-400">
                                    {{ $mov->movement_date ? $mov->movement_date->format('d M Y') : $mov->created_at?->format('d M Y') }} • {{ $mov->movement_code }}
                                </span>
                                @if($mov->type === 'restock_print')
                                    <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[10px] font-extrabold">🖨️ SELESAI CETAK</span>
                                @elseif($mov->type === 'restock_buy')
                                    <span class="px-2 py-0.5 rounded bg-blue-500/15 text-blue-600 dark:text-blue-400 text-[10px] font-extrabold">📦 KULAKAN</span>
                                @elseif($mov->type === 'adjustment_damage')
                                    <span class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-600 dark:text-rose-400 text-[10px] font-extrabold">🔧 RUSAK / RETUR</span>
                                @elseif($mov->type === 'adjustment_opname')
                                    <span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-600 dark:text-amber-400 text-[10px] font-extrabold">📋 OPNAME</span>
                                @elseif($mov->type === 'sale')
                                    <span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-600 dark:text-purple-400 text-[10px] font-extrabold">🛒 TERJUAL</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-bold">🏁 STOK AWAL</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800 dark:text-white text-sm truncate">
                                        {{ $mov->product?->name ?? '(Kitab Dihapus)' }}
                                    </p>
                                    <span class="text-[11px] font-mono text-slate-400">{{ $mov->product?->sku ?? '-' }}</span>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <span class="text-sm font-black {{ $mov->quantity > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $mov->quantity > 0 ? '+' : '' }}{{ $mov->quantity }} {{ $mov->product?->unit ?? 'Eks' }}
                                    </span>
                                    <span class="block text-[10px] text-slate-400">
                                        Rak: {{ $mov->stock_before }} &rarr; <strong>{{ $mov->stock_after }}</strong>
                                    </span>
                                </div>
                            </div>

                            @if($mov->total_cost > 0)
                                <div class="p-2 rounded-lg bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/60 dark:border-emerald-800/50 flex items-center justify-between text-xs">
                                    <span class="text-slate-600 dark:text-slate-300">Biaya Cetak / Modal:</span>
                                    <strong class="text-emerald-700 dark:text-emerald-300">
                                        Rp {{ number_format((float) $mov->total_cost, 0, ',', '.') }}
                                        <span class="text-[10px] font-normal">(@ Rp {{ number_format((float) $mov->unit_cost, 0, ',', '.') }})</span>
                                    </strong>
                                </div>
                            @endif

                            @if($mov->notes)
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 italic">"{{ $mov->notes }}"</p>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-500">Belum ada riwayat mutasi stok kitab.</div>
                    @endforelse
                </div>

                {{-- Tampilan Tabel Desktop (>= 768px) untuk Riwayat Kartu Stok --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200/70 dark:border-slate-800">
                                <th class="py-3 px-4">Tanggal &amp; Kode</th>
                                <th class="py-3 px-4">Kitab</th>
                                <th class="py-3 px-4">Jenis Mutasi</th>
                                <th class="py-3 px-4 text-center">Perubahan</th>
                                <th class="py-3 px-4 text-center">Stok Rak</th>
                                <th class="py-3 px-4 text-right">Biaya Cetak / Pengeluaran</th>
                                <th class="py-3 px-4">Catatan &amp; Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            @forelse($stockMovements as $mov)
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="font-bold text-slate-700 dark:text-slate-200 block text-xs">
                                            {{ $mov->movement_date ? $mov->movement_date->format('d M Y') : $mov->created_at?->format('d M Y') }}
                                        </span>
                                        <span class="font-mono text-[10px] text-slate-400">{{ $mov->movement_code }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-bold text-slate-600 dark:text-slate-300">
                                            {{ $mov->product?->sku ?? '-' }}
                                        </span>
                                        <p class="font-bold text-slate-800 dark:text-white text-xs sm:text-sm mt-0.5">
                                            {{ $mov->product?->name ?? '(Kitab Dihapus)' }}
                                        </p>
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($mov->type === 'restock_print')
                                            <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-xs font-extrabold">
                                                🖨️ Selesai Cetak
                                            </span>
                                        @elseif($mov->type === 'restock_buy')
                                            <span class="px-2.5 py-1 rounded-lg bg-blue-500/15 text-blue-600 dark:text-blue-400 text-xs font-extrabold">
                                                📦 Masuk Kulakan
                                            </span>
                                        @elseif($mov->type === 'adjustment_damage')
                                            <span class="px-2.5 py-1 rounded-lg bg-rose-500/15 text-rose-600 dark:text-rose-400 text-xs font-extrabold">
                                                🔧 Rusak / Retur Cetak
                                            </span>
                                        @elseif($mov->type === 'adjustment_opname')
                                            <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 text-xs font-extrabold">
                                                📋 Stok Opname
                                            </span>
                                        @elseif($mov->type === 'sale')
                                            <span class="px-2.5 py-1 rounded-lg bg-purple-500/15 text-purple-600 dark:text-purple-400 text-xs font-extrabold">
                                                🛒 Penjualan
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold">
                                                🏁 Stok Awal
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="font-black text-sm {{ $mov->quantity > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ $mov->quantity > 0 ? '+' : '' }}{{ $mov->quantity }} {{ $mov->product?->unit ?? 'Eks' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center text-xs text-slate-500">
                                        {{ $mov->stock_before }} &rarr; <strong class="text-slate-800 dark:text-white">{{ $mov->stock_after }}</strong>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        @if($mov->total_cost > 0)
                                            <span class="font-extrabold text-slate-900 dark:text-white text-xs sm:text-sm">
                                                Rp {{ number_format((float) $mov->total_cost, 0, ',', '.') }}
                                            </span>
                                            <span class="block text-[10px] text-slate-400">
                                                @ Rp {{ number_format((float) $mov->unit_cost, 0, ',', '.') }}/{{ $mov->product?->unit ?? 'Eks' }}
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-xs">
                                        <p class="text-slate-700 dark:text-slate-300">{{ $mov->notes ?: '-' }}</p>
                                        <span class="text-[10px] text-slate-400">Oleh: {{ $mov->creator?->name ?? 'Sistem' }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-sm text-slate-500">
                                        Belum ada riwayat mutasi stok kitab.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        @if($stockMovements->total() > 0)
                            Menampilkan <strong class="text-slate-800 dark:text-white">{{ $stockMovements->firstItem() }}–{{ $stockMovements->lastItem() }}</strong>
                            dari <strong class="text-slate-800 dark:text-white">{{ $stockMovements->total() }}</strong> catatan mutasi
                        @else
                            Tidak ada catatan mutasi stok
                        @endif
                    </div>
                    @if($stockMovements->hasPages())
                        <div>
                            {{ $stockMovements->links(data: ['scrollTo' => false]) }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- KONTEN TAB 2: MASTER FAN ILMU / KATEGORI KITAB (RESPONSIF HP)     --}}
    {{-- ================================================================= --}}
    @if($activeTab === 'categories' && $canViewCatalog)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="p-4 sm:p-6 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                        🏷️ Master Kategori / Fan Ilmu Kitab
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Atur pengelompokan Fan Ilmu kitab. Jika nama kategori diubah, seluruh kitab di kategori tersebut otomatis ikut diperbarui.
                    </p>
                </div>

                @if($canManage)
                    <button type="button" wire:click="openCreateCategoryModal"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-bold shadow-md shadow-emerald-600/20 transition-all cursor-pointer">
                        <span>+ Tambah Fan Ilmu Baru</span>
                    </button>
                @endif
            </div>

            {{-- Tampilan Mobile (< 768px) untuk Master Fan Ilmu --}}
            <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($masterCategories as $cat)
                    @php
                        $countInCat = $productCountByCategory[$cat->name] ?? 0;
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] font-mono text-slate-400">#{{ $cat->sort_order }}</span>
                                    @if($cat->code_prefix)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono text-[10px] font-bold text-slate-700 dark:text-slate-300">
                                            {{ $cat->code_prefix }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="font-extrabold text-slate-800 dark:text-white text-sm mt-0.5">{{ $cat->name }}</h3>
                                @if($cat->description)
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $cat->description }}</p>
                                @endif
                            </div>
                            <button type="button" wire:click="$set('categoryFilter', '{{ $cat->name }}'); switchTab('catalog')"
                                class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 flex-shrink-0 cursor-pointer">
                                {{ $countInCat }} Kitab
                            </button>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <button type="button" wire:click="confirmToggleCategoryActive('{{ $cat->id }}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer {{ $cat->is_active ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-slate-200 dark:bg-slate-800 text-slate-500' }}">
                                <span class="w-2 h-2 rounded-full {{ $cat->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                <span>{{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </button>

                            @if($canManage)
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="openEditCategoryModal('{{ $cat->id }}')"
                                        class="px-3.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">
                                        ✏️ Edit
                                    </button>
                                    <button type="button" wire:click="confirmDeleteCategory('{{ $cat->id }}')"
                                        class="p-1.5 rounded-xl bg-rose-500/10 text-rose-500 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">Belum ada kategori Fan Ilmu terdaftar.</div>
                @endforelse
            </div>

            {{-- Tampilan Tabel Desktop (>= 768px) untuk Master Fan Ilmu --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/70 dark:border-slate-800">
                            <th class="py-3.5 px-4 w-16 text-center">Urutan</th>
                            <th class="py-3.5 px-4">Kode Prefix</th>
                            <th class="py-3.5 px-4">Nama Fan Ilmu / Kategori</th>
                            <th class="py-3.5 px-4">Deskripsi Kategori</th>
                            <th class="py-3.5 px-4 text-center">Jumlah Kitab</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            @if($canManage)
                                <th class="py-3.5 px-4 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-sm">
                        @forelse($masterCategories as $cat)
                            @php
                                $countInCat = $productCountByCategory[$cat->name] ?? 0;
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3.5 px-4 text-center font-mono text-xs text-slate-400">
                                    #{{ $cat->sort_order }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-mono text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $cat->code_prefix ?: '-' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-extrabold text-slate-800 dark:text-white">
                                    {{ $cat->name }}
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $cat->description ?: '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <button type="button" wire:click="$set('categoryFilter', '{{ $cat->name }}'); switchTab('catalog')"
                                        class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500 hover:text-white transition-all cursor-pointer">
                                        {{ $countInCat }} Kitab
                                    </button>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <button type="button" wire:click="confirmToggleCategoryActive('{{ $cat->id }}')"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer {{ $cat->is_active ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-slate-200 dark:bg-slate-800 text-slate-500' }}">
                                        <span class="w-2 h-2 rounded-full {{ $cat->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </td>
                                @if($canManage)
                                    <td class="py-3.5 px-4 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" wire:click="openEditCategoryModal('{{ $cat->id }}')"
                                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-emerald-500 hover:text-white dark:bg-slate-800 dark:hover:bg-emerald-600 text-slate-700 dark:text-slate-200 text-xs font-bold transition-all cursor-pointer">
                                                Edit
                                            </button>
                                            <button type="button" wire:click="confirmDeleteCategory('{{ $cat->id }}')"
                                                class="p-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 hover:text-white text-rose-500 transition-all cursor-pointer"
                                                title="Hapus Kategori">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-sm text-slate-500">
                                    Belum ada kategori Fan Ilmu terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- KONTEN TAB 3: IMPORT & EXPORT MASSAL (EXCEL PREVIEW & BATCH FOTO) --}}
    {{-- ================================================================= --}}
    @if($activeTab === 'bulk_import' && $canManage)
        <div class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs flex flex-col justify-between space-y-5">
                    <div>
                        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-xs font-bold mb-2">
                            📊 Langkah 1: Template &amp; Export Excel
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                            Unduh Template atau Export Data ~100 Kitab
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            File Excel dilengkapi dengan <strong>3 Sheet otomatis</strong>: Sheet <em>Data Kitab Koperasi</em> (dengan dropdown Fan Ilmu), Sheet <em>Daftar Fan Ilmu Valid</em>, dan Sheet <em>Petunjuk Pengisian Lengkap</em>.
                        </p>

                        <div class="mt-4 p-3.5 sm:p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 space-y-2 text-xs text-slate-600 dark:text-slate-300">
                            <p class="font-bold text-slate-800 dark:text-white">💡 Keunggulan Import Excel Koperasi:</p>
                            <ul class="list-disc list-inside space-y-1">
                                <li>Jika <strong>Kode SKU belum ada</strong>, sistem otomatis membuat kitab baru.</li>
                                <li>Jika <strong>Kode SKU sudah ada</strong>, sistem otomatis meng-update harga/stok/deskripsi kitab tersebut.</li>
                                <li>Anda bisa klik <strong>Export Katalog Saat Ini</strong>, edit harga/stok di Excel, lalu upload kembali!</li>
                            </ul>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5 pt-2">
                        <button type="button" wire:click="downloadExcelTemplate"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-bold shadow-md shadow-emerald-600/20 transition-all cursor-pointer">
                            <span>📄 Download Template Excel</span>
                        </button>

                        <button type="button" wire:click="exportCatalogExcel"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs sm:text-sm font-bold transition-all cursor-pointer">
                            <span>📊 Export Katalog ({{ $totalProductsCount }} Kitab)</span>
                        </button>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs flex flex-col justify-between space-y-4">
                    <div>
                        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 text-xs font-bold mb-2">
                            📥 Langkah 2: Upload &amp; Preview Excel
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                            Import Data Kitab via Excel (Wajib Preview)
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Data dari Excel <strong>tidak langsung masuk ke database</strong>. Sistem akan menampilkan tabel pratinjau (preview) untuk Anda periksa terlebih dahulu.
                        </p>

                        <div class="mt-4 rounded-2xl border-2 border-dashed border-emerald-300 dark:border-emerald-700/70 bg-emerald-50/40 dark:bg-emerald-950/20 p-5 sm:p-6 text-center">
                            <span class="text-3xl block mb-2">📑</span>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-2">
                                Pilih File Excel Katalog Kitab (.xlsx / .xls / .csv)
                            </label>
                            <input type="file" wire:model="excelImportFile" accept=".xlsx,.xls,.csv"
                                class="block w-full text-xs text-slate-500 file:mx-auto file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-500 cursor-pointer">
                            <div wire:loading wire:target="excelImportFile" class="mt-3 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                ⏳ Sedang membaca &amp; memvalidasi isi berkas Excel...
                            </div>
                            @error('excelImportFile') <span class="text-xs text-rose-500 mt-2 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="text-[11px] text-slate-400">
                        Pastikan urutan kolom sesuai dengan Sheet pertama pada Template Excel Koperasi.
                    </div>
                </div>
            </div>

            {{-- TABEL PREVIEW IMPORT EXCEL --}}
            @if($excelPreviewReady)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border-2 border-emerald-500/60 shadow-xl overflow-hidden">
                    <div class="p-4 sm:p-5 bg-emerald-50/80 dark:bg-emerald-950/50 border-b border-emerald-200 dark:border-emerald-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-xs font-extrabold">
                                    PREVIEW IMPORT EXCEL
                                </span>
                                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">
                                    {{ count($excelValidRows) }} Baris Valid
                                </span>
                                @if(count($excelInvalidRows) > 0)
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white text-xs font-extrabold">
                                        {{ count($excelInvalidRows) }} Baris Error
                                    </span>
                                @endif
                            </div>
                            <h3 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white mt-1">
                                Tinjau Data Kitab Sebelum Disimpan ke Database
                            </h3>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <button type="button" wire:click="cancelExcelPreview"
                                class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">
                                Batal / Tutup Preview
                            </button>
                            @if(count($excelValidRows) > 0)
                                <button type="button" wire:click="confirmExcelImport"
                                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-extrabold shadow-lg shadow-emerald-600/25 cursor-pointer">
                                    ✅ Konfirmasi &amp; Simpan {{ count($excelValidRows) }} Kitab
                                </button>
                            @endif
                        </div>
                    </div>

                    @if(count($excelInvalidRows) > 0)
                        <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border-b border-rose-200 dark:border-rose-800/60">
                            <h4 class="text-xs font-extrabold text-rose-700 dark:text-rose-300 uppercase tracking-wider mb-2">
                                ⚠️ Baris yang Dilewati Karena Tidak Valid ({{ count($excelInvalidRows) }} Baris):
                            </h4>
                            <div class="space-y-1 max-h-40 overflow-y-auto text-xs text-rose-600 dark:text-rose-300">
                                @foreach($excelInvalidRows as $inv)
                                    <div>
                                        • <strong>Baris {{ $inv['row'] }}</strong> [{{ $inv['sku'] }} - {{ $inv['name'] }}]:
                                        {{ implode(', ', $inv['errors']) }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="overflow-x-auto max-h-96">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-100 dark:bg-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 sticky top-0">
                                    <th class="py-2.5 px-3">Baris</th>
                                    <th class="py-2.5 px-3">Aksi</th>
                                    <th class="py-2.5 px-3">SKU</th>
                                    <th class="py-2.5 px-3">Nama Kitab &amp; Muallif</th>
                                    <th class="py-2.5 px-3">Fan Ilmu</th>
                                    <th class="py-2.5 px-3 text-right">Modal</th>
                                    <th class="py-2.5 px-3 text-right">Harga Jual</th>
                                    <th class="py-2.5 px-3 text-center">Stok</th>
                                    <th class="py-2.5 px-3">Deskripsi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($excelValidRows as $row)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td class="py-2.5 px-3 font-mono text-slate-400">#{{ $row['row'] }}</td>
                                        <td class="py-2.5 px-3">
                                            @if($row['mode'] === 'BARU')
                                                <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-extrabold text-[10px]">
                                                    + KITAB BARU
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-600 dark:text-amber-400 font-extrabold text-[10px]">
                                                    ↻ UPDATE SKU
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 font-mono font-bold text-slate-700 dark:text-slate-200">{{ $row['sku'] }}</td>
                                        <td class="py-2.5 px-3">
                                            <p class="font-bold text-slate-800 dark:text-white">{{ $row['name'] }}</p>
                                            @if($row['author'])
                                                <p class="text-[11px] text-slate-400">{{ $row['author'] }}</p>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 font-semibold text-emerald-600 dark:text-emerald-400">{{ $row['category'] }}</td>
                                        <td class="py-2.5 px-3 text-right">Rp {{ number_format($row['cost_price'], 0, ',', '.') }}</td>
                                        <td class="py-2.5 px-3 text-right font-bold">Rp {{ number_format($row['selling_price'], 0, ',', '.') }}</td>
                                        <td class="py-2.5 px-3 text-center font-bold">{{ $row['stock'] }} {{ $row['unit'] }}</td>
                                        <td class="py-2.5 px-3 text-slate-500 truncate max-w-xs">{{ $row['description'] ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- PANEL BATCH UPLOAD FOTO KITAB --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-4">
                    <div>
                        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 text-xs font-bold mb-2">
                            🖼️ Batch Upload &amp; Auto-Kompresi Foto Kitab (Maks. 3 Foto per SKU)
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                            Unggah Banyak Foto Kitab Sekaligus Sesuai Kode SKU
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Semua foto yang diunggah otomatis <strong>dikompresi ke format WebP tajam</strong> (hemat hingga 80–90% penyimpanan server) dan langsung dipasangkan ke kitab yang memiliki Kode SKU sesuai nama file.
                        </p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs space-y-1 flex-shrink-0">
                        <p class="font-extrabold text-slate-700 dark:text-slate-200">📌 Aturan Penamaan File Foto:</p>
                        <p class="font-mono text-[11px] text-emerald-600 dark:text-emerald-400">• <strong>KTB-001.jpg</strong> / <strong>KTB-001_1.jpg</strong> &rarr; Foto 1</p>
                        <p class="font-mono text-[11px] text-blue-600 dark:text-blue-400">• <strong>KTB-001_2.jpg</strong> / <strong>KTB-001-2.png</strong> &rarr; Foto 2</p>
                        <p class="font-mono text-[11px] text-purple-600 dark:text-purple-400">• <strong>KTB-001_3.jpg</strong> / <strong>KTB-001-3.jpg</strong> &rarr; Foto 3</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 bg-slate-50/50 dark:bg-slate-800/30 flex flex-col justify-between space-y-4">
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-800 dark:text-white">
                                📂 Cara 1: Pilih Banyak File Foto Sekaligus dari Folder
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Pilih beberapa foto sekaligus dari galeri HP atau folder komputer Anda.
                            </p>

                            <div class="mt-4">
                                <input type="file" wire:model="batchPhotoFiles" multiple accept="image/*"
                                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-500/15 file:text-emerald-600 hover:file:bg-emerald-500/25 cursor-pointer">
                                <div wire:loading wire:target="batchPhotoFiles" class="text-xs font-bold text-emerald-600 mt-2">
                                    ⏳ Mengunggah file gambar ke antrean...
                                </div>
                                @error('batchPhotoFiles') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                @error('batchPhotoFiles.*') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2">
                            <span class="text-xs font-semibold text-slate-500">
                                {{ count($batchPhotoFiles) > 0 ? count($batchPhotoFiles) . ' file foto siap diproses' : 'Belum ada file dipilih' }}
                            </span>
                            <button type="button" wire:click="processBatchPhotoFiles"
                                wire:loading.attr="disabled"
                                class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-bold shadow-sm transition-all cursor-pointer">
                                ⚡ Proses &amp; Kompres Foto Terpilih
                            </button>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 bg-slate-50/50 dark:bg-slate-800/30 flex flex-col justify-between space-y-4">
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-800 dark:text-white">
                                🗜️ Cara 2: Upload 1 File Arsip .ZIP Berisi Foto Kitab
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Satukan seluruh foto kitab ke dalam satu file <strong>.zip</strong>, lalu unggah untuk diekstrak &amp; dikompresi otomatis.
                            </p>

                            <div class="mt-4">
                                <input type="file" wire:model="batchZipFile" accept=".zip"
                                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-500/15 file:text-amber-600 hover:file:bg-amber-500/25 cursor-pointer">
                                <div wire:loading wire:target="batchZipFile" class="text-xs font-bold text-amber-600 mt-2">
                                    ⏳ Mengunggah arsip .ZIP...
                                </div>
                                @error('batchZipFile') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2">
                            <span class="text-xs font-semibold text-slate-500">
                                {{ $batchZipFile ? 'File ZIP siap diekstrak' : 'Maksimal ukuran ZIP 50 MB' }}
                            </span>
                            <button type="button" wire:click="processBatchZipFile"
                                wire:loading.attr="disabled"
                                class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-50 text-slate-950 text-xs font-extrabold shadow-sm transition-all cursor-pointer">
                                🗜️ Ekstrak &amp; Pasang Foto dari ZIP
                            </button>
                        </div>
                    </div>
                </div>

                @if(!empty($batchPhotoResults))
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-xs sm:text-sm font-extrabold text-slate-800 dark:text-white">
                                📋 Laporan Hasil Batch Upload &amp; Kompresi ({{ count($batchPhotoResults) }} File)
                            </h4>
                            <button type="button" wire:click="$set('batchPhotoResults', [])"
                                class="text-xs text-slate-400 hover:text-slate-600 font-semibold cursor-pointer">
                                Bersihkan Laporan
                            </button>
                        </div>
                        <div class="overflow-x-auto max-h-72 border border-slate-200 dark:border-slate-800 rounded-xl">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-100 dark:bg-slate-800 text-[11px] font-bold uppercase text-slate-500">
                                        <th class="py-2 px-3">Nama File</th>
                                        <th class="py-2 px-3">Status</th>
                                        <th class="py-2 px-3">SKU &amp; Nama Kitab</th>
                                        <th class="py-2 px-3 text-center">Slot</th>
                                        <th class="py-2 px-3 text-right">Asli</th>
                                        <th class="py-2 px-3 text-right">Kompresi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach($batchPhotoResults as $res)
                                        <tr>
                                            <td class="py-2 px-3 font-mono">{{ $res['filename'] }}</td>
                                            <td class="py-2 px-3">
                                                @if($res['status'] === 'matched')
                                                    <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 font-bold text-[10px]">
                                                        ✅ TERPASANG
                                                    </span>
                                                @elseif($res['status'] === 'failed')
                                                    <span class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-500 font-bold text-[10px]">
                                                        GAGAL DISIMPAN
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-500 font-bold text-[10px]">
                                                        ❌ TIDAK COCOK
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3">
                                                @if($res['status'] === 'matched')
                                                    <strong class="font-mono text-emerald-600">{{ $res['sku'] }}</strong> — {{ $res['product_name'] }}
                                                @elseif($res['status'] === 'failed')
                                                    <strong class="font-mono text-rose-500">{{ $res['sku'] }}</strong> — {{ $res['product_name'] }}
                                                @else
                                                    <span class="text-slate-400">{{ $res['product_name'] }}</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-center font-bold">{{ $res['slot'] }}</td>
                                            <td class="py-2 px-3 text-right text-slate-400">{{ $res['original_kb'] }} KB</td>
                                            <td class="py-2 px-3 text-right font-bold text-emerald-600">
                                                @if($res['status'] === 'matched')
                                                    {{ $res['compressed_kb'] }} KB
                                                    @if($res['saved_percent'] > 0)
                                                        <span class="text-[10px] text-emerald-500">(Hemat {{ $res['saved_percent'] }}%)</span>
                                                    @endif
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- KONTEN TAB 4: PENGATURAN QRIS, REKENING & WA ADMIN KOPERASI       --}}
    {{-- ================================================================= --}}
    @if($activeTab === 'settings' && $canManageSettings)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
            <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-5">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                        Pengaturan Identitas, WhatsApp &amp; Pembayaran Koperasi
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Informasi ini akan ditampilkan pada Halaman Katalog Publik, halaman Checkout Pemesan Putri/Pengurus, serta pada Kuitansi/Nota Koperasi.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Unit Koperasi</label>
                        <input type="text" wire:model="settingKoperasiName"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        @error('settingKoperasiName') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Sapaan Admin Koperasi</label>
                        <input type="text" wire:model="settingAdminContactName" placeholder="Misal: Kang Admin Koperasi"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        @error('settingAdminContactName') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nomor WhatsApp Admin Koperasi</label>
                        <input type="text" wire:model="settingWhatsappAdmin" placeholder="Misal: 6281234567890"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        <span class="text-[11px] text-slate-400 mt-1 block">Dipakai untuk tombol "Pesan via WA" oleh pembeli luar yang tidak punya akun.</span>
                        @error('settingWhatsappAdmin') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Lokasi Pengambilan Kitab</label>
                        <input type="text" wire:model="settingPickupLocation" placeholder="Misal: Kantor Koperasi Kitab (Depan Madrasah Putra)"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-white mb-3">🏦 Rekening Transfer Manual Koperasi</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Bank</label>
                            <input type="text" wire:model="settingBankName" placeholder="Misal: BSI / BRI"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nomor Rekening</label>
                            <input type="text" wire:model="settingBankAccountNumber" placeholder="Misal: 7123456789"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Atas Nama Rekening</label>
                            <input type="text" wire:model="settingBankAccountHolder" placeholder="Koperasi Al-Fithroh"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Catatan Kaki Nota / Kuitansi Koperasi</label>
                    <input type="text" wire:model="settingReceiptFooterNote"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                </div>

                @if($canManageSettings)
                    <div class="pt-3 flex justify-end">
                        <button type="button" wire:click="saveSettings"
                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm shadow-lg shadow-emerald-600/20 transition-all cursor-pointer">
                            💾 Simpan Pengaturan Koperasi
                        </button>
                    </div>
                @endif
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs flex flex-col justify-between space-y-4">
                <div>
                    <h3 class="text-base font-extrabold text-slate-800 dark:text-white">📱 Gambar QRIS Koperasi</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Unggah gambar barcode QRIS statis Koperasi agar pemesan dapat langsung melakukan scan saat memilih pembayaran QRIS.
                    </p>

                    <div class="mt-4 rounded-2xl border-2 border-dashed border-slate-200 dark:border-slate-700 p-4 text-center bg-slate-50/50 dark:bg-slate-800/40">
                        @if($qrisUpload)
                            <img src="{{ $qrisUpload->temporaryUrl() }}" alt="Preview QRIS Baru" class="max-h-64 mx-auto rounded-xl shadow-md">
                            <span class="text-[11px] text-emerald-600 font-bold block mt-2">Preview QRIS Baru (Klik Simpan Pengaturan)</span>
                        @elseif($existingQrisPath)
                            <img src="{{ asset('storage/' . $existingQrisPath) }}" alt="QRIS Koperasi" class="max-h-64 mx-auto rounded-xl shadow-md">
                        @else
                            <div class="py-10 space-y-2">
                                <span class="text-4xl block">📷</span>
                                <p class="text-xs text-slate-500">Belum ada gambar QRIS yang diunggah.</p>
                            </div>
                        @endif
                    </div>

                    @if($canManageSettings)
                        <div class="mt-4 space-y-2">
                            <input type="file" wire:model="qrisUpload" accept="image/*"
                                class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-500/15 file:text-emerald-600 hover:file:bg-emerald-500/25 cursor-pointer">
                            @error('qrisUpload') <span class="text-xs text-rose-500 block">{{ $message }}</span> @enderror

                            @if($existingQrisPath)
                                <button type="button" wire:click="removeQrisImage"
                                    class="text-xs text-rose-500 hover:underline font-semibold cursor-pointer">
                                    Hapus Gambar QRIS Saat Ini
                                </button>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/70 dark:border-emerald-800/60 text-xs text-emerald-800 dark:text-emerald-200">
                    💡 <strong>Tips:</strong> Gambar QRIS juga otomatis dikompresi agar cepat dimuat oleh HP pemesan.
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL KONFIRMASI PERINGATAN UBAH STATUS TAMPIL KATALOG / KATEGORI --}}
    {{-- ================================================================= --}}
    @if($showToggleStatusModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-xl font-bold flex-shrink-0 {{ $togglingCurrentState ? 'bg-amber-500/15 text-amber-500' : 'bg-emerald-500/15 text-emerald-500' }}">
                        {{ $togglingCurrentState ? '⚠️' : '✅' }}
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800 dark:text-white">
                            @if($toggleTargetType === 'category')
                                {{ $togglingCurrentState ? 'Nonaktifkan Kategori Fan Ilmu?' : 'Aktifkan Kembali Kategori Fan Ilmu?' }}
                            @else
                                {{ $togglingCurrentState ? 'Sembunyikan Kitab dari Katalog?' : 'Tampilkan Kembali Kitab di Katalog?' }}
                            @endif
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Konfirmasi perubahan status agar tidak terjadi salah tekan.
                        </p>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl {{ $togglingCurrentState ? 'bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-900 dark:text-amber-200' : 'bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-900 dark:text-emerald-200' }} text-xs space-y-1">
                    <p class="font-bold">
                        {{ $toggleTargetType === 'category' ? 'Fan Ilmu:' : 'Nama Kitab:' }} "{{ $togglingItemName }}"
                    </p>
                    @if($toggleTargetType === 'category')
                        <p>
                            {{ $togglingCurrentState
                                ? 'Kategori ini akan dinonaktifkan dari pilihan form tambah kitab baru.'
                                : 'Kategori ini akan kembali aktif di daftar pilihan Fan Ilmu.' }}
                        </p>
                    @else
                        <p>
                            {{ $togglingCurrentState
                                ? 'Perhatian: Jika disembunyikan, kitab ini TIDAK akan muncul di Halaman Katalog Publik maupun pencarian Kasir sampai Anda mengaktifkannya kembali.'
                                : 'Kitab ini akan kembali ditampilkan di Halaman Katalog Publik dan Kasir Koperasi.' }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-1">
                    <button type="button" wire:click="$set('showToggleStatusModal', false)"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="executeToggleStatus"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl text-white text-xs font-extrabold cursor-pointer shadow-md {{ $togglingCurrentState ? 'bg-amber-600 hover:bg-amber-500 shadow-amber-600/20' : 'bg-emerald-600 hover:bg-emerald-500 shadow-emerald-600/20' }}">
                        {{ $togglingCurrentState ? 'Ya, Sembunyikan' : 'Ya, Tampilkan di Katalog' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL TAMBAH / EDIT KITAB (3 SLOT FOTO TERKOMPRESI + DESKRIPSI)   --}}
    {{-- ================================================================= --}}
    @if($showProductModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-xs overflow-y-auto">
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl max-w-2xl w-full overflow-hidden my-4 sm:my-8">
                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                            {{ $editingProductId ? 'Edit Data Kitab' : 'Tambah Kitab Baru ke Katalog' }}
                        </h3>
                        <p class="text-[11px] sm:text-xs text-slate-500">Mendukung hingga 3 foto produk (otomatis dikompresi ke WebP) dan deskripsi kitab.</p>
                    </div>
                    <button type="button" wire:click="$set('showProductModal', false)" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl cursor-pointer">
                        ✕
                    </button>
                </div>

                <div class="p-5 sm:p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kode Kitab (SKU) *</label>
                            <input type="text" wire:model="sku"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-mono uppercase">
                            @error('sku') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Kitab *</label>
                            <input type="text" wire:model="name" placeholder="Misal: Fathul Qorib Al-Mujib (Kosongan)"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                            @error('name') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Muallif / Penulis / Cetakan</label>
                            <input type="text" wire:model="author" placeholder="Misal: Syaikh Ibnu Qosim Al-Ghozzi"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Fan Ilmu / Kategori *</label>
                            <select wire:model.live="category"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                                @foreach($masterCategories as $mCat)
                                    <option value="{{ $mCat->name }}">{{ $mCat->name }}</option>
                                @endforeach
                                <option value="__custom__">+ Ketik Kategori / Fan Ilmu Baru...</option>
                            </select>
                        </div>
                    </div>

                    @if($category === '__custom__')
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Kategori / Fan Ilmu Baru *</label>
                            <input type="text" wire:model="customCategory" placeholder="Misal: Ushul Fiqih / Mantiq / Falak"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-emerald-400 text-sm">
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Deskripsi Kitab (Opsional)
                        </label>
                        <textarea wire:model="description" rows="2"
                            placeholder="Tuliskan keterangan kitab (misal: Cetakan Pondok, Kertas Kuning Kosongan, 64 Halaman, dipakai untuk Madrasah Kelas 1 Ula)..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm"></textarea>
                        @error('description') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Estimasi Biaya Cetak / Modal per Eks (Rp)</label>
                            <input type="number" wire:model="costPrice" min="0"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                            <span class="text-[11px] text-slate-400">Hanya dilihat oleh Admin Koperasi</span>
                            @error('costPrice') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-emerald-700 dark:text-emerald-400 mb-1">Harga Jual Koperasi (Rp) *</label>
                            <input type="number" wire:model="sellingPrice" min="0" placeholder="Misal: 15000"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/30 border border-emerald-400 dark:border-emerald-700 text-sm font-bold">
                            <span class="text-[11px] text-slate-400">Potongan diskon bisa diinput manual saat transaksi</span>
                            @error('sellingPrice') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                {{ $editingProductId ? 'Stok Saat Ini (Rak)' : 'Stok Fisik Awal' }}
                            </label>
                            <input type="number" wire:model="initialStock" min="0" {{ $editingProductId ? 'disabled' : '' }}
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm {{ $editingProductId ? 'opacity-60 cursor-not-allowed' : '' }}">
                            @if($editingProductId)
                                <span class="text-[10px] text-amber-600 dark:text-amber-400 block mt-0.5">Perubahan stok dilakukan lewat menu Mutasi/Cetak (Tahap 2).</span>
                            @endif
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-amber-700 dark:text-amber-400 mb-1">Batas Pengingat Stok Menipis *</label>
                            <input type="number" wire:model="minStockAlert" min="0"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-amber-300 dark:border-amber-700 text-sm">
                            <span class="text-[10px] text-slate-400">Muncul peringatan jika stok &le; angka ini</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Satuan</label>
                            <input type="text" wire:model="unit" placeholder="Eks / Pcs"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                Foto Kitab — Maksimal 3 Foto (Opsional, Otomatis Dikompresi)
                            </label>
                            <span class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">WebP Auto-Compress</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="p-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col items-center text-center space-y-2">
                                <span class="text-[11px] font-extrabold text-emerald-600 dark:text-emerald-400">1. Sampul Utama</span>
                                @if($photoUpload)
                                    <img src="{{ $photoUpload->temporaryUrl() }}" class="w-20 h-24 object-cover rounded-xl border border-emerald-400 shadow-xs">
                                @elseif($existingPhotoPath)
                                    <img src="{{ route('koperasi.product-photo', ['path' => $existingPhotoPath]) }}" class="w-20 h-24 object-cover rounded-xl border border-slate-300 shadow-xs">
                                @else
                                    <div class="w-20 h-24 rounded-xl bg-slate-200/70 dark:bg-slate-800 flex items-center justify-center text-2xl">📗</div>
                                @endif
                                <input type="file" wire:model="photoUpload" accept="image/*"
                                    class="block w-full text-[11px] text-slate-500 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-emerald-500/15 file:text-emerald-600 cursor-pointer">
                                @if($existingPhotoPath || $photoUpload)
                                    <button type="button" wire:click="removePhotoSlot(1)" class="text-[11px] text-rose-500 hover:underline font-semibold cursor-pointer">Hapus Foto 1</button>
                                @endif
                                @error('photoUpload') <span class="text-[11px] text-rose-500 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="p-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col items-center text-center space-y-2">
                                <span class="text-[11px] font-extrabold text-slate-600 dark:text-slate-300">2. Foto Kedua (Opsional)</span>
                                @if($photoUpload2)
                                    <img src="{{ $photoUpload2->temporaryUrl() }}" class="w-20 h-24 object-cover rounded-xl border border-emerald-400 shadow-xs">
                                @elseif($existingPhotoPath2)
                                    <img src="{{ route('koperasi.product-photo', ['path' => $existingPhotoPath2]) }}" class="w-20 h-24 object-cover rounded-xl border border-slate-300 shadow-xs">
                                @else
                                    <div class="w-20 h-24 rounded-xl bg-slate-200/70 dark:bg-slate-800 flex items-center justify-center text-2xl">📄</div>
                                @endif
                                <input type="file" wire:model="photoUpload2" accept="image/*"
                                    class="block w-full text-[11px] text-slate-500 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-slate-500/15 file:text-slate-600 dark:file:text-slate-300 cursor-pointer">
                                @if($existingPhotoPath2 || $photoUpload2)
                                    <button type="button" wire:click="removePhotoSlot(2)" class="text-[11px] text-rose-500 hover:underline font-semibold cursor-pointer">Hapus Foto 2</button>
                                @endif
                                @error('photoUpload2') <span class="text-[11px] text-rose-500 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="p-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col items-center text-center space-y-2">
                                <span class="text-[11px] font-extrabold text-slate-600 dark:text-slate-300">3. Foto Ketiga (Opsional)</span>
                                @if($photoUpload3)
                                    <img src="{{ $photoUpload3->temporaryUrl() }}" class="w-20 h-24 object-cover rounded-xl border border-emerald-400 shadow-xs">
                                @elseif($existingPhotoPath3)
                                    <img src="{{ route('koperasi.product-photo', ['path' => $existingPhotoPath3]) }}" class="w-20 h-24 object-cover rounded-xl border border-slate-300 shadow-xs">
                                @else
                                    <div class="w-20 h-24 rounded-xl bg-slate-200/70 dark:bg-slate-800 flex items-center justify-center text-2xl">📘</div>
                                @endif
                                <input type="file" wire:model="photoUpload3" accept="image/*"
                                    class="block w-full text-[11px] text-slate-500 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-slate-500/15 file:text-slate-600 dark:file:text-slate-300 cursor-pointer">
                                @if($existingPhotoPath3 || $photoUpload3)
                                    <button type="button" wire:click="removePhotoSlot(3)" class="text-[11px] text-rose-500 hover:underline font-semibold cursor-pointer">Hapus Foto 3</button>
                                @endif
                                @error('photoUpload3') <span class="text-[11px] text-rose-500 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" id="isActiveCheck" wire:model="isActive" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                        <label for="isActiveCheck" class="text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                            Tampilkan kitab ini di Katalog Publik &amp; Kasir Koperasi
                        </label>
                    </div>
                </div>

                <div class="px-5 sm:px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                    <button type="button" wire:click="$set('showProductModal', false)"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="saveProduct"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-600/20 cursor-pointer">
                        {{ $editingProductId ? 'Simpan Perubahan' : 'Simpan Kitab Baru' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL GALERI / LIGHTBOX PREVIEW 3 FOTO KITAB                      --}}
    {{-- ================================================================= --}}
    @if($showGalleryModal && !empty($galleryPhotos))
        <div class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-950/80 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-lg w-full overflow-hidden shadow-2xl">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 font-mono text-[10px] font-bold">{{ $galleryKitabSku }}</span>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white mt-0.5">{{ $galleryKitabName }}</h3>
                    </div>
                    <button type="button" wire:click="$set('showGalleryModal', false)" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl cursor-pointer">✕</button>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    <div class="h-64 sm:h-80 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center overflow-hidden">
                        <img src="{{ route('koperasi.product-photo', ['path' => $galleryPhotos[$galleryActiveIndex] ?? $galleryPhotos[0]]) }}"
                            alt="{{ $galleryKitabName }}"
                            class="max-h-full max-w-full object-contain">
                    </div>

                    @if(count($galleryPhotos) > 1)
                        <div class="flex items-center justify-center gap-3">
                            @foreach($galleryPhotos as $idx => $pPath)
                                <button type="button" wire:click="setGalleryIndex({{ $idx }})"
                                    class="w-14 h-18 sm:w-16 sm:h-20 rounded-xl overflow-hidden border-2 transition-all cursor-pointer {{ $galleryActiveIndex === $idx ? 'border-emerald-500 scale-105 shadow-md' : 'border-slate-200 dark:border-slate-700 opacity-60 hover:opacity-100' }}">
                                    <img src="{{ route('koperasi.product-photo', ['path' => $pPath]) }}" class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @if($galleryKitabDesc)
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 text-xs text-slate-600 dark:text-slate-300">
                            <strong class="block text-slate-800 dark:text-white mb-0.5">Deskripsi Kitab:</strong>
                            {{ $galleryKitabDesc }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL TAMBAH / EDIT KATEGORI FAN ILMU                             --}}
    {{-- ================================================================= --}}
    @if($showCategoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full overflow-hidden shadow-2xl">
                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-slate-800 dark:text-white">
                        {{ $editingCategoryId ? 'Edit Fan Ilmu / Kategori' : 'Tambah Fan Ilmu / Kategori Baru' }}
                    </h3>
                    <button type="button" wire:click="$set('showCategoryModal', false)" class="p-1.5 text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>

                <div class="p-5 sm:p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Fan Ilmu / Kategori *</label>
                        <input type="text" wire:model="catName" placeholder="Misal: Ushul Fiqih"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        @error('catName') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kode Prefix (Opsional)</label>
                            <input type="text" wire:model="catCodePrefix" placeholder="Misal: USH"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Urutan Tampil</label>
                            <input type="number" wire:model="catSortOrder" min="0"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Deskripsi Singkat</label>
                        <textarea wire:model="catDescription" rows="2" placeholder="Penjelasan bidang ilmu kitab..."
                            class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm"></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="catActiveCheck" wire:model="catIsActive" class="w-4 h-4 rounded text-emerald-600">
                        <label for="catActiveCheck" class="text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                            Aktifkan kategori ini di pilihan Fan Ilmu
                        </label>
                    </div>
                </div>

                <div class="px-5 sm:px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex flex-col-reverse sm:flex-row justify-end gap-2">
                    <button type="button" wire:click="$set('showCategoryModal', false)"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="saveCategory"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                        Simpan Fan Ilmu
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL TAHAP 2A: BATCH CATAT SELESAI CETAK / MASUK (MULTI-KITAB)   --}}
    {{-- ================================================================= --}}
    @if($showRestockModal)
        @php
            $batchRestockTotalTitles = count($restockBatchItems);
            $batchRestockTotalEks = collect($restockBatchItems)->sum(fn($r) => max(0, (int) ($r['qty'] ?? 0)));
            $batchRestockGrandCost = collect($restockBatchItems)->sum(function ($r) use ($restockCostMode) {
                $q = max(1, (int) ($r['qty'] ?? 1));
                return $restockCostMode === 'total'
                    ? max(0, (float) ($r['total_cost'] ?? 0))
                    : (max(0, (float) ($r['unit_cost'] ?? 0)) * $q);
            });
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-2.5 sm:p-4 bg-slate-950/75 backdrop-blur-xs overflow-y-auto">
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-4xl w-full overflow-hidden shadow-2xl my-4">
                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-emerald-50/60 dark:bg-emerald-950/30">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                            🖨️ Batch Catat Selesai Cetak / Kitab Masuk &amp; Biayanya
                        </h3>
                        <p class="text-[11px] sm:text-xs text-slate-500">
                            Cari &amp; pilih satu atau banyak kitab sekaligus, lalu masukkan jumlah selesai cetak dan biayanya dalam satu kali simpan.
                        </p>
                    </div>
                    <button type="button" wire:click="$set('showRestockModal', false)" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl cursor-pointer">✕</button>
                </div>

                <div class="p-4 sm:p-6 space-y-4 max-h-[78vh] overflow-y-auto">
                    {{-- Baris Pengaturan Umum Batch (Sumber Masuk, Tanggal, & Mode Input Biaya) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Sumber Kitab Masuk *</label>
                            <select wire:model.live="restockType"
                                class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-bold">
                                <option value="restock_print">🖨️ Selesai Cetak Kitab Mandiri</option>
                                <option value="restock_buy">📦 Kulakan / Beli Kitab Jadi</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Masuk *</label>
                            <input type="date" wire:model="restockDate"
                                class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Cara Input Biaya Cetak</label>
                            <div class="grid grid-cols-2 rounded-xl bg-white dark:bg-slate-900 p-1 border border-slate-200 dark:border-slate-700 text-[11px] font-bold">
                                <button type="button" wire:click="setRestockCostMode('total')"
                                    class="py-1.5 px-2 rounded-lg cursor-pointer {{ $restockCostMode === 'total' ? 'bg-emerald-600 text-white' : 'text-slate-500' }}">
                                    Total Biaya
                                </button>
                                <button type="button" wire:click="setRestockCostMode('unit')"
                                    class="py-1.5 px-2 rounded-lg cursor-pointer {{ $restockCostMode === 'unit' ? 'bg-emerald-600 text-white' : 'text-slate-500' }}">
                                    Biaya / Eks
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Searchable Select2-Style Kitab Picker (Tambah Kitab ke Daftar Batch) --}}
                    <div class="p-4 rounded-2xl border-2 border-emerald-500/30 bg-emerald-50/30 dark:bg-emerald-950/15 space-y-2.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <label class="text-xs font-extrabold text-slate-800 dark:text-white">
                                🔍 Cari &amp; Tambah Kitab ke Daftar Cetak (Ketik Nama / Kode SKU / Fan Ilmu)
                            </label>
                            @if($needsPrintCount > 0)
                                <button type="button" wire:click="addAllNeedsPrintToRestockBatch"
                                    class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-[11px] font-extrabold transition-all cursor-pointer self-start sm:self-auto">
                                    ⚡ + Muat Semua Kitab Habis/Menipis ({{ $needsPrintCount }} Kitab)
                                </button>
                            @endif
                        </div>

                        <div x-data="{ pickerOpen: false }" @click.outside="pickerOpen = false" class="relative">
                            <input type="text"
                                wire:model.live.debounce.200ms="restockPickerSearch"
                                @focus="pickerOpen = true"
                                @input="pickerOpen = true"
                                placeholder="Ketik misal: 'Fathul', 'Jurumiyah', 'KTB-105', atau 'Fiqih' lalu klik kitab untuk menambah..."
                                class="w-full px-4 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-emerald-400 dark:border-emerald-700 text-xs sm:text-sm outline-none focus:ring-2 focus:ring-emerald-500">

                            <div x-show="pickerOpen" x-cloak
                                class="absolute z-40 mt-1 w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-h-60 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($restockPickerResults as $pick)
                                    @php
                                        $alreadyInBatch = isset($restockBatchItems[$pick->id]);
                                    @endphp
                                    <button type="button"
                                        wire:click="addProductToRestockBatch('{{ $pick->id }}')"
                                        @click="pickerOpen = false"
                                        class="w-full px-4 py-2.5 text-left hover:bg-emerald-50 dark:hover:bg-emerald-950/40 flex items-center justify-between gap-3 cursor-pointer {{ $alreadyInBatch ? 'opacity-50' : '' }}">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono text-[10px] font-bold">{{ $pick->sku }}</span>
                                                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">{{ $pick->category }}</span>
                                            </div>
                                            <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-white truncate mt-0.5">{{ $pick->name }}</p>
                                        </div>
                                        <div class="text-right flex-shrink-0">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold {{ $pick->stock <= 0 ? 'bg-rose-500/15 text-rose-600' : ($pick->stock <= $pick->min_stock_alert ? 'bg-amber-500/15 text-amber-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300') }}">
                                                Stok: {{ $pick->stock }} {{ $pick->unit }}
                                            </span>
                                            <span class="block text-[10px] text-emerald-600 font-bold mt-0.5">
                                                {{ $alreadyInBatch ? '✓ Sudah di Daftar' : '+ Klik Tambah' }}
                                            </span>
                                        </div>
                                    </button>
                                @empty
                                    <div class="p-3.5 text-center text-xs text-slate-400">
                                        Tidak ditemukan kitab dengan kata kunci tersebut.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Daftar Baris Kitab yang Akan Dicatat Masuk (Multi-Row Batch) --}}
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                                📋 Daftar Kitab Masuk ({{ $batchRestockTotalTitles }} Judul Kitab)
                            </span>
                            @if($batchRestockTotalTitles > 1)
                                <button type="button" wire:click="$set('restockBatchItems', [])"
                                    class="text-xs text-rose-500 hover:underline font-bold cursor-pointer">
                                    Kosongkan Daftar
                                </button>
                            @endif
                        </div>

                        @forelse($restockBatchItems as $prodId => $row)
                            <div wire:key="restock-row-{{ $prodId }}"
                                class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 space-y-3 md:space-y-0 md:grid md:grid-cols-12 md:gap-3 md:items-center">
                                {{-- Info Kitab + Tombol Hapus Mobile (4 Kolom di Desktop) --}}
                                <div class="md:col-span-4 flex items-start justify-between gap-2 min-w-0">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 font-mono text-[10px] font-bold">{{ $row['sku'] }}</span>
                                            <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">{{ $row['category'] }}</span>
                                        </div>
                                        <p class="font-extrabold text-slate-800 dark:text-white text-xs sm:text-sm truncate mt-0.5" title="{{ $row['name'] }}">
                                            {{ $row['name'] }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            Stok Rak: <strong>{{ $row['stock_before'] }}</strong> &rarr;
                                            <strong class="text-emerald-600 dark:text-emerald-400">{{ (int) $row['stock_before'] + max(0, (int) ($row['qty'] ?? 0)) }} {{ $row['unit'] }}</strong>
                                        </p>
                                    </div>
                                    <button type="button" wire:click="removeRestockBatchItem('{{ $prodId }}')"
                                        class="md:hidden p-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 hover:text-white text-rose-500 transition-all cursor-pointer flex-shrink-0"
                                        title="Hapus dari daftar">
                                        ✕
                                    </button>
                                </div>

                                {{-- Baris Input Mobile Grid 3 Kolom / Desktop 8 Kolom --}}
                                <div class="grid grid-cols-3 md:contents gap-2">
                                    {{-- Input Jumlah Masuk (2 Kolom Desktop) --}}
                                    <div class="md:col-span-2">
                                        <label class="block text-[10px] font-bold text-emerald-700 dark:text-emerald-400 mb-1 truncate">
                                            Jml ({{ $row['unit'] }}) *
                                        </label>
                                        <input type="number" min="1"
                                            wire:model.live.debounce.250ms="restockBatchItems.{{ $prodId }}.qty"
                                            class="w-full px-2.5 sm:px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border-2 border-emerald-500 text-xs sm:text-sm font-black text-center">
                                    </div>

                                    {{-- Input Total Biaya Cetak Kitab Ini (3 Kolom Desktop) --}}
                                    <div class="md:col-span-3">
                                        <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 mb-1 truncate">
                                            Total Biaya (Rp)
                                        </label>
                                        <input type="number" min="0"
                                            wire:model.live.debounce.250ms="restockBatchItems.{{ $prodId }}.total_cost"
                                            {{ $restockCostMode === 'unit' ? 'readonly' : '' }}
                                            class="w-full px-2.5 sm:px-3 py-2 rounded-xl border text-xs sm:text-sm font-extrabold {{ $restockCostMode === 'total' ? 'bg-white dark:bg-slate-900 border-emerald-500 text-slate-900 dark:text-white' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-500' }}">
                                    </div>

                                    {{-- Input Biaya per Eks + Tombol Hapus Baris Desktop (3 Kolom Desktop) --}}
                                    <div class="md:col-span-3 flex items-end gap-2">
                                        <div class="flex-1 min-w-0">
                                            <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 mb-1 truncate">
                                                Biaya / {{ $row['unit'] }}
                                            </label>
                                            <input type="number" min="0"
                                                wire:model.live.debounce.250ms="restockBatchItems.{{ $prodId }}.unit_cost"
                                                {{ $restockCostMode === 'total' ? 'readonly' : '' }}
                                                class="w-full px-2.5 sm:px-3 py-2 rounded-xl border text-xs sm:text-sm font-bold {{ $restockCostMode === 'unit' ? 'bg-white dark:bg-slate-900 border-emerald-500 text-slate-900 dark:text-white' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-500' }}">
                                        </div>
                                        <button type="button" wire:click="removeRestockBatchItem('{{ $prodId }}')"
                                            class="hidden md:inline-flex p-2 rounded-xl bg-rose-500/10 hover:bg-rose-500 hover:text-white text-rose-500 transition-all cursor-pointer mb-0.5"
                                            title="Hapus dari daftar">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 rounded-2xl border-2 border-dashed border-slate-200 dark:border-slate-700 text-center text-xs text-slate-500">
                                Belum ada kitab di daftar cetak. Gunakan kotak pencarian di atas atau klik <strong>"⚡ + Muat Semua Kitab Habis/Menipis"</strong>.
                            </div>
                        @endforelse
                    </div>

                    {{-- Ringkasan Total Batch & Catatan --}}
                    <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs space-y-0.5">
                            <span class="text-slate-500 dark:text-slate-400 block">Ringkasan Batch Cetak / Masuk:</span>
                            <strong class="text-slate-800 dark:text-white text-sm">
                                {{ $batchRestockTotalTitles }} Judul Kitab • Total +{{ number_format($batchRestockTotalEks) }} Eks
                            </strong>
                        </div>
                        <div class="sm:text-right">
                            <span class="text-[11px] text-slate-500 block">Grand Total Biaya Cetak / Kulakan:</span>
                            <span class="text-lg font-black text-emerald-700 dark:text-emerald-300">
                                Rp {{ number_format($batchRestockGrandCost, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan Percetakan / Keterangan Batch (Opsional)</label>
                        <input type="text" wire:model="restockNotes" placeholder="Misal: Cetak Batch Awal Semester di Percetakan Al-Fath..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                    </div>

                    <div class="space-y-2 pt-1">
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="restockUpdateProductCost" class="w-4 h-4 rounded text-emerald-600">
                            <span>Perbarui juga Harga Modal Standar kitab di katalog sesuai biaya cetak per eks terbaru</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="restockAutoReadyOrders" class="w-4 h-4 rounded text-emerald-600">
                            <span>Otomatis ubah status pesanan Pre-Order yang menunggu kitab ini menjadi "Siap Diambil" jika jumlahnya mencukupi</span>
                        </label>
                    </div>
                </div>

                <div class="px-5 sm:px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex flex-col-reverse sm:flex-row justify-end gap-2">
                    <button type="button" wire:click="$set('showRestockModal', false)"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="saveRestock"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-extrabold shadow-md shadow-emerald-600/20 cursor-pointer">
                        ✅ Simpan {{ $batchRestockTotalTitles }} Kitab Masuk &amp; Biaya Cetak
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL TAHAP 2B: LEMBAR KERJA STOK OPNAME & RETUR MASSAL           --}}
    {{-- ================================================================= --}}
    @if($showAdjustmentModal)
        @php
            $batchAdjustCount = count($adjustBatchItems);
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-2.5 sm:p-4 bg-slate-950/75 backdrop-blur-xs overflow-y-auto">
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 max-w-4xl w-full overflow-hidden shadow-2xl my-4">
                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white">
                            🔧 Lembar Kerja Stok Opname &amp; Retur Kitab Rusak (Multi-Kitab)
                        </h3>
                        <p class="text-[11px] sm:text-xs text-slate-500">
                            Pilih banyak kitab sekaligus (via pencarian atau per Fan Ilmu) untuk mencatat retur rusak atau hitung fisik rak.
                        </p>
                    </div>
                    <button type="button" wire:click="$set('showAdjustmentModal', false)" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl cursor-pointer">✕</button>
                </div>

                <div class="p-4 sm:p-6 space-y-4 max-h-[78vh] overflow-y-auto">
                    {{-- Mode Switcher: Retur Rusak vs Hitung Fisik (Opname) --}}
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100 dark:bg-slate-800">
                        <button type="button" wire:click="$set('adjustType', 'adjustment_damage')"
                            class="py-2.5 px-3 rounded-lg text-xs sm:text-sm font-extrabold transition-all cursor-pointer {{ $adjustType === 'adjustment_damage' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300' }}">
                            🔧 Kitab Rusak / Retur Cetak
                        </button>
                        <button type="button" wire:click="$set('adjustType', 'adjustment_opname')"
                            class="py-2.5 px-3 rounded-lg text-xs sm:text-sm font-extrabold transition-all cursor-pointer {{ $adjustType === 'adjustment_opname' ? 'bg-amber-500 text-slate-950 shadow-xs' : 'text-slate-600 dark:text-slate-300' }}">
                            📋 Lembar Kerja Stok Opname Rak
                        </button>
                    </div>

                    {{-- Kotak Pencarian Kitab (Select2 Style) + Tombol Muat Per Fan Ilmu --}}
                    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 space-y-3">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
                            {{-- Searchable Kitab Picker (7 Kolom) --}}
                            <div class="lg:col-span-7" x-data="{ adjOpen: false }" @click.outside="adjOpen = false">
                                <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200 mb-1">
                                    🔍 Cari &amp; Tambah Kitab Satu per Satu (Ketik Nama / SKU)
                                </label>
                                <div class="relative">
                                    <input type="text"
                                        wire:model.live.debounce.200ms="adjustPickerSearch"
                                        @focus="adjOpen = true"
                                        @input="adjOpen = true"
                                        placeholder="Ketik nama kitab atau kode SKU lalu klik untuk menambah ke lembar kerja..."
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs sm:text-sm outline-none focus:ring-2 focus:ring-emerald-500">

                                    <div x-show="adjOpen" x-cloak
                                        class="absolute z-40 mt-1 w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                        @forelse($adjustPickerResults as $pick)
                                            @php
                                                $inAdjust = isset($adjustBatchItems[$pick->id]);
                                            @endphp
                                            <button type="button"
                                                wire:click="addProductToAdjustBatch('{{ $pick->id }}')"
                                                @click="adjOpen = false"
                                                class="w-full px-4 py-2.5 text-left hover:bg-emerald-50 dark:hover:bg-emerald-950/40 flex items-center justify-between gap-2 cursor-pointer {{ $inAdjust ? 'opacity-50' : '' }}">
                                                <div class="min-w-0">
                                                    <span class="font-mono text-[10px] font-bold text-slate-500">[{{ $pick->sku }}]</span>
                                                    <span class="text-xs font-bold text-slate-800 dark:text-white ml-1">{{ $pick->name }}</span>
                                                </div>
                                                <span class="text-[11px] font-bold text-emerald-600 flex-shrink-0">
                                                    Stok: {{ $pick->stock }} {{ $pick->unit }} {{ $inAdjust ? '(✓)' : '(+)' }}
                                                </span>
                                            </button>
                                        @empty
                                            <div class="p-3 text-center text-xs text-slate-400">Kitab tidak ditemukan.</div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            {{-- Muat Massal Berdasarkan Fan Ilmu / Kategori (5 Kolom) --}}
                            <div class="lg:col-span-5 flex items-end gap-2">
                                <div class="flex-1">
                                    <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200 mb-1">
                                        📚 Atau Muat Sekaligus per Fan Ilmu
                                    </label>
                                    <select wire:model="adjustLoadCategory"
                                        class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs sm:text-sm">
                                        <option value="">-- Pilih Fan Ilmu --</option>
                                        <option value="__ALL__">🌟 Semua Kitab Aktif ({{ $activeProductsCount }} Kitab)</option>
                                        @foreach($allCategories as $catOpt)
                                            <option value="{{ $catOpt }}">{{ $catOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" wire:click="loadCategoryToAdjustBatch"
                                    class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold flex-shrink-0 cursor-pointer">
                                    + Muat
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Daftar Lembar Kerja Multi-Kitab --}}
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                                📋 Daftar Lembar Kerja ({{ $batchAdjustCount }} Judul Kitab)
                            </span>
                            @if($batchAdjustCount > 0)
                                <button type="button" wire:click="clearAdjustBatchItems"
                                    class="text-xs text-rose-500 hover:underline font-bold cursor-pointer">
                                    Kosongkan Lembar Kerja
                                </button>
                            @endif
                        </div>

                        <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                            @forelse($adjustBatchItems as $prodId => $row)
                                @php
                                    $stockBefore = (int) $row['stock_before'];
                                    $actualStock = (int) ($row['actual_stock'] ?? $stockBefore);
                                    $opnameDiff = $actualStock - $stockBefore;
                                    $damageQty = max(0, (int) ($row['damage_qty'] ?? 1));
                                @endphp
                                <div wire:key="adj-row-{{ $prodId }}"
                                    class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                                    {{-- Nama Kitab (5 Kolom) --}}
                                    <div class="md:col-span-5 min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 font-mono text-[10px] font-bold">{{ $row['sku'] }}</span>
                                            <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">{{ $row['category'] }}</span>
                                        </div>
                                        <p class="font-bold text-slate-800 dark:text-white text-xs sm:text-sm truncate mt-0.5">{{ $row['name'] }}</p>
                                    </div>

                                    {{-- Stok Sistem Saat Ini (2 Kolom) --}}
                                    <div class="md:col-span-2 text-xs">
                                        <span class="text-[10px] text-slate-400 block">Stok Sistem</span>
                                        <strong class="text-slate-700 dark:text-slate-200">{{ $stockBefore }} {{ $row['unit'] }}</strong>
                                    </div>

                                    {{-- Kolom Input Sesuai Mode (3 Kolom) --}}
                                    @if($adjustType === 'adjustment_damage')
                                        <div class="md:col-span-3">
                                            <label class="block text-[10px] font-bold text-rose-600 dark:text-rose-400 mb-0.5">
                                                Jml Rusak / Retur ({{ $row['unit'] }})
                                            </label>
                                            <input type="number" min="1" max="{{ max(1, $stockBefore) }}"
                                                wire:model.live="adjustBatchItems.{{ $prodId }}.damage_qty"
                                                class="w-full px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-rose-400 text-sm font-black text-center">
                                        </div>
                                        <div class="md:col-span-2 flex items-center justify-between md:justify-end gap-2">
                                            <span class="text-xs font-extrabold text-rose-600">
                                                Sisa: {{ max(0, $stockBefore - $damageQty) }}
                                            </span>
                                            <button type="button" wire:click="removeAdjustBatchItem('{{ $prodId }}')"
                                                class="p-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 hover:text-white text-rose-500 text-xs cursor-pointer">
                                                ✕
                                            </button>
                                        </div>
                                    @else
                                        <div class="md:col-span-3">
                                            <label class="block text-[10px] font-bold text-amber-700 dark:text-amber-400 mb-0.5">
                                                Stok Fisik Nyata di Rak
                                            </label>
                                            <input type="number" min="0"
                                                wire:model.live="adjustBatchItems.{{ $prodId }}.actual_stock"
                                                class="w-full px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-amber-400 text-sm font-black text-center">
                                        </div>
                                        <div class="md:col-span-2 flex items-center justify-between md:justify-end gap-2">
                                            @if($opnameDiff === 0)
                                                <span class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-slate-500 text-[10px] font-bold">
                                                    Cocok (0)
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded text-xs font-black {{ $opnameDiff > 0 ? 'bg-emerald-500/15 text-emerald-600' : 'bg-rose-500/15 text-rose-600' }}">
                                                    {{ $opnameDiff > 0 ? '+' : '' }}{{ $opnameDiff }} {{ $row['unit'] }}
                                                </span>
                                            @endif
                                            <button type="button" wire:click="removeAdjustBatchItem('{{ $prodId }}')"
                                                class="p-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 hover:text-white text-rose-500 text-xs cursor-pointer">
                                                ✕
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="p-6 rounded-2xl border-2 border-dashed border-slate-200 dark:border-slate-700 text-center text-xs text-slate-500">
                                    Belum ada kitab di lembar kerja. Cari kitab di atas atau pilih Fan Ilmu lalu klik <strong>"+ Muat"</strong>.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Tanggal & Alasan Koreksi Global --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tanggal Koreksi</label>
                            <input type="date" wire:model="adjustDate"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Alasan Koreksi / Catatan Opname *</label>
                            <input type="text" wire:model="adjustNotes"
                                placeholder="{{ $adjustType === 'adjustment_damage' ? 'Misal: Kitab rusak cetak / halaman terbalik ditukar santri' : 'Misal: Stok Opname rutin rak koperasi akhir bulan' }}"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                            @error('adjustNotes') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="px-5 sm:px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex flex-col-reverse sm:flex-row justify-end gap-2">
                    <button type="button" wire:click="$set('showAdjustmentModal', false)"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="saveAdjustment"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-extrabold cursor-pointer">
                        💾 Simpan Lembar Kerja ({{ $batchAdjustCount }} Kitab)
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL KONFIRMASI HAPUS KITAB & HAPUS KATEGORI                     --}}
    {{-- ================================================================= --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-rose-500/15 text-rose-500 flex items-center justify-center text-xl font-bold">🗑️</div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800 dark:text-white">Hapus Kitab dari Katalog?</h3>
                        <p class="text-xs text-slate-500">Tindakan ini akan mengarsipkan kitab dari daftar aktif.</p>
                    </div>
                </div>
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    Apakah Anda yakin ingin menghapus kitab <strong class="text-slate-900 dark:text-white">"{{ $deletingProductName }}"</strong>?
                </p>
                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showDeleteModal', false)"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteProduct"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold cursor-pointer">
                        Ya, Hapus Kitab
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($showDeleteCategoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-rose-500/15 text-rose-500 flex items-center justify-center text-xl font-bold">🏷️</div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800 dark:text-white">Hapus Kategori Fan Ilmu?</h3>
                        <p class="text-xs text-slate-500">Hanya kategori yang tidak memiliki kitab aktif yang dapat dihapus.</p>
                    </div>
                </div>
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    Apakah Anda yakin ingin menghapus kategori <strong class="text-slate-900 dark:text-white">"{{ $deletingCategoryName }}"</strong>?
                </p>
                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showDeleteCategoryModal', false)"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteCategory"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold cursor-pointer">
                        Ya, Hapus Kategori
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- KONTEN TAB TAHAP 4A: KASIR POS & ANTREAN PESANAN MASUK            --}}
    {{-- ================================================================= --}}
    @if($activeTab === 'pos_orders' && $canViewOrders)
        <div class="space-y-4 sm:space-y-5">
            {{-- 4 Kartu Ringkasan Kasir & Pesanan Masuk --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <button type="button"
                    wire:click="switchPosSubTab('orders_list'); $set('orderStatusFilter', 'active_queue'); $set('orderPaymentFilter', 'all')"
                    class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border {{ $posSubTab === 'orders_list' && $orderStatusFilter === 'active_queue' ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200/80 dark:border-slate-800' }} shadow-xs hover:border-emerald-400 transition-all cursor-pointer">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Antrean Pesanan Aktif</span>
                        <span class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-sm sm:text-base font-bold flex-shrink-0">📦</span>
                    </div>
                    <div class="mt-2 sm:mt-3 flex items-baseline gap-1.5">
                        <span class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white">{{ number_format($activeOrdersQueueCount) }}</span>
                        <span class="text-[11px] sm:text-xs font-semibold text-slate-500">Pesanan</span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 mt-1 truncate">Menunggu konfirmasi / cetak / ambil</p>
                </button>

                <button type="button"
                    wire:click="switchPosSubTab('orders_list'); $set('orderStatusFilter', 'all'); $set('orderPaymentFilter', 'needs_verification')"
                    class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border {{ $posSubTab === 'orders_list' && $orderPaymentFilter === 'needs_verification' ? 'border-amber-500 ring-2 ring-amber-500/20' : ($pendingPaymentVerifyCount > 0 ? 'border-amber-400/70 dark:border-amber-500/40' : 'border-slate-200/80 dark:border-slate-800') }} shadow-xs hover:border-amber-400 transition-all cursor-pointer">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Verifikasi Bukti Bayar</span>
                        <span class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-sm sm:text-base font-bold flex-shrink-0">🧾</span>
                    </div>
                    <div class="mt-2 sm:mt-3 flex items-baseline gap-1.5">
                        <span class="text-xl sm:text-2xl font-black {{ $pendingPaymentVerifyCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-white' }}">
                            {{ number_format($pendingPaymentVerifyCount) }}
                        </span>
                        <span class="text-[11px] sm:text-xs font-semibold text-slate-500">Bukti Transfer</span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 mt-1 truncate">Klik untuk cek bukti transfer masuk</p>
                </button>

                <button type="button"
                    wire:click="switchPosSubTab('orders_list'); $set('orderStatusFilter', 'all'); $set('orderPaymentFilter', 'all')"
                    class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs hover:border-blue-400 transition-all cursor-pointer">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Transaksi Hari Ini</span>
                        <span class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-sm sm:text-base font-bold flex-shrink-0">🛒</span>
                    </div>
                    <div class="mt-2 sm:mt-3 flex items-baseline gap-1.5">
                        <span class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white">{{ number_format($todayOrdersCount) }}</span>
                        <span class="text-[11px] sm:text-xs font-semibold text-slate-500">Nota</span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-emerald-600 dark:text-emerald-400 font-bold mt-1 truncate">
                        Rp {{ number_format($todaySalesRevenue, 0, ',', '.') }}
                    </p>
                </button>

                @if($canManageOrders)
                    <button type="button"
                        wire:click="switchPosSubTab('{{ $posSubTab === 'pos_cashier' ? 'orders_list' : 'pos_cashier' }}')"
                        class="text-left p-3.5 sm:p-5 rounded-2xl border transition-all cursor-pointer {{ $posSubTab === 'pos_cashier' ? 'bg-emerald-600 text-white border-emerald-500 shadow-lg shadow-emerald-600/20' : 'bg-gradient-to-br from-slate-900 to-emerald-950 text-white border-emerald-500/30 hover:border-emerald-400' }}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-emerald-300">Mode Loket Koperasi</span>
                            <span class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/15 text-white flex items-center justify-center text-sm sm:text-base font-bold flex-shrink-0">⚡</span>
                        </div>
                        <div class="mt-2 sm:mt-3">
                            <span class="text-sm sm:text-lg font-extrabold block leading-snug">
                                {{ $posSubTab === 'pos_cashier' ? '← Kembali ke Daftar Pesanan' : 'Buka Kasir Langsung (POS)' }}
                            </span>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-emerald-200/80 mt-1 truncate">
                            Layani santri putra / pembeli di tempat
                        </p>
                    </button>
                @endif
            </div>

            {{-- Sub-Tab Switcher: Antrean & Riwayat Pesanan vs Kasir Langsung (POS) --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-2 border border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="{{ $canManageOrders ? 'grid grid-cols-2' : 'flex' }} sm:inline-flex gap-1.5">
                    <button type="button" wire:click="switchPosSubTab('orders_list')"
                        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition-all cursor-pointer flex items-center justify-center gap-2 {{ $posSubTab === 'orders_list' ? 'bg-slate-900 text-white dark:bg-emerald-600' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <span>📋 Antrean &amp; Riwayat Pesanan</span>
                        @if($activeOrdersQueueCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-emerald-500 text-slate-950 text-[10px] font-black">{{ $activeOrdersQueueCount }}</span>
                        @endif
                    </button>
                    @if($canManageOrders)
                        <button type="button" wire:click="switchPosSubTab('pos_cashier')"
                            class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition-all cursor-pointer flex items-center justify-center gap-2 {{ $posSubTab === 'pos_cashier' ? 'bg-slate-900 text-white dark:bg-emerald-600' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            <span>⚡ Kasir Langsung (POS)</span>
                            @if(count($posCartDetailed) > 0)
                                <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black">{{ count($posCartDetailed) }}</span>
                            @endif
                        </button>
                    @endif
                </div>

                @if($lastPosOrderNo)
                    <div class="flex items-center justify-between sm:justify-end gap-2 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-700 text-xs">
                        <span class="font-bold text-emerald-800 dark:text-emerald-200">Nota Terakhir: #{{ $lastPosOrderNo }}</span>
                        <a href="{{ route('koperasi.nota', $lastPosOrderNo) }}" target="_blank"
                            class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold transition-colors">
                            🖨️ Cetak Nota
                        </a>
                    </div>
                @endif
            </div>

            @if($posSubTab === 'pos_cashier' && $canManageOrders)
                {{-- ========================================================= --}}
                {{-- SUB-MODE 1: KASIR LANGSUNG (POS WALK-IN SANTRI / UMUM)    --}}
                {{-- ========================================================= --}}
                <div x-data="{ mobilePosPane: 'catalog', cashReceived: '' }" class="space-y-3 lg:space-y-0">
                    {{-- Bar Navigasi Cepat Khusus Layar HP / Tablet Kecil (< 1024px) --}}
                    <div class="lg:hidden sticky top-2 z-30 bg-slate-900/95 backdrop-blur-md p-1.5 rounded-2xl border border-slate-700 shadow-lg grid grid-cols-2 gap-1.5">
                        <button type="button" @click="mobilePosPane = 'catalog'"
                            :class="mobilePosPane === 'catalog' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white'"
                            class="py-2.5 px-3 rounded-xl text-xs font-extrabold transition-all cursor-pointer flex items-center justify-center gap-1.5">
                            <span>📖 Pilih Kitab</span>
                            <span class="px-1.5 py-0.5 rounded-full bg-black/25 text-[10px]">{{ count($posProducts) }}</span>
                        </button>
                        <button type="button" @click="mobilePosPane = 'cart'"
                            :class="mobilePosPane === 'cart' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white'"
                            class="py-2.5 px-3 rounded-xl text-xs font-extrabold transition-all cursor-pointer flex items-center justify-center gap-1.5">
                            <span>🛒 Keranjang &amp; Bayar</span>
                            @if(count($posCartDetailed) > 0)
                                <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black">
                                    {{ count($posCartDetailed) }} ({{ $posTotalEks }})
                                </span>
                            @endif
                        </button>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
                        {{-- ================================================= --}}
                        {{-- KOLOM KIRI (7 KOLOM DI LAPTOP): KATALOG KASIR POS --}}
                        {{-- ================================================= --}}
                        <div x-show="mobilePosPane === 'catalog' || window.innerWidth >= 1024"
                            class="lg:col-span-7! lg:block! bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-3.5 sm:p-5 space-y-3.5 shadow-xs">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white">
                                        📖 Katalog Cepat Kasir POS
                                    </h3>
                                    <p class="text-[11px] text-slate-500">
                                        Sentuh kartu kitab untuk memilih, lalu atur jumlah eksemplar langsung pada kartu atau di keranjang.
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 self-start sm:self-auto">
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-extrabold">
                                        {{ count($posProducts) }} Kitab Ditampilkan
                                    </span>
                                </div>
                            </div>

                            {{-- Kotak Pencarian & Dropdown Fan Ilmu --}}
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                                <div class="sm:col-span-8 relative">
                                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <input type="text" wire:model.live.debounce.200ms="posSearch"
                                        placeholder="Ketik nama kitab, kode SKU (KTB-...), atau muallif..."
                                        class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm outline-none focus:ring-2 focus:ring-emerald-500">
                                    @if($posSearch !== '')
                                        <button type="button" wire:click="$set('posSearch', '')"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer">
                                            ✕
                                        </button>
                                    @endif
                                </div>
                                <div class="sm:col-span-4">
                                    <select wire:model.live="posCategoryFilter"
                                        class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold">
                                        <option value="">Semua Fan Ilmu</option>
                                        @foreach($allCategories as $cat)
                                            <option value="{{ $cat }}">{{ $cat }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Pil Filter Cepat Fan Ilmu (Memudahkan Kasir di HP & Laptop) --}}
                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar">
                                <button type="button" wire:click="$set('posCategoryFilter', '')"
                                    class="px-3 py-1.5 rounded-xl text-[11px] font-bold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 {{ $posCategoryFilter === '' ? 'bg-slate-900 text-white dark:bg-emerald-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                    Semua ({{ $activeProductsCount }})
                                </button>
                                @foreach($allCategories as $quickCat)
                                    <button type="button" wire:click="$set('posCategoryFilter', '{{ $quickCat }}')"
                                        class="px-3 py-1.5 rounded-xl text-[11px] font-bold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 {{ $posCategoryFilter === $quickCat ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200' }}">
                                        {{ $quickCat }}
                                    </button>
                                @endforeach
                            </div>

                            {{-- Grid Kartu Kitab Kasir (Dengan Stepper Qty Langsung di Kartu!) --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-[68vh] overflow-y-auto pr-0.5">
                                @forelse($posProducts as $pKitab)
                                    @php
                                        $inPosQty = (int) ($posCart[$pKitab->id] ?? 0);
                                        $pPhotos = $pKitab->all_photos;
                                        $pAvailStock = max(0, (int) $pKitab->stock);
                                        $pDeficit = max(0, $inPosQty - $pAvailStock);
                                    @endphp
                                    <div wire:key="pos-prod-{{ $pKitab->id }}"
                                        class="p-3 rounded-2xl border transition-all flex flex-col justify-between gap-2.5 {{ $inPosQty > 0 ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30 ring-1 ring-emerald-500/30 shadow-xs' : 'border-slate-200 dark:border-slate-800 hover:border-emerald-400 bg-slate-50/40 dark:bg-slate-800/40' }}">
                                        {{-- Bagian Atas Kartu: Foto, SKU, Nama & Harga (Klik untuk Tambah) --}}
                                        <div wire:click="addToPosCart('{{ $pKitab->id }}', 1)"
                                            class="flex items-start gap-3 min-w-0 cursor-pointer">
                                            <div class="w-12 h-16 rounded-xl bg-slate-200 dark:bg-slate-800 border border-slate-300/60 dark:border-slate-700 overflow-hidden flex-shrink-0 flex items-center justify-center relative">
                                                @if(!empty($pPhotos))
                                                    <img src="{{ route('koperasi.product-photo', ['path' => $pPhotos[0]]) }}" alt="{{ $pKitab->name }}" class="w-full h-full object-cover">
                                                @else
                                                    <span class="text-base">📗</span>
                                                @endif
                                                @if($inPosQty > 0)
                                                    <span class="absolute top-0.5 right-0.5 px-1.5 py-0.2 rounded-md bg-emerald-600 text-white text-[10px] font-black shadow">
                                                        {{ $inPosQty }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center justify-between gap-1">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 font-mono text-[10px] font-bold text-slate-600 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700">{{ $pKitab->sku }}</span>
                                                        <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 truncate">{{ $pKitab->category }}</span>
                                                    </div>
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold {{ $pAvailStock <= 0 ? 'bg-rose-500/15 text-rose-600 dark:text-rose-400' : ($pKitab->isLowStock() ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-slate-200/70 dark:bg-slate-700 text-slate-700 dark:text-slate-300') }}">
                                                        Stok: {{ $pAvailStock }}
                                                    </span>
                                                </div>

                                                <h4 class="text-xs sm:text-sm font-extrabold text-slate-800 dark:text-white line-clamp-2 leading-snug mt-1" title="{{ $pKitab->name }}">
                                                    {{ $pKitab->name }}
                                                </h4>

                                                <div class="flex items-baseline justify-between mt-1">
                                                    <span class="text-xs sm:text-sm font-black text-emerald-600 dark:text-emerald-400">
                                                        Rp {{ number_format((float) $pKitab->selling_price, 0, ',', '.') }}
                                                        <span class="text-[10px] font-normal text-slate-400">/ {{ $pKitab->unit }}</span>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Bagian Bawah Kartu: Tombol Pilih atau Stepper Qty Langsung --}}
                                        <div class="pt-2 border-t border-slate-200/60 dark:border-slate-700/60 flex items-center justify-between gap-2">
                                            @if($inPosQty > 0)
                                                <div class="inline-flex items-center rounded-xl border border-emerald-500 bg-white dark:bg-slate-900 p-0.5">
                                                    <button type="button" wire:click="decrementPosCart('{{ $pKitab->id }}')"
                                                        class="w-7 h-7 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center font-black text-xs cursor-pointer">
                                                        -
                                                    </button>
                                                    <input type="number" min="1" max="5000"
                                                        value="{{ $inPosQty }}"
                                                        wire:change="updatePosCartQty('{{ $pKitab->id }}', $event.target.value)"
                                                        class="no-spinners w-12 h-7 text-center bg-transparent text-xs font-black text-emerald-700 dark:text-emerald-300 outline-none">
                                                    <button type="button" wire:click="incrementPosCart('{{ $pKitab->id }}')"
                                                        class="w-7 h-7 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white flex items-center justify-center font-black text-xs cursor-pointer">
                                                        +
                                                    </button>
                                                </div>

                                                <div class="text-right min-w-0">
                                                    <span class="text-xs font-extrabold text-slate-900 dark:text-white block">
                                                        Rp {{ number_format($inPosQty * (float) $pKitab->selling_price, 0, ',', '.') }}
                                                    </span>
                                                    @if($pDeficit > 0)
                                                        <span class="text-[10px] font-extrabold text-amber-600 dark:text-amber-400 block">
                                                            ⚠️ {{ $pDeficit }} Eks Pre-Order
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <button type="button" wire:click="addToPosCart('{{ $pKitab->id }}', 1)"
                                                    class="w-full py-1.5 px-3 rounded-xl bg-white hover:bg-emerald-600 dark:bg-slate-900 dark:hover:bg-emerald-600 text-slate-700 hover:text-white dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-extrabold transition-colors cursor-pointer flex items-center justify-center gap-1">
                                                    <span>+ Masukkan Keranjang Kasir</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-full p-10 text-center text-xs text-slate-400">
                                        Tidak ada kitab yang cocok dengan kata kunci pencarian.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- ================================================= --}}
                        {{-- KOLOM KANAN (5 KOLOM DI LAPTOP): KERANJANG & BAYAR--}}
                        {{-- ================================================= --}}
                        <div x-show="mobilePosPane === 'cart' || window.innerWidth >= 1024"
                            class="lg:col-span-5! lg:block! lg:sticky lg:top-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden shadow-sm">
                            {{-- Header Keranjang POS --}}
                            <div class="px-4 sm:px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="mobilePosPane = 'catalog'"
                                        class="lg:hidden px-2.5 py-1 rounded-lg bg-slate-800 text-slate-200 text-xs font-bold cursor-pointer">
                                        &larr; Kitab
                                    </button>
                                    <div>
                                        <h3 class="text-sm font-extrabold">🛒 Keranjang &amp; Pembayaran POS</h3>
                                        <p class="text-[11px] text-slate-400">{{ count($posCartDetailed) }} Judul • Total {{ number_format($posTotalEks) }} Eksemplar</p>
                                    </div>
                                </div>
                                @if(count($posCartDetailed) > 0)
                                    <button type="button" wire:click="clearPosCart" @click="cashReceived = ''"
                                        class="px-2.5 py-1 rounded-lg bg-rose-500/15 text-xs font-bold text-rose-400 hover:bg-rose-500 hover:text-white transition-colors cursor-pointer">
                                        Kosongkan
                                    </button>
                                @endif
                            </div>

                            <div class="p-4 sm:p-5 space-y-4">
                                {{-- Daftar Item di Keranjang POS --}}
                                <div class="space-y-2 max-h-64 overflow-y-auto pr-0.5">
                                    @forelse($posCartDetailed as $cRow)
                                        @php
                                            /** @var \App\Modules\Koperasi\Models\KoperasiProduct $cProd */
                                            $cProd = $cRow['product'];
                                        @endphp
                                        <div wire:key="pos-cart-item-{{ $cProd->id }}"
                                            class="p-3 rounded-xl border space-y-2 {{ $cRow['deficit_qty'] > 0 ? 'bg-amber-50/50 dark:bg-amber-950/20 border-amber-400 dark:border-amber-600' : 'bg-slate-50 dark:bg-slate-800/60 border-slate-200/70 dark:border-slate-700' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 font-mono text-[10px] font-bold text-slate-500">{{ $cProd->sku }}</span>
                                                        <span class="text-xs font-extrabold text-slate-800 dark:text-white truncate">{{ $cProd->name }}</span>
                                                    </div>
                                                    <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                                                        <span>Rp {{ number_format((float) $cProd->selling_price, 0, ',', '.') }} / {{ $cProd->unit }}</span>
                                                        <span>•</span>
                                                        <span>Stok Rak: <strong>{{ $cProd->stock }}</strong></span>
                                                    </div>
                                                </div>
                                                <button type="button" wire:click="removePosCartItem('{{ $cProd->id }}')"
                                                    class="p-1 rounded-lg text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-bold cursor-pointer">
                                                    ✕
                                                </button>
                                            </div>

                                            <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-200/60 dark:border-slate-700/60">
                                                <div class="inline-flex items-center rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-0.5">
                                                    <button type="button" wire:click="decrementPosCart('{{ $cProd->id }}')"
                                                        class="w-7 h-7 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center font-bold text-xs cursor-pointer">
                                                        -
                                                    </button>
                                                    <input type="number" min="1" max="5000"
                                                        value="{{ $cRow['qty'] }}"
                                                        wire:change="updatePosCartQty('{{ $cProd->id }}', $event.target.value)"
                                                        class="no-spinners w-12 h-7 text-center bg-transparent text-xs font-black text-slate-900 dark:text-white outline-none">
                                                    <button type="button" wire:click="incrementPosCart('{{ $cProd->id }}')"
                                                        class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-xs cursor-pointer">
                                                        +
                                                    </button>
                                                </div>

                                                <div class="text-right">
                                                    <span class="text-xs font-extrabold text-slate-900 dark:text-white">
                                                        Rp {{ number_format((float) $cRow['line_subtotal'], 0, ',', '.') }}
                                                    </span>
                                                    @if($cRow['deficit_qty'] > 0)
                                                        <span class="block text-[10px] font-extrabold text-amber-600 dark:text-amber-400">
                                                            ⚠️ Kurang {{ $cRow['deficit_qty'] }} Eks (Pre-Order)
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="p-6 rounded-xl border-2 border-dashed border-slate-200 dark:border-slate-800 text-center space-y-2">
                                            <div class="text-xs text-slate-400">Keranjang kasir masih kosong.</div>
                                            <button type="button" @click="mobilePosPane = 'catalog'"
                                                class="lg:hidden inline-flex items-center gap-1 px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-extrabold cursor-pointer">
                                                <span>📖 Pilih Kitab Sekarang</span>
                                            </button>
                                        </div>
                                    @endforelse
                                </div>

                                {{-- Peringatan Otomatis jika Ada Item di Keranjang POS yang Melebihi Stok Rak --}}
                                @if($posTotalDeficit > 0)
                                    <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-400 text-[11px] text-amber-900 dark:text-amber-200 leading-relaxed">
                                        <strong>⚠️ Pemberitahuan Stok:</strong> Terdapat <strong>{{ number_format($posTotalDeficit) }} Eks</strong> yang melebihi stok fisik rak saat ini. Status transaksi akan otomatis dicatat sebagai <strong>🖨️ Pre-Order / Menunggu Cetak</strong> untuk kekurangan tersebut.
                                    </div>
                                @endif

                                {{-- Form Data Pembeli & Status Penyerahan --}}
                                <div class="space-y-2.5 pt-3 border-t border-slate-100 dark:border-slate-800">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Kategori Pembeli</label>
                                            <select wire:model="posBuyerType"
                                                class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                                <option value="santri_putra">Santri Putra</option>
                                                <option value="santri_putri">Santri Putri</option>
                                                <option value="pengurus">Pengurus / Asatidz</option>
                                                <option value="umum">Pembeli Umum</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Pembeli *</label>
                                            <input type="text" wire:model="posBuyerName" placeholder="Nama santri / pembeli..."
                                                class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Asrama / Kelas / Unit</label>
                                            <input type="text" wire:model="posBuyerUnit" placeholder="Misal: Komplek A / Kelas 2..."
                                                class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">No. WhatsApp (Opsional)</label>
                                            <input type="text" wire:model="posBuyerPhone" placeholder="0812xxxx..."
                                                class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Status Penyerahan Kitab</label>
                                        <select wire:model="posOrderStatus"
                                            class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                            <option value="completed">✅ Kitab Langsung Diserahkan / Sudah Diambil</option>
                                            <option value="ready_pickup">📦 Siap Diambil (Disiapkan di Rak Ambil)</option>
                                            <option value="waiting_print">🖨️ Pre-Order / Menunggu Cetak Selesai</option>
                                        </select>
                                    </div>
                                </div>

                                {{-- Input Diskon Manual Admin --}}
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700 space-y-2">
                                    <label class="block text-[11px] font-extrabold text-slate-700 dark:text-slate-200">
                                        🏷️ Potongan Harga / Diskon Manual Admin (Opsional)
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div>
                                            <input type="number" min="0" wire:model.live.debounce.250ms="posDiscountAmount"
                                                placeholder="Nominal Diskon (Rp)"
                                                class="no-spinners w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                        </div>
                                        <div>
                                            <input type="text" wire:model="posDiscountNote"
                                                placeholder="Keterangan (Misal: Diskon Pengurus)"
                                                class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs">
                                        </div>
                                    </div>
                                </div>

                                {{-- Skema Pembayaran: Lunas / Cicil DP / Ambil Dulu Bayar Belakangan --}}
                                <div class="p-3.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-500/30 space-y-3">
                                    <label class="block text-xs font-extrabold text-slate-800 dark:text-white">
                                        💳 Skema Pembayaran Transaksi Ini
                                    </label>
                                    <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] font-bold">
                                        <button type="button" wire:click="$set('posPaymentMode', 'full')"
                                            class="py-2 px-2 rounded-lg cursor-pointer text-center transition-all {{ $posPaymentMode === 'full' ? 'bg-emerald-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                                            Lunas Penuh
                                        </button>
                                        <button type="button" wire:click="$set('posPaymentMode', 'partial')"
                                            class="py-2 px-2 rounded-lg cursor-pointer text-center transition-all {{ $posPaymentMode === 'partial' ? 'bg-amber-500 text-slate-950' : 'text-slate-600 dark:text-slate-300' }}">
                                            Cicil / DP
                                        </button>
                                        <button type="button" wire:click="$set('posPaymentMode', 'unpaid')"
                                            class="py-2 px-2 rounded-lg cursor-pointer text-center transition-all {{ $posPaymentMode === 'unpaid' ? 'bg-rose-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                                            Bayar Nanti
                                        </button>
                                    </div>

                                    @if($posPaymentMode === 'partial')
                                        @php
                                            $parsedPosDp = max(0.0, (float) preg_replace('/[^0-9.]/', '', $posPayAmount ?: '0'));
                                            $posRemainingAfterDp = max(0.0, $posGrandTotal - $parsedPosDp);
                                        @endphp
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-[10px] font-bold text-amber-700 dark:text-amber-300 mb-1">Nominal Dibayar Sekarang (Rp) *</label>
                                                <input type="number" min="0" wire:model.live.debounce.250ms="posPayAmount"
                                                    class="no-spinners w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border-2 border-amber-500 text-xs font-black">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 mb-1">Jatuh Tempo Pelunasan</label>
                                                <input type="date" wire:model="posDueDate"
                                                    class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs">
                                            </div>
                                        </div>
                                        <div class="px-3 py-1.5 rounded-lg bg-amber-500/15 text-[11px] font-bold text-amber-900 dark:text-amber-200 flex justify-between">
                                            <span>Sisa Masuk Buku Piutang:</span>
                                            <strong class="text-rose-600 dark:text-rose-400">Rp {{ number_format($posRemainingAfterDp, 0, ',', '.') }}</strong>
                                        </div>
                                    @elseif($posPaymentMode === 'unpaid')
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-center">
                                            <div class="text-[11px] text-rose-700 dark:text-rose-300 font-semibold">
                                                Kitab dapat diambil sekarang, tagihan <strong>Rp {{ number_format($posGrandTotal, 0, ',', '.') }}</strong> masuk ke <strong>Buku Piutang</strong>.
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 mb-1">Jatuh Tempo Pelunasan</label>
                                                <input type="date" wire:model="posDueDate"
                                                    class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs">
                                            </div>
                                        </div>
                                    @endif

                                    @if($posPaymentMode !== 'unpaid')
                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 mb-1">Metode Pembayaran Diterima</label>
                                            <div class="grid grid-cols-3 gap-1.5 text-xs font-bold">
                                                <button type="button" wire:click="$set('posPaymentMethod', 'cash')"
                                                    class="py-2 rounded-xl border cursor-pointer {{ $posPaymentMethod === 'cash' ? 'border-emerald-600 bg-emerald-600/10 text-emerald-700 dark:text-emerald-300' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600' }}">
                                                    💵 Tunai
                                                </button>
                                                <button type="button" wire:click="$set('posPaymentMethod', 'qris')"
                                                    class="py-2 rounded-xl border cursor-pointer {{ $posPaymentMethod === 'qris' ? 'border-emerald-600 bg-emerald-600/10 text-emerald-700 dark:text-emerald-300' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600' }}">
                                                    📱 QRIS
                                                </button>
                                                <button type="button" wire:click="$set('posPaymentMethod', 'transfer')"
                                                    class="py-2 rounded-xl border cursor-pointer {{ $posPaymentMethod === 'transfer' ? 'border-emerald-600 bg-emerald-600/10 text-emerald-700 dark:text-emerald-300' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600' }}">
                                                    🏦 Transfer
                                                </button>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Kalkulator Cepat Uang Tunai & Kembalian (Hanya Saat Tunai & Lunas) --}}
                                    @if($posPaymentMode === 'full' && $posPaymentMethod === 'cash' && $posGrandTotal > 0)
                                        <div class="pt-2 border-t border-emerald-500/20 space-y-2">
                                            <div class="flex items-center justify-between">
                                                <label class="text-[10px] font-bold text-slate-600 dark:text-slate-300">
                                                    🖩 Hitung Cepat Kembalian Tunai (Opsional)
                                                </label>
                                                <div class="flex items-center gap-1">
                                                    <button type="button" @click="cashReceived = {{ (int) round($posGrandTotal) }}"
                                                        class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] font-bold cursor-pointer">
                                                        Uang Pas
                                                    </button>
                                                    <button type="button" @click="cashReceived = 50000"
                                                        class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] font-bold cursor-pointer">
                                                        50rb
                                                    </button>
                                                    <button type="button" @click="cashReceived = 100000"
                                                        class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] font-bold cursor-pointer">
                                                        100rb
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-2 gap-2 items-center">
                                                <input type="number" min="0" x-model="cashReceived"
                                                    placeholder="Uang diterima (Rp)..."
                                                    class="no-spinners w-full px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                                <div class="text-right text-xs">
                                                    <span class="text-[10px] text-slate-500 block">Kembalian:</span>
                                                    <strong class="font-black text-emerald-700 dark:text-emerald-300"
                                                        x-text="cashReceived && Number(cashReceived) >= {{ (int) round($posGrandTotal) }} ? 'Rp ' + (Number(cashReceived) - {{ (int) round($posGrandTotal) }}).toLocaleString('id-ID') : 'Rp 0'">
                                                    </strong>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                {{-- Ringkasan Total & Tombol Simpan Transaksi --}}
                                <div class="p-3.5 rounded-2xl bg-slate-900 text-white space-y-1.5 text-xs">
                                    <div class="flex justify-between text-slate-400">
                                        <span>Subtotal ({{ number_format($posTotalEks) }} Eks)</span>
                                        <span>Rp {{ number_format($posSubtotal, 0, ',', '.') }}</span>
                                    </div>
                                    @if($posParsedDiscount > 0)
                                        <div class="flex justify-between text-emerald-400">
                                            <span>Potongan Diskon</span>
                                            <span>- Rp {{ number_format($posParsedDiscount, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    <div class="flex justify-between text-base font-black text-white pt-1.5 border-t border-slate-800">
                                        <span>Total Tagihan</span>
                                        <span class="text-emerald-400">Rp {{ number_format($posGrandTotal, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <button type="button" wire:click="savePosOrder" @click="cashReceived = ''"
                                    class="w-full py-3.5 px-5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-sm shadow-lg shadow-emerald-600/25 transition-all cursor-pointer flex items-center justify-center gap-2">
                                    <span>✅ Simpan Transaksi Kasir &amp; Buat Nota</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Floating Bottom Bar Khusus Layar HP (< 1024px) Saat Sedang Memilih Kitab --}}
                    @if(count($posCartDetailed) > 0)
                        <div x-show="mobilePosPane === 'catalog'" x-cloak
                            class="lg:hidden fixed bottom-4 inset-x-3.5 z-40 bg-slate-900/95 backdrop-blur-md text-white rounded-2xl p-3.5 shadow-2xl border border-emerald-500/40 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-bold text-slate-300">
                                    {{ count($posCartDetailed) }} Judul • {{ number_format($posTotalEks) }} Eksemplar
                                </div>
                                <div class="text-sm font-black text-emerald-400">
                                    Rp {{ number_format($posGrandTotal, 0, ',', '.') }}
                                </div>
                            </div>
                            <button type="button" @click="mobilePosPane = 'cart'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black shadow-md cursor-pointer">
                                Lanjut Bayar &rarr;
                            </button>
                        </div>
                    @endif
                </div>
            @else
                {{-- ========================================================= --}}
                {{-- SUB-MODE 2: ANTREAN & RIWAYAT PESANAN MASUK               --}}
                {{-- ========================================================= --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                    {{-- Filter Bar Pesanan (Ramah HP & Desktop) --}}
                    <div class="p-3.5 sm:p-5 border-b border-slate-100 dark:border-slate-800 space-y-3">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="relative flex-1">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <input type="text" wire:model.live.debounce.300ms="orderSearch"
                                    placeholder="Cari No. Nota (KOP-...), nama pemesan, asrama/unit, atau nomor WA..."
                                    class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm outline-none focus:ring-2 focus:ring-emerald-500">
                                @if($orderSearch !== '')
                                    <button type="button" wire:click="$set('orderSearch', '')"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer">
                                        ✕
                                    </button>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                                <select wire:model.live="orderStatusFilter"
                                    class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold">
                                    <option value="all">Semua Status Barang</option>
                                    <option value="active_queue">🔥 Antrean Aktif ({{ $activeOrdersQueueCount }})</option>
                                    <option value="pending_confirm">⏳ Menunggu Konfirmasi</option>
                                    <option value="waiting_print">🖨️ Menunggu Cetak (PO)</option>
                                    <option value="ready_pickup">📦 Siap Diambil</option>
                                    <option value="completed">✅ Sudah Diambil</option>
                                    <option value="cancelled">❌ Dibatalkan</option>
                                </select>

                                <select wire:model.live="orderPaymentFilter"
                                    class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold">
                                    <option value="all">Semua Status Bayar</option>
                                    <option value="needs_verification">🧾 Cek Bukti Transfer ({{ $pendingPaymentVerifyCount }})</option>
                                    <option value="unpaid">🔴 Belum Bayar</option>
                                    <option value="partial">🟡 Cicilan / DP</option>
                                    <option value="paid">🟢 Lunas</option>
                                </select>

                                <select wire:model.live="orderSourceFilter"
                                    class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold">
                                    <option value="all">Semua Sumber</option>
                                    <option value="online">🌐 Katalog Online</option>
                                    <option value="pos">⚡ Kasir POS</option>
                                </select>

                                <select wire:model.live="ordersPerPage"
                                    class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold"
                                    title="Jumlah pesanan per halaman">
                                    <option value="10">10 / hal</option>
                                    <option value="12">12 / hal</option>
                                    <option value="25">25 / hal</option>
                                    <option value="50">50 / hal</option>
                                    <option value="100">100 / hal</option>
                                </select>
                            </div>
                        </div>

                        {{-- Pil Filter Cepat 1-Sentuhan (Sangat Nyaman untuk Jempol di HP) --}}
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            <button type="button"
                                wire:click="$set('orderStatusFilter', 'all'); $set('orderPaymentFilter', 'all')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $orderStatusFilter === 'all' && $orderPaymentFilter === 'all' ? 'bg-slate-900 text-white dark:bg-emerald-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                Semua Pesanan
                            </button>
                            <button type="button"
                                wire:click="$set('orderStatusFilter', 'active_queue'); $set('orderPaymentFilter', 'all')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $orderStatusFilter === 'active_queue' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                🔥 Antrean Aktif ({{ $activeOrdersQueueCount }})
                            </button>
                            @if($pendingPaymentVerifyCount > 0)
                                <button type="button"
                                    wire:click="$set('orderStatusFilter', 'all'); $set('orderPaymentFilter', 'needs_verification')"
                                    class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition-all cursor-pointer {{ $orderPaymentFilter === 'needs_verification' ? 'bg-amber-500 text-slate-950' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30' }}">
                                    🧾 Cek Bukti Bayar ({{ $pendingPaymentVerifyCount }})
                                </button>
                            @endif
                            <button type="button"
                                wire:click="$set('orderStatusFilter', 'pending_confirm')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $orderStatusFilter === 'pending_confirm' ? 'bg-amber-500 text-slate-950' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                ⏳ Konfirmasi
                            </button>
                            <button type="button"
                                wire:click="$set('orderStatusFilter', 'waiting_print')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $orderStatusFilter === 'waiting_print' ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                🖨️ Pre-Order Cetak
                            </button>
                            <button type="button"
                                wire:click="$set('orderStatusFilter', 'ready_pickup')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $orderStatusFilter === 'ready_pickup' ? 'bg-blue-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                📦 Siap Diambil
                            </button>
                            <button type="button"
                                wire:click="$set('orderStatusFilter', 'completed')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $orderStatusFilter === 'completed' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                ✅ Sudah Diambil
                            </button>

                            @if($orderSearch !== '' || $orderStatusFilter !== 'all' || $orderPaymentFilter !== 'all' || $orderSourceFilter !== 'all')
                                <button type="button"
                                    wire:click="$set('orderSearch', ''); $set('orderStatusFilter', 'all'); $set('orderPaymentFilter', 'all'); $set('orderSourceFilter', 'all')"
                                    class="px-3 py-1.5 rounded-xl bg-rose-500/10 text-rose-600 text-[11px] font-bold cursor-pointer ml-auto">
                                    Reset Filter
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- ===================================================== --}}
                    {{-- TAMPILAN MOBILE (< 768px): KARTU PESANAN MARKETPLACE  --}}
                    {{-- ===================================================== --}}
                    <div class="md:hidden p-3 bg-slate-50/70 dark:bg-slate-950/40 space-y-3">
                        @forelse($ordersList as $ord)
                            @php
                                $pendingVerifCount = $ord->payments->where('status', 'pending_verification')->count();
                                $totalEksOrder = $ord->items->sum('quantity');
                                $totalDeficitOrder = $ord->items->sum('deficit_qty');
                            @endphp
                            <div wire:key="mob-ord-{{ $ord->id }}"
                                class="rounded-2xl bg-white dark:bg-slate-900 border {{ $pendingVerifCount > 0 ? 'border-amber-400 dark:border-amber-500 ring-2 ring-amber-500/15' : 'border-slate-200/90 dark:border-slate-800' }} shadow-xs overflow-hidden">
                                {{-- Baris Header Kartu: Nomor Nota, Waktu & Status Pembayaran --}}
                                <div class="px-3.5 py-2.5 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white dark:bg-slate-950 font-mono text-[11px] font-extrabold tracking-tight">
                                            {{ $ord->order_no }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $ord->source === 'pos' ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-blue-500/15 text-blue-700 dark:text-blue-300' }}">
                                            {{ $ord->source === 'pos' ? 'POS' : 'Online' }}
                                        </span>
                                        <span class="text-[11px] text-slate-400 truncate">
                                            • {{ $ord->ordered_at ? $ord->ordered_at->format('d/m H:i') : '-' }}
                                        </span>
                                    </div>

                                    @if($ord->order_status !== 'cancelled')
                                        @if($ord->payment_status === 'paid')
                                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-black flex-shrink-0">LUNAS</span>
                                        @elseif($ord->payment_status === 'partial')
                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-black flex-shrink-0">CICILAN / DP</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black flex-shrink-0">BELUM BAYAR</span>
                                        @endif
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-600 text-[10px] font-bold flex-shrink-0">BATAL</span>
                                    @endif
                                </div>

                                {{-- Banner Notifikasi Bukti Transfer Baru (1-Klik) --}}
                                @if($pendingVerifCount > 0)
                                    @if($canManageOrders)
                                        <button type="button" wire:click="openOrderManageModal('{{ $ord->id }}', 'payments')"
                                            class="w-full px-3.5 py-2 bg-amber-500 text-slate-950 text-xs font-black flex items-center justify-between cursor-pointer">
                                            <span>🧾 Ada {{ $pendingVerifCount }} Bukti Transfer Menunggu Dicek!</span>
                                            <span class="underline text-[11px]">Verifikasi &rarr;</span>
                                        </button>
                                    @else
                                        <div class="w-full px-3.5 py-2 bg-amber-500/20 text-amber-800 dark:text-amber-300 text-xs font-bold">
                                            🧾 Ada {{ $pendingVerifCount }} Bukti Transfer Menunggu Verifikasi Kasir
                                        </div>
                                    @endif
                                @endif

                                {{-- Body Kartu: Info Pemesan, Status Barang & Rincian Judul Kitab --}}
                                <div class="p-3.5 space-y-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h4 class="font-extrabold text-slate-900 dark:text-white text-sm leading-snug truncate">
                                                {{ $ord->buyer_name }}
                                            </h4>
                                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500 mt-0.5">
                                                <span>{{ $ord->buyer_unit ?: strtoupper(str_replace('_', ' ', (string) $ord->buyer_type)) }}</span>
                                                @if($ord->buyer_phone)
                                                    <span>•</span>
                                                    <span class="text-emerald-600 dark:text-emerald-400 font-semibold">{{ $ord->buyer_phone }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Badge Status Barang di Kanan Atas --}}
                                        <div class="flex-shrink-0">
                                            @if($ord->order_status === 'pending_confirm')
                                                <span class="inline-block px-2.5 py-1 rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-extrabold">⏳ Konfirmasi</span>
                                            @elseif($ord->order_status === 'waiting_print')
                                                <span class="inline-block px-2.5 py-1 rounded-xl bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-[11px] font-extrabold">🖨️ Cetak PO</span>
                                            @elseif($ord->order_status === 'ready_pickup')
                                                <span class="inline-block px-2.5 py-1 rounded-xl bg-blue-500/15 text-blue-700 dark:text-blue-300 text-[11px] font-extrabold">📦 Siap Ambil</span>
                                            @elseif($ord->order_status === 'completed')
                                                <span class="inline-block px-2.5 py-1 rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-extrabold">✅ Diambil</span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Daftar Kitab yang Dipesan (Terlihat Jelas di HP Tanpa Harus Buka Modal) --}}
                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 space-y-1.5">
                                        <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                            <span>Rincian Kitab ({{ $ord->items->count() }} Judul • {{ number_format($totalEksOrder) }} Eks)</span>
                                            @if($totalDeficitOrder > 0)
                                                <span class="text-amber-600 dark:text-amber-400 font-extrabold">🖨️ {{ $totalDeficitOrder }} Eks PO</span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($ord->items->take(4) as $mIt)
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 text-[11px]">
                                                    <span class="font-semibold text-slate-800 dark:text-slate-200 truncate max-w-[165px]">{{ $mIt->product_name_snapshot }}</span>
                                                    <strong class="text-emerald-600 dark:text-emerald-400">×{{ $mIt->quantity }}</strong>
                                                </span>
                                            @endforeach
                                            @if($ord->items->count() > 4)
                                                <span class="inline-flex items-center px-2 py-1 rounded-lg bg-slate-200/70 dark:bg-slate-700 text-[10px] font-bold text-slate-600 dark:text-slate-300">
                                                    +{{ $ord->items->count() - 4 }} judul lainnya
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Ringkasan Angka Keuangan 3 Kolom --}}
                                    <div class="grid grid-cols-3 gap-2 pt-1 text-xs">
                                        <div>
                                            <span class="text-[10px] text-slate-400 block">Total Tagihan</span>
                                            <span class="font-extrabold text-slate-900 dark:text-white">Rp {{ number_format((float) $ord->grand_total, 0, ',', '.') }}</span>
                                            @if((float) $ord->discount_amount > 0)
                                                <span class="text-[9px] text-emerald-600 font-bold block">Diskon -Rp {{ number_format((float) $ord->discount_amount, 0, ',', '.') }}</span>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-400 block">Sudah Bayar</span>
                                            <span class="font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format((float) $ord->paid_amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[10px] text-slate-400 block">Sisa Tagihan</span>
                                            <span class="font-black {{ $ord->remaining_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600' }}">
                                                Rp {{ number_format((float) $ord->remaining_amount, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Tombol Aksi Mobile (Ukuran Nyaman Disentuh Jempol) --}}
                                    @php
                                        $mobWaUrl = $this->buildOrderWhatsappUrl($ord, 'auto');
                                    @endphp
                                    <div class="grid grid-cols-12 gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                        @if($canManageOrders)
                                            <button type="button" wire:click="openOrderManageModal('{{ $ord->id }}', 'items_status')"
                                                class="{{ $mobWaUrl ? 'col-span-4' : 'col-span-5' }} py-2.5 px-2.5 rounded-xl bg-slate-900 dark:bg-slate-800 text-white text-xs font-extrabold text-center cursor-pointer flex items-center justify-center gap-1">
                                                <span>✏️ Kelola</span>
                                            </button>
                                            <button type="button" wire:click="openOrderManageModal('{{ $ord->id }}', 'payments')"
                                                class="{{ $mobWaUrl ? 'col-span-4' : 'col-span-5' }} py-2.5 px-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold text-center cursor-pointer flex items-center justify-center gap-1">
                                                <span>💵 Bayar</span>
                                            </button>
                                        @endif
                                        @if($mobWaUrl)
                                            <a href="{{ $mobWaUrl }}" target="_blank"
                                                class="{{ $canManageOrders ? 'col-span-2' : 'col-span-6' }} py-2.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-600 dark:text-emerald-400 text-xs font-extrabold flex items-center justify-center"
                                                title="Kirim Info Status / Tagihan via WhatsApp">
                                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                                </svg>
                                            </a>
                                        @endif
                                        <a href="{{ route('koperasi.nota', $ord->order_no) }}" target="_blank"
                                            class="{{ $canManageOrders ? 'col-span-2' : ($mobWaUrl ? 'col-span-6' : 'col-span-12') }} py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold flex items-center justify-center"
                                            title="Cetak Nota">
                                            🖨️
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-10 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-center text-xs text-slate-400">
                                Belum ada data pesanan yang sesuai filter.
                            </div>
                        @endforelse
                    </div>

                    {{-- Tampilan Desktop (>= 768px): Tabel Pesanan Lengkap --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    <th class="py-3.5 px-4">No. Nota &amp; Waktu</th>
                                    <th class="py-3.5 px-4">Pemesan &amp; Unit</th>
                                    <th class="py-3.5 px-4">Rincian Kitab</th>
                                    <th class="py-3.5 px-4 text-right">Tagihan &amp; Diskon</th>
                                    <th class="py-3.5 px-4 text-right">Terbayar / Sisa</th>
                                    <th class="py-3.5 px-4 text-center">Status Barang</th>
                                    <th class="py-3.5 px-4 text-center">Status Bayar</th>
                                    <th class="py-3.5 px-4 text-right">Aksi Kendali</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs sm:text-sm">
                                @forelse($ordersList as $ord)
                                    @php
                                        $pendingVerifCount = $ord->payments->where('status', 'pending_verification')->count();
                                        $totalEksOrder = $ord->items->sum('quantity');
                                        $totalDeficitOrder = $ord->items->sum('deficit_qty');
                                    @endphp
                                    <tr wire:key="desk-ord-{{ $ord->id }}" class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                        <td class="py-3.5 px-4 align-top">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-mono font-extrabold text-xs text-slate-900 dark:text-white">{{ $ord->order_no }}</span>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $ord->source === 'pos' ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-blue-500/15 text-blue-700 dark:text-blue-300' }}">
                                                    {{ $ord->source === 'pos' ? 'POS' : 'Online' }}
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-slate-400 mt-0.5">
                                                {{ $ord->ordered_at ? $ord->ordered_at->format('d/m/Y H:i') : '-' }}
                                            </div>
                                            @if($pendingVerifCount > 0)
                                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-black">
                                                    🧾 {{ $pendingVerifCount }} Bukti Transfer Menunggu
                                                </span>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top">
                                            <div class="font-extrabold text-slate-800 dark:text-white">{{ $ord->buyer_name }}</div>
                                            <div class="text-[11px] text-slate-500">
                                                {{ $ord->buyer_unit ?: strtoupper(str_replace('_', ' ', (string) $ord->buyer_type)) }}
                                            </div>
                                            @if($ord->buyer_phone)
                                                <div class="text-[11px] text-emerald-600 font-semibold">{{ $ord->buyer_phone }}</div>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top max-w-xs">
                                            <div class="font-bold text-slate-700 dark:text-slate-200 text-xs">
                                                {{ $ord->items->count() }} Judul • {{ number_format($totalEksOrder) }} Eks
                                            </div>
                                            <div class="text-[11px] text-slate-500 line-clamp-2 mt-0.5">
                                                {{ $ord->items->map(fn($i) => $i->product_name_snapshot . ' (×' . $i->quantity . ')')->implode(', ') }}
                                            </div>
                                            @if($totalDeficitOrder > 0)
                                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 text-[10px] font-bold">
                                                    🖨️ {{ $totalDeficitOrder }} Eks Pre-Order Cetak
                                                </span>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-right">
                                            <div class="font-extrabold text-slate-900 dark:text-white">
                                                Rp {{ number_format((float) $ord->grand_total, 0, ',', '.') }}
                                            </div>
                                            @if((float) $ord->discount_amount > 0)
                                                <div class="text-[10px] font-bold text-emerald-600">
                                                    Diskon: -Rp {{ number_format((float) $ord->discount_amount, 0, ',', '.') }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-right">
                                            <div class="text-xs font-bold text-emerald-600">
                                                Bayar: Rp {{ number_format((float) $ord->paid_amount, 0, ',', '.') }}
                                            </div>
                                            @if((float) $ord->remaining_amount > 0)
                                                <div class="text-xs font-black text-rose-600 dark:text-rose-400 mt-0.5">
                                                    Sisa: Rp {{ number_format((float) $ord->remaining_amount, 0, ',', '.') }}
                                                </div>
                                            @else
                                                <div class="text-[11px] text-slate-400">Sisa: Rp 0</div>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-center">
                                            @if($ord->order_status === 'pending_confirm')
                                                <span class="inline-block px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-bold">⏳ Konfirmasi</span>
                                            @elseif($ord->order_status === 'waiting_print')
                                                <span class="inline-block px-2.5 py-1 rounded-full bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold">🖨️ Proses Cetak</span>
                                            @elseif($ord->order_status === 'ready_pickup')
                                                <span class="inline-block px-2.5 py-1 rounded-full bg-blue-500/15 text-blue-700 dark:text-blue-300 text-[11px] font-bold">📦 Siap Diambil</span>
                                            @elseif($ord->order_status === 'completed')
                                                <span class="inline-block px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold">✅ Sudah Diambil</span>
                                            @else
                                                <span class="inline-block px-2.5 py-1 rounded-full bg-rose-500/15 text-rose-600 text-[11px] font-bold">❌ Batal</span>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-center">
                                            @if($ord->order_status !== 'cancelled')
                                                @if($ord->payment_status === 'paid')
                                                    <span class="inline-block px-2.5 py-1 rounded-full bg-emerald-600 text-white text-[10px] font-black">LUNAS</span>
                                                @elseif($ord->payment_status === 'partial')
                                                    <span class="inline-block px-2.5 py-1 rounded-full bg-amber-500 text-slate-950 text-[10px] font-black">CICILAN / DP</span>
                                                @else
                                                    <span class="inline-block px-2.5 py-1 rounded-full bg-rose-600 text-white text-[10px] font-black">BELUM BAYAR</span>
                                                @endif
                                            @else
                                                <span class="text-xs text-slate-400">-</span>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-right">
                                            @php
                                                $deskWaUrl = $this->buildOrderWhatsappUrl($ord, 'auto');
                                            @endphp
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                @if($canManageOrders)
                                                    <button type="button" wire:click="openOrderManageModal('{{ $ord->id }}', 'items_status')"
                                                        class="px-2.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white text-xs font-bold cursor-pointer"
                                                        title="Edit Item, Diskon & Ubah Status Barang">
                                                        ✏️ Kelola
                                                    </button>
                                                    <button type="button" wire:click="openOrderManageModal('{{ $ord->id }}', 'payments')"
                                                        class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer"
                                                        title="Catat Cicilan / Verifikasi Bukti Bayar">
                                                        💵 Bayar
                                                    </button>
                                                @endif
                                                @if($deskWaUrl)
                                                    <a href="{{ $deskWaUrl }}" target="_blank"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-700 dark:text-emerald-300 text-xs font-bold"
                                                        title="Kirim Info Status / Siap Ambil / Tagihan via WhatsApp">
                                                        <svg class="w-3.5 h-3.5 fill-current flex-shrink-0" viewBox="0 0 24 24">
                                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                                        </svg>
                                                        <span>WA</span>
                                                    </a>
                                                @endif
                                                <a href="{{ route('koperasi.nota', $ord->order_no) }}" target="_blank"
                                                    class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold"
                                                    title="Cetak Nota / Struk">
                                                    🖨️
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-12 text-center text-xs text-slate-400">
                                            Belum ada pesanan masuk atau transaksi kasir yang sesuai filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Footer Pagination Antrean & Riwayat Pesanan (Selalu Tampil) --}}
                    <div class="p-3.5 sm:px-5 sm:py-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            @if($ordersList->total() > 0)
                                Menampilkan <strong class="text-slate-800 dark:text-white">{{ $ordersList->firstItem() }}–{{ $ordersList->lastItem() }}</strong>
                                dari total <strong class="text-slate-800 dark:text-white">{{ number_format($ordersList->total()) }}</strong> nota pesanan
                                <span class="text-slate-400">(Halaman {{ $ordersList->currentPage() }} dari {{ $ordersList->lastPage() }})</span>
                            @else
                                Menampilkan 0 nota pesanan
                            @endif
                        </div>
                        @if($ordersList->hasPages())
                            <div>
                                {{ $ordersList->links(data: ['scrollTo' => false]) }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- KONTEN TAB TAHAP 4B: BUKU PIUTANG & LAPORAN KAS BERSIH KOPERASI   --}}
    {{-- ================================================================= --}}
    @if($activeTab === 'finance_report' && $canViewFinance)
        <div class="space-y-4 sm:space-y-5">
            {{-- 4 Kartu KPI Keuangan & Piutang (Bisa Diklik untuk Berpindah Sub-Tab) --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                {{-- 1. Total Buku Piutang Aktif (Belum Lunas) --}}
                <button type="button"
                    wire:click="switchFinanceSubTab('receivables'); $set('receivableFilter', 'all_unpaid')"
                    class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border transition-all cursor-pointer {{ $financeSubTab === 'receivables' && $receivableFilter === 'all_unpaid' ? 'border-amber-500 ring-2 ring-amber-500/20' : ($totalReceivableAmount > 0 ? 'border-amber-400/70 dark:border-amber-500/40' : 'border-slate-200/80 dark:border-slate-800') }} shadow-xs hover:border-amber-400">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Total Piutang Aktif</span>
                        <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-sm font-bold flex-shrink-0">📒</span>
                    </div>
                    <div class="mt-2">
                        <span class="text-base sm:text-2xl font-black text-amber-600 dark:text-amber-400 block truncate">
                            Rp {{ number_format($totalReceivableAmount, 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 truncate">
                        <strong>{{ $unpaidReceivablesCount }} Nota</strong> ({{ $completedUnpaidCount }} sudah ambil kitab)
                    </p>
                </button>

                {{-- 2. Total Uang Masuk Nyata --}}
                <button type="button"
                    wire:click="switchFinanceSubTab('cash_profit')"
                    class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border transition-all cursor-pointer {{ $financeSubTab === 'cash_profit' ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200/80 dark:border-slate-800' }} shadow-xs hover:border-emerald-400">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Uang Masuk (Penjualan)</span>
                        <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-sm font-bold flex-shrink-0">💵</span>
                    </div>
                    <div class="mt-2">
                        <span class="text-base sm:text-2xl font-black text-slate-900 dark:text-white block truncate">
                            Rp {{ number_format($cashInTotal, 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 truncate">
                        Tunai: Rp {{ number_format($cashInTunai, 0, ',', '.') }}
                    </p>
                </button>

                {{-- 3. Total Pengeluaran Biaya Cetak / Kulakan --}}
                <button type="button"
                    wire:click="switchFinanceSubTab('cash_profit')"
                    class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs hover:border-rose-400 transition-all cursor-pointer">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Biaya Cetak / Kulakan</span>
                        <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-sm font-bold flex-shrink-0">🖨️</span>
                    </div>
                    <div class="mt-2">
                        <span class="text-base sm:text-2xl font-black text-rose-600 dark:text-rose-400 block truncate">
                            Rp {{ number_format($printCostOutPeriod, 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 truncate">
                        Pengeluaran cetak periode ini
                    </p>
                </button>

                {{-- 4. Saldo Kas Bersih Koperasi --}}
                <button type="button"
                    wire:click="switchFinanceSubTab('cash_profit')"
                    class="text-left bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border {{ $netCashFlowPeriod >= 0 ? 'border-emerald-500/40' : 'border-amber-500/40' }} shadow-xs hover:border-blue-400 transition-all cursor-pointer">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Saldo Kas Bersih</span>
                        <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-sm font-bold flex-shrink-0">🏦</span>
                    </div>
                    <div class="mt-2">
                        <span class="text-base sm:text-2xl font-black block truncate {{ $netCashFlowPeriod >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                            {{ $netCashFlowPeriod < 0 ? '-' : '' }}Rp {{ number_format(abs($netCashFlowPeriod), 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 truncate">
                        Laba Kotor: <strong class="text-emerald-600">Rp {{ number_format($periodEstimatedGrossProfit, 0, ',', '.') }}</strong>
                    </p>
                </button>
            </div>

            {{-- Sub-Tab Switcher & Tombol Export Excel (Tidak Menumpuk Panjang di HP) --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-2 border border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="grid grid-cols-2 sm:inline-flex gap-1.5">
                    <button type="button" wire:click="switchFinanceSubTab('receivables')"
                        class="px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition-all cursor-pointer flex items-center justify-center gap-2 {{ $financeSubTab === 'receivables' ? 'bg-slate-900 text-white dark:bg-emerald-600' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <span>📒 Buku Piutang &amp; Penagihan</span>
                        @if($unpaidReceivablesCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black">{{ $unpaidReceivablesCount }}</span>
                        @endif
                    </button>
                    <button type="button" wire:click="switchFinanceSubTab('cash_profit')"
                        class="px-3.5 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition-all cursor-pointer flex items-center justify-center gap-2 {{ $financeSubTab === 'cash_profit' ? 'bg-slate-900 text-white dark:bg-emerald-600' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <span>💰 Laporan Kas &amp; Laba</span>
                    </button>
                </div>

                <button type="button" wire:click="exportFinancialReportExcel"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-xs cursor-pointer">
                    <span>📊 Export Laporan Kas &amp; Piutang (.xlsx)</span>
                </button>
            </div>

            @if($financeSubTab === 'receivables')
                {{-- ========================================================= --}}
                {{-- SUB-TAB 1: BUKU PIUTANG KOPERASI & PENAGIHAN WA           --}}
                {{-- ========================================================= --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                    {{-- Filter Bar Buku Piutang (Ramah HP & Laptop) --}}
                    <div class="p-3.5 sm:p-5 border-b border-slate-100 dark:border-slate-800 space-y-3">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="relative flex-1">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <input type="text" wire:model.live.debounce.300ms="receivableSearch"
                                    placeholder="Cari nama pemesan, asrama/unit, nomor WA, atau No. Nota..."
                                    class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm outline-none focus:ring-2 focus:ring-emerald-500">
                                @if($receivableSearch !== '')
                                    <button type="button" wire:click="$set('receivableSearch', '')"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer">
                                        ✕
                                    </button>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                                <select wire:model.live="receivableBuyerTypeFilter"
                                    class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold">
                                    <option value="all">Semua Kategori Pemesan</option>
                                    <option value="santri_putri">🧕 Santri Putri</option>
                                    <option value="santri_putra">👳 Santri Putra</option>
                                    <option value="pengurus">👔 Pengurus / Asatidz</option>
                                    <option value="umum">👤 Pembeli Umum</option>
                                </select>

                                <select wire:model.live="receivablePerPage"
                                    class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold"
                                    title="Jumlah baris piutang per halaman">
                                    <option value="10">10 / hal</option>
                                    <option value="25">25 / hal</option>
                                    <option value="50">50 / hal</option>
                                    <option value="100">100 / hal</option>
                                </select>
                            </div>
                        </div>

                        {{-- Pil Filter Cepat 1-Sentuhan di HP & Laptop --}}
                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                            <button type="button" wire:click="$set('receivableFilter', 'all_unpaid')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $receivableFilter === 'all_unpaid' ? 'bg-slate-900 text-white dark:bg-emerald-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                Semua Belum Lunas ({{ $unpaidReceivablesCount }})
                            </button>
                            <button type="button" wire:click="$set('receivableFilter', 'completed_unpaid')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $receivableFilter === 'completed_unpaid' ? 'bg-amber-500 text-slate-950 font-extrabold' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                ⚠️ Sudah Ambil Kitab ({{ $completedUnpaidCount }})
                            </button>
                            <button type="button" wire:click="$set('receivableFilter', 'overdue')"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $receivableFilter === 'overdue' ? 'bg-rose-600 text-white font-extrabold' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                ⏰ Lewat Jatuh Tempo ({{ $overdueReceivablesCount }})
                            </button>

                            @if($receivableSearch !== '' || $receivableFilter !== 'all_unpaid' || $receivableBuyerTypeFilter !== 'all')
                                <button type="button"
                                    wire:click="$set('receivableSearch', ''); $set('receivableFilter', 'all_unpaid'); $set('receivableBuyerTypeFilter', 'all')"
                                    class="px-3 py-1.5 rounded-xl bg-rose-500/10 text-rose-600 text-[11px] font-bold cursor-pointer ml-auto">
                                    Reset Filter
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- ===================================================== --}}
                    {{-- TAMPILAN MOBILE (< 768px): KARTU BUKU PIUTANG MODERN  --}}
                    {{-- ===================================================== --}}
                    <div class="md:hidden p-3 bg-slate-50/70 dark:bg-slate-950/40 space-y-3">
                        @forelse($receivableOrders as $rOrd)
                            @php
                                $waRemindUrl = $this->buildReceivableWhatsappUrl($rOrd);
                                $isOverdue = $rOrd->due_date && $rOrd->due_date->isPast();
                                $grandVal = max(1, (float) $rOrd->grand_total);
                                $paidPct = min(100, (int) round(((float) $rOrd->paid_amount / $grandVal) * 100));
                            @endphp
                            <div wire:key="mob-rec-{{ $rOrd->id }}"
                                class="rounded-2xl bg-white dark:bg-slate-900 border {{ $isOverdue ? 'border-rose-400 dark:border-rose-500 ring-1 ring-rose-500/20' : 'border-slate-200/90 dark:border-slate-800' }} shadow-xs overflow-hidden">
                                {{-- Header Kartu Piutang --}}
                                <div class="px-3.5 py-2.5 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white dark:bg-slate-950 font-mono text-[11px] font-extrabold">
                                            {{ $rOrd->order_no }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">
                                            • {{ $rOrd->ordered_at ? $rOrd->ordered_at->format('d/m/Y') : '-' }}
                                        </span>
                                    </div>

                                    @if($isOverdue)
                                        <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black flex-shrink-0">
                                            ⏰ Lewat Tempo ({{ $rOrd->due_date->format('d/m') }})
                                        </span>
                                    @elseif($rOrd->due_date)
                                        <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold flex-shrink-0">
                                            Tempo: {{ $rOrd->due_date->format('d/m/Y') }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 text-[10px] font-bold flex-shrink-0">
                                            {{ $rOrd->payment_status === 'partial' ? 'Cicilan / DP' : 'Belum Bayar' }}
                                        </span>
                                    @endif
                                </div>

                                {{-- Body Kartu Piutang --}}
                                <div class="p-3.5 space-y-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h4 class="font-extrabold text-slate-900 dark:text-white text-sm leading-snug truncate">
                                                {{ $rOrd->buyer_name }}
                                            </h4>
                                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500 mt-0.5">
                                                <span>{{ $rOrd->buyer_unit ?: strtoupper(str_replace('_', ' ', (string) $rOrd->buyer_type)) }}</span>
                                                @if($rOrd->buyer_phone)
                                                    <span>•</span>
                                                    <span class="text-emerald-600 dark:text-emerald-400 font-semibold">{{ $rOrd->buyer_phone }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex-shrink-0">
                                            @if($rOrd->order_status === 'completed')
                                                <span class="inline-block px-2.5 py-1 rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-extrabold">
                                                    ✅ Kitab Diambil
                                                </span>
                                            @elseif($rOrd->order_status === 'ready_pickup')
                                                <span class="inline-block px-2.5 py-1 rounded-xl bg-blue-500/15 text-blue-700 dark:text-blue-300 text-[11px] font-extrabold">
                                                    📦 Siap Ambil
                                                </span>
                                            @else
                                                <span class="inline-block px-2.5 py-1 rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-extrabold">
                                                    ⏳ Diproses
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Daftar Kitab yang Diambil / Dipesan --}}
                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 space-y-1.5">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                            Rincian Kitab ({{ $rOrd->items->count() }} Judul • {{ $rOrd->items->sum('quantity') }} Eks)
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($rOrd->items->take(4) as $rIt)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 text-[11px]">
                                                    <span class="font-semibold text-slate-800 dark:text-slate-200 truncate max-w-[165px]">{{ $rIt->product_name_snapshot }}</span>
                                                    <strong class="text-emerald-600 dark:text-emerald-400">×{{ $rIt->quantity }}</strong>
                                                </span>
                                            @endforeach
                                            @if($rOrd->items->count() > 4)
                                                <span class="px-2 py-0.5 rounded-lg bg-slate-200/70 dark:bg-slate-700 text-[10px] font-bold text-slate-600 dark:text-slate-300">
                                                    +{{ $rOrd->items->count() - 4 }} lainnya
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Progress Bar Persentase Pelunasan & Ringkasan Angka --}}
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="font-bold text-slate-500">Progress Pelunasan: <strong class="text-emerald-600">{{ $paidPct }}%</strong></span>
                                            <span class="font-bold text-rose-600">Kurang Rp {{ number_format((float) $rOrd->remaining_amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ max(4, $paidPct) }}%"></div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 pt-1 text-xs">
                                        <div>
                                            <span class="text-[10px] text-slate-400 block">Total Tagihan</span>
                                            <span class="font-bold text-slate-800 dark:text-slate-200">Rp {{ number_format((float) $rOrd->grand_total, 0, ',', '.') }}</span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-400 block">Sudah Dicicil</span>
                                            <span class="font-bold text-emerald-600">Rp {{ number_format((float) $rOrd->paid_amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[10px] text-slate-400 block">Sisa Hutang</span>
                                            <span class="font-black text-rose-600 dark:text-rose-400">Rp {{ number_format((float) $rOrd->remaining_amount, 0, ',', '.') }}</span>
                                        </div>
                                    </div>

                                    {{-- Tombol Aksi Cepat di HP --}}
                                    <div class="grid grid-cols-12 gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                        @if($canManageOrders)
                                            <button type="button" wire:click="openOrderManageModal('{{ $rOrd->id }}', 'payments')"
                                                class="col-span-6 py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold text-center cursor-pointer">
                                                💵 Catat Cicilan
                                            </button>
                                        @endif
                                        @if($waRemindUrl)
                                            <a href="{{ $waRemindUrl }}" target="_blank"
                                                class="{{ $canManageOrders ? 'col-span-4' : 'col-span-8' }} py-2.5 px-2 rounded-xl bg-slate-900 dark:bg-slate-800 text-white text-xs font-bold text-center flex items-center justify-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 fill-current text-emerald-400 flex-shrink-0" viewBox="0 0 24 24">
                                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                                </svg>
                                                <span>Tagih WA</span>
                                            </a>
                                        @elseif($canManageOrders)
                                            <button type="button" wire:click="openOrderManageModal('{{ $rOrd->id }}', 'items_status')"
                                                class="col-span-4 py-2.5 px-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold text-center cursor-pointer">
                                                ✏️ Detail
                                            </button>
                                        @endif
                                        <a href="{{ route('koperasi.nota', $rOrd->order_no) }}" target="_blank"
                                            class="{{ $canManageOrders ? 'col-span-2' : ($waRemindUrl ? 'col-span-4' : 'col-span-12') }} py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold flex items-center justify-center"
                                            title="Cetak Nota Tagihan">
                                            🖨️
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-10 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-center text-xs text-slate-400">
                                Alhamdulillah, tidak ada piutang / pesanan belum lunas pada filter ini.
                            </div>
                        @endforelse
                    </div>

                    {{-- ===================================================== --}}
                    {{-- TAMPILAN DESKTOP (>= 768px): TABEL BUKU PIUTANG       --}}
                    {{-- ===================================================== --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    <th class="py-3.5 px-4">No. Nota &amp; Tempo</th>
                                    <th class="py-3.5 px-4">Pemesan &amp; Unit</th>
                                    <th class="py-3.5 px-4">Rincian Kitab</th>
                                    <th class="py-3.5 px-4 text-center">Status Kitab</th>
                                    <th class="py-3.5 px-4 text-right">Total Tagihan</th>
                                    <th class="py-3.5 px-4 text-right">Sudah Dibayar</th>
                                    <th class="py-3.5 px-4 text-right">Sisa Hutang</th>
                                    <th class="py-3.5 px-4 text-right">Aksi Penagihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs sm:text-sm">
                                @forelse($receivableOrders as $rOrd)
                                    @php
                                        $waRemindUrl = $this->buildReceivableWhatsappUrl($rOrd);
                                        $isOverdue = $rOrd->due_date && $rOrd->due_date->isPast();
                                        $grandVal = max(1, (float) $rOrd->grand_total);
                                        $paidPct = min(100, (int) round(((float) $rOrd->paid_amount / $grandVal) * 100));
                                    @endphp
                                    <tr wire:key="desk-rec-{{ $rOrd->id }}" class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                        <td class="py-3.5 px-4 align-top">
                                            <div class="font-mono font-extrabold text-xs text-slate-900 dark:text-white">{{ $rOrd->order_no }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $rOrd->ordered_at ? $rOrd->ordered_at->format('d/m/Y') : '-' }}</div>
                                            @if($rOrd->due_date)
                                                <div class="text-[10px] font-bold mt-0.5 {{ $isOverdue ? 'text-rose-600 font-black' : 'text-amber-600' }}">
                                                    Tempo: {{ $rOrd->due_date->format('d/m/Y') }} {{ $isOverdue ? '(Lewat!)' : '' }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top">
                                            <div class="font-extrabold text-slate-800 dark:text-white">{{ $rOrd->buyer_name }}</div>
                                            <div class="text-[11px] text-slate-500">
                                                {{ $rOrd->buyer_unit ?: strtoupper(str_replace('_', ' ', (string) $rOrd->buyer_type)) }}
                                            </div>
                                            @if($rOrd->buyer_phone)
                                                <div class="text-[11px] text-emerald-600 font-semibold">{{ $rOrd->buyer_phone }}</div>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top max-w-xs">
                                            <div class="font-bold text-slate-700 dark:text-slate-200 text-xs">
                                                {{ $rOrd->items->count() }} Judul • {{ $rOrd->items->sum('quantity') }} Eks
                                            </div>
                                            <div class="text-[11px] text-slate-500 line-clamp-2 mt-0.5">
                                                {{ $rOrd->items->map(fn($i) => $i->product_name_snapshot . ' (×' . $i->quantity . ')')->implode(', ') }}
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-center">
                                            @if($rOrd->order_status === 'completed')
                                                <span class="inline-block px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold">
                                                    ✅ Sudah Diambil
                                                </span>
                                            @elseif($rOrd->order_status === 'ready_pickup')
                                                <span class="inline-block px-2.5 py-1 rounded-full bg-blue-500/15 text-blue-700 dark:text-blue-300 text-[11px] font-bold">
                                                    📦 Siap Diambil
                                                </span>
                                            @else
                                                <span class="inline-block px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-bold">
                                                    ⏳ Diproses / PO
                                                </span>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-right font-bold text-slate-700 dark:text-slate-200">
                                            Rp {{ number_format((float) $rOrd->grand_total, 0, ',', '.') }}
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-right">
                                            <div class="font-bold text-emerald-600">
                                                Rp {{ number_format((float) $rOrd->paid_amount, 0, ',', '.') }}
                                            </div>
                                            <div class="text-[10px] text-slate-400">Terbayar {{ $paidPct }}%</div>
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-right font-black text-rose-600 dark:text-rose-400">
                                            Rp {{ number_format((float) $rOrd->remaining_amount, 0, ',', '.') }}
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-right">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                @if($canManageOrders)
                                                    <button type="button" wire:click="openOrderManageModal('{{ $rOrd->id }}', 'payments')"
                                                        class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold cursor-pointer">
                                                        💵 Catat Cicilan
                                                    </button>
                                                @endif
                                                @if($waRemindUrl)
                                                    <a href="{{ $waRemindUrl }}" target="_blank"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold"
                                                        title="Kirim Pengingat Tagihan Sopan via WhatsApp">
                                                        <svg class="w-3.5 h-3.5 fill-current text-emerald-400 flex-shrink-0" viewBox="0 0 24 24">
                                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                                        </svg>
                                                        <span>WA</span>
                                                    </a>
                                                @endif
                                                <a href="{{ route('koperasi.nota', $rOrd->order_no) }}" target="_blank"
                                                    class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold"
                                                    title="Cetak Nota Tagihan">
                                                    🖨️
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-10 text-center text-xs text-slate-400">
                                            Alhamdulillah, tidak ada piutang belum lunas pada filter ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Footer Pagination Buku Piutang (Selalu Tampil) --}}
                    <div class="p-3.5 sm:px-5 sm:py-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            @if($receivableOrders->total() > 0)
                                Menampilkan <strong class="text-slate-800 dark:text-white">{{ $receivableOrders->firstItem() }}–{{ $receivableOrders->lastItem() }}</strong>
                                dari total <strong class="text-slate-800 dark:text-white">{{ number_format($receivableOrders->total()) }}</strong> nota belum lunas
                                <span class="text-slate-400">(Halaman {{ $receivableOrders->currentPage() }} dari {{ $receivableOrders->lastPage() }})</span>
                            @else
                                Menampilkan 0 nota belum lunas
                            @endif
                        </div>
                        @if($receivableOrders->hasPages())
                            <div>
                                {{ $receivableOrders->links(data: ['scrollTo' => false]) }}
                            </div>
                        @endif
                    </div>
                </div>
            @else
                {{-- ========================================================= --}}
                {{-- SUB-TAB 2: LAPORAN KAS BERSIH, PENGELUARAN CETAK & LABA   --}}
                {{-- ========================================================= --}}
                <div class="space-y-4 sm:space-y-5">
                    {{-- Baris Filter Periode Laporan Kas & Laba --}}
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-3.5 sm:p-5 border border-slate-200/80 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" wire:click="applyReportPreset('this_month')"
                                class="px-3 py-2 rounded-xl text-xs font-bold cursor-pointer {{ $reportPreset === 'this_month' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                Bulan Ini
                            </button>
                            <button type="button" wire:click="applyReportPreset('last_month')"
                                class="px-3 py-2 rounded-xl text-xs font-bold cursor-pointer {{ $reportPreset === 'last_month' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                Bulan Lalu
                            </button>
                            <button type="button" wire:click="applyReportPreset('this_year')"
                                class="px-3 py-2 rounded-xl text-xs font-bold cursor-pointer {{ $reportPreset === 'this_year' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                Tahun Ini
                            </button>
                            <button type="button" wire:click="applyReportPreset('all_time')"
                                class="px-3 py-2 rounded-xl text-xs font-bold cursor-pointer {{ $reportPreset === 'all_time' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                Semua Waktu
                            </button>
                        </div>

                        <div class="grid grid-cols-2 sm:flex items-center gap-2 text-xs">
                            <input type="date" wire:model.live="reportDateFrom" wire:change="$set('reportPreset', 'custom')"
                                class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                            <input type="date" wire:model.live="reportDateTo" wire:change="$set('reportPreset', 'custom')"
                                class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                        </div>
                    </div>

                    {{-- Grid 2 Kolom: Ringkasan Laba Kotor vs Rincian Arus Kas per Metode --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
                        {{-- Kolom Kiri (6 Kolom): Ringkasan Omzet & Laba Kotor Penjualan --}}
                        <div class="lg:col-span-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-4 sm:p-5 space-y-3.5">
                            <div>
                                <h4 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white">
                                    📈 Ringkasan Omzet &amp; Estimasi Laba Kotor
                                </h4>
                                <p class="text-[11px] text-slate-500">Perhitungan berdasarkan nota pesanan aktif pada periode terpilih.</p>
                            </div>

                            <div class="space-y-2.5 text-xs">
                                <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                                    <span class="text-slate-500">Jumlah Nota Pesanan Terbit</span>
                                    <strong class="text-slate-900 dark:text-white">{{ number_format($periodOrdersCount) }} Nota</strong>
                                </div>
                                <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                                    <span class="text-slate-500">Subtotal Penjualan Sebelum Diskon</span>
                                    <strong class="text-slate-900 dark:text-white">Rp {{ number_format($periodGrossSubtotal, 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                                    <span class="text-slate-500">Total Potongan Diskon Manual</span>
                                    <strong class="text-rose-600">- Rp {{ number_format($periodDiscountTotal, 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                                    <span class="text-slate-700 dark:text-slate-200 font-bold">Total Tagihan Bersih (Omzet Nota)</span>
                                    <strong class="text-slate-900 dark:text-white">Rp {{ number_format($periodNetRevenue, 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                                    <span class="text-slate-500">Estimasi HPP (Modal Cetak Kitab Terjual)</span>
                                    <strong class="text-slate-600 dark:text-slate-300">Rp {{ number_format($periodEstimatedCogs, 0, ',', '.') }}</strong>
                                </div>
                                <div class="p-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 flex justify-between items-center text-sm font-black text-emerald-700 dark:text-emerald-300">
                                    <span>Estimasi Laba Kotor Penjualan</span>
                                    <span>Rp {{ number_format($periodEstimatedGrossProfit, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Kolom Kanan (6 Kolom): Rincian Kas Masuk per Metode vs Biaya Cetak --}}
                        <div class="lg:col-span-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-4 sm:p-5 space-y-3.5">
                            <div>
                                <h4 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white">
                                    🏦 Komposisi Arus Kas Masuk vs Pengeluaran Cetak
                                </h4>
                                <p class="text-[11px] text-slate-500">Perbandingan uang nyata yang diterima koperasi dengan biaya cetak kitab.</p>
                            </div>

                            <div class="grid grid-cols-3 gap-2.5 text-xs">
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase block">💵 Kas Tunai</span>
                                    <strong class="text-xs sm:text-sm font-black text-slate-900 dark:text-white mt-1 block truncate">
                                        Rp {{ number_format($cashInTunai, 0, ',', '.') }}
                                    </strong>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase block">📱 Kas QRIS</span>
                                    <strong class="text-xs sm:text-sm font-black text-slate-900 dark:text-white mt-1 block truncate">
                                        Rp {{ number_format($cashInQris, 0, ',', '.') }}
                                    </strong>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase block">🏦 Transfer</span>
                                    <strong class="text-xs sm:text-sm font-black text-slate-900 dark:text-white mt-1 block truncate">
                                        Rp {{ number_format($cashInTransfer, 0, ',', '.') }}
                                    </strong>
                                </div>
                            </div>

                            <div class="space-y-2 text-xs pt-1">
                                <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                                    <span class="text-slate-500">Total Pemasukan Kas Terverifikasi</span>
                                    <strong class="text-emerald-600">+ Rp {{ number_format($cashInTotal, 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                                    <span class="text-slate-500">Total Pengeluaran Cetak / Kulakan Kitab</span>
                                    <strong class="text-rose-600">- Rp {{ number_format($printCostOutPeriod, 0, ',', '.') }}</strong>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-900 text-white flex justify-between items-center text-sm font-black">
                                    <span>Saldo Kas Bersih Periode Ini</span>
                                    <span class="{{ $netCashFlowPeriod >= 0 ? 'text-emerald-400' : 'text-amber-400' }}">
                                        {{ $netCashFlowPeriod < 0 ? '-' : '' }}Rp {{ number_format(abs($netCashFlowPeriod), 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Grid 2 Kolom: Riwayat Pembayaran Masuk Terakhir vs Pengeluaran Cetak Terakhir --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
                        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-4 sm:p-5 space-y-3">
                            <h4 class="text-sm font-extrabold text-slate-800 dark:text-white">
                                💵 Pembayaran Masuk Terakhir (Periode Ini)
                            </h4>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs max-h-72 overflow-y-auto">
                                @forelse($recentVerifiedPayments as $rPay)
                                    <div class="py-2.5 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-mono font-bold text-slate-700 dark:text-slate-200">{{ $rPay->payment_no }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 uppercase text-[10px] font-bold">{{ $rPay->payment_method }}</span>
                                            </div>
                                            <div class="text-[11px] text-slate-500 truncate mt-0.5">
                                                {{ $rPay->order?->buyer_name ?? '-' }} (#{{ $rPay->order?->order_no ?? '-' }}) • {{ $rPay->payment_date?->format('d/m/Y') }}
                                            </div>
                                        </div>
                                        <span class="font-extrabold text-emerald-600 flex-shrink-0">
                                            + Rp {{ number_format((float) $rPay->amount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @empty
                                    <div class="py-8 text-center text-slate-400">Belum ada pembayaran terverifikasi pada periode ini.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-4 sm:p-5 space-y-3">
                            <h4 class="text-sm font-extrabold text-slate-800 dark:text-white">
                                🖨️ Pengeluaran Biaya Cetak / Kulakan Terakhir (Periode Ini)
                            </h4>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs max-h-72 overflow-y-auto">
                                @forelse($recentPrintExpenses as $rExp)
                                    <div class="py-2.5 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-mono font-bold text-slate-700 dark:text-slate-200">{{ $rExp->movement_code }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-500/10 text-rose-600 text-[10px] font-bold">+{{ $rExp->quantity }} Eks</span>
                                            </div>
                                            <div class="text-[11px] text-slate-500 truncate mt-0.5">
                                                {{ $rExp->product?->name ?? 'Kitab' }} • {{ $rExp->movement_date?->format('d/m/Y') }}
                                            </div>
                                        </div>
                                        <span class="font-extrabold text-rose-600 flex-shrink-0">
                                            - Rp {{ number_format((float) $rExp->total_cost, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @empty
                                    <div class="py-8 text-center text-slate-400">Belum ada pencatatan biaya cetak/kulakan pada periode ini.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL TAHAP 4: PUSAT KENDALI PESANAN (EDIT ITEM, DISKON & CICILAN)--}}
    {{-- ================================================================= --}}
    @if($showOrderManageModal && $managingOrder && $canManageOrders)
        @php
            $editCalculatedSubtotal = 0.0;
            $totalSimulatedDeficit = 0;
            $deficitTitlesCount = 0;

            foreach ($editOrderItems as $r) {
                $rQty = max(1, (int) ($r['qty'] ?? 1));
                $rPrice = (float) ($r['unit_price'] ?? 0);
                $editCalculatedSubtotal += ($rQty * $rPrice);

                $maxPhys = (int) ($r['max_available_for_order'] ?? ($r['current_stock'] ?? 0));
                $simDef = max(0, $rQty - $maxPhys);
                if ($simDef > 0) {
                    $totalSimulatedDeficit += $simDef;
                    $deficitTitlesCount++;
                }
            }

            $editParsedDiscount = min($editCalculatedSubtotal, max(0.0, (float) preg_replace('/[^0-9.]/', '', $editOrderDiscountAmount ?: '0')));
            $editCalculatedGrandTotal = max(0.0, $editCalculatedSubtotal - $editParsedDiscount);
            $verifiedPaidSoFar = (float) $managingOrder->paid_amount;
            $simulatedOverpayment = max(0.0, $verifiedPaidSoFar - $editCalculatedGrandTotal);
            $actualOverpayment = max(0.0, $verifiedPaidSoFar - (float) $managingOrder->grand_total);
        @endphp
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/80 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border-t sm:border border-slate-200 dark:border-slate-800 max-w-4xl w-full max-h-[94vh] sm:max-h-[88vh] flex flex-col overflow-hidden shadow-2xl">
                {{-- Header Modal (Sticky & Tidak Terpotong di HP) --}}
                <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-800 bg-slate-900 text-white space-y-3 flex-shrink-0">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-emerald-500 text-slate-950 font-mono text-xs font-black">
                                    #{{ $managingOrder->order_no }}
                                </span>
                                <span class="text-[11px] sm:text-xs text-slate-300">
                                    {{ $managingOrder->ordered_at ? $managingOrder->ordered_at->format('d M Y, H:i') : '-' }}
                                </span>
                                <a href="{{ route('koperasi.nota', $managingOrder->order_no) }}" target="_blank"
                                    class="px-2.5 py-0.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-[11px] sm:text-xs font-bold">
                                    🖨️ Cetak Nota
                                </a>
                                @php
                                    $modalWaReadyUrl = $this->buildOrderWhatsappUrl($managingOrder, 'ready_pickup');
                                    $modalWaBillUrl = $this->buildOrderWhatsappUrl($managingOrder, 'bill_reminder');
                                    $modalWaAutoUrl = $this->buildOrderWhatsappUrl($managingOrder, 'auto');
                                @endphp
                                @if($modalWaAutoUrl)
                                    <a href="{{ $modalWaAutoUrl }}" target="_blank"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/35 border border-emerald-400/40 text-emerald-300 text-[11px] sm:text-xs font-bold">
                                        <svg class="w-3.5 h-3.5 fill-current flex-shrink-0" viewBox="0 0 24 24">
                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                        </svg>
                                        <span>{{ $managingOrder->order_status === 'ready_pickup' ? 'WA Info Siap Ambil' : ((float) $managingOrder->remaining_amount > 0 ? 'WA Info Tagihan' : 'WA Info Status') }}</span>
                                    </a>
                                @endif
                                @if($modalWaReadyUrl && $managingOrder->order_status !== 'ready_pickup')
                                    <a href="{{ $modalWaReadyUrl }}" target="_blank"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-500/20 hover:bg-blue-500/35 border border-blue-400/40 text-blue-300 text-[11px] sm:text-xs font-bold">
                                        <svg class="w-3.5 h-3.5 fill-current flex-shrink-0" viewBox="0 0 24 24">
                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                        </svg>
                                        <span>WA Siap Ambil</span>
                                    </a>
                                @endif
                            </div>
                            <h3 class="text-sm sm:text-lg font-extrabold mt-1 truncate">
                                {{ $managingOrder->buyer_name }}
                                @if($managingOrder->buyer_unit)
                                    <span class="text-xs font-semibold text-emerald-300">({{ $managingOrder->buyer_unit }})</span>
                                @endif
                            </h3>
                        </div>

                        <button type="button" wire:click="$set('showOrderManageModal', false)"
                            class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center flex-shrink-0 cursor-pointer"
                            title="Tutup Modal">
                            ✕
                        </button>
                    </div>

                    {{-- Tab Switcher 2 Kolom Penuh di HP (Rapi & Tidak Menabrak Tombol Close) --}}
                    <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-slate-800 p-1 text-xs font-extrabold">
                        <button type="button" wire:click="$set('orderModalTab', 'items_status')"
                            class="py-2 px-3 rounded-lg cursor-pointer text-center transition-all {{ $orderModalTab === 'items_status' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' }}">
                            📦 Barang &amp; Edit Item
                        </button>
                        <button type="button" wire:click="$set('orderModalTab', 'payments')"
                            class="py-2 px-3 rounded-lg cursor-pointer text-center transition-all {{ $orderModalTab === 'payments' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' }}">
                            💳 Pembayaran ({{ $managingOrder->payments->count() }})
                        </button>
                    </div>
                </div>

                <div class="p-3.5 sm:p-6 overflow-y-auto flex-1 space-y-4 sm:space-y-5">
                    @if($orderModalTab === 'items_status')
                        {{-- ================================================= --}}
                        {{-- TAB MODAL 1: STATUS BARANG, EDIT ITEM & DISKON    --}}
                        {{-- ================================================= --}}

                        {{-- 1. Kontrol Status Penyerahan Barang (Terpisah dari Status Pembayaran!) --}}
                        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2.5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                <label class="text-xs font-extrabold text-slate-800 dark:text-white">
                                    1. Ubah Status Penyerahan Kitab (Bisa Diserahkan Walau Bayar Belakangan / Cicil)
                                </label>
                                <span class="text-[11px] font-bold {{ $managingOrder->stock_deducted ? 'text-emerald-600' : 'text-amber-600' }}">
                                    {{ $managingOrder->stock_deducted ? '✓ Stok Rak Sudah Terpotong' : '⏳ Stok Rak Belum Dipotong' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs font-bold">
                                <button type="button" wire:click="changeOrderStatus('pending_confirm')"
                                    class="py-2.5 px-2.5 rounded-xl border cursor-pointer transition-all {{ $managingOrder->order_status === 'pending_confirm' ? 'bg-amber-500 text-slate-950 border-amber-500 font-black' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}">
                                    ⏳ Konfirmasi
                                </button>
                                <button type="button" wire:click="changeOrderStatus('waiting_print')"
                                    class="py-2.5 px-2.5 rounded-xl border cursor-pointer transition-all {{ $managingOrder->order_status === 'waiting_print' ? 'bg-indigo-600 text-white border-indigo-600 font-black' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}">
                                    🖨️ Proses Cetak
                                </button>
                                <button type="button" wire:click="changeOrderStatus('ready_pickup')"
                                    class="py-2.5 px-2.5 rounded-xl border cursor-pointer transition-all {{ $managingOrder->order_status === 'ready_pickup' ? 'bg-blue-600 text-white border-blue-600 font-black' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}">
                                    📦 Siap Diambil
                                </button>
                                <button type="button" wire:click="changeOrderStatus('completed')"
                                    class="py-2.5 px-2.5 rounded-xl border cursor-pointer transition-all {{ $managingOrder->order_status === 'completed' ? 'bg-emerald-600 text-white border-emerald-600 font-black' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}">
                                    ✅ Sudah Diambil
                                </button>
                                <button type="button" wire:click="changeOrderStatus('cancelled')"
                                    class="col-span-2 sm:col-span-1 py-2.5 px-2.5 rounded-xl border cursor-pointer transition-all {{ $managingOrder->order_status === 'cancelled' ? 'bg-rose-600 text-white border-rose-600 font-black' : 'bg-white dark:bg-slate-900 border-rose-200 dark:border-rose-800 text-rose-600' }}">
                                    ❌ Batalkan
                                </button>
                            </div>
                        </div>

                        {{-- 2. Edit Daftar Kitab & Jumlah Eksemplar (Plus Tambah Kitab Baru) --}}
                        <div class="space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <label class="text-xs font-extrabold text-slate-800 dark:text-white">
                                    2. Edit Item &amp; Jumlah Kitab di Pesanan Ini ({{ count($editOrderItems) }} Judul)
                                </label>
                                <span class="text-[11px] text-slate-500">
                                    Ubah angka jika jumlah kitab yang diambil berbeda dari pesanan awal
                                </span>
                            </div>

                            {{-- Searchable Select2 Picker untuk Tambah Kitab Baru ke Pesanan --}}
                            <div x-data="{ editPickOpen: false }" @click.outside="editPickOpen = false" class="relative">
                                <input type="text"
                                    wire:model.live.debounce.200ms="orderEditPickerSearch"
                                    @focus="editPickOpen = true"
                                    @input="editPickOpen = true"
                                    placeholder="🔍 Ketik nama kitab atau SKU untuk menambahkan kitab tambahan ke pesanan ini..."
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-emerald-500/50 text-xs sm:text-sm outline-none focus:ring-2 focus:ring-emerald-500">

                                <div x-show="editPickOpen" x-cloak
                                    class="absolute z-40 mt-1 w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-h-52 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($orderEditPickerResults as $ePick)
                                        <button type="button"
                                            wire:click="addProductToEditOrder('{{ $ePick->id }}')"
                                            @click="editPickOpen = false"
                                            class="w-full px-4 py-2.5 text-left hover:bg-emerald-50 dark:hover:bg-emerald-950/40 flex items-center justify-between gap-2 cursor-pointer">
                                            <div>
                                                <span class="font-mono text-[10px] font-bold text-slate-500">[{{ $ePick->sku }}]</span>
                                                <span class="text-xs font-bold text-slate-800 dark:text-white ml-1">{{ $ePick->name }}</span>
                                            </div>
                                            <span class="text-xs font-bold text-emerald-600">
                                                Rp {{ number_format((float) $ePick->selling_price, 0, ',', '.') }} • Stok: {{ $ePick->stock }}
                                            </span>
                                        </button>
                                    @empty
                                        <div class="p-3 text-center text-xs text-slate-400">Kitab tidak ditemukan.</div>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Daftar Baris Item Kitab dengan Peringatan Real-Time jika Melebihi Stok --}}
                            <div class="space-y-2">
                                @foreach($editOrderItems as $eProdId => $eRow)
                                    @php
                                        $lineQty = max(1, (int) ($eRow['qty'] ?? 1));
                                        $lineSub = $lineQty * (float) ($eRow['unit_price'] ?? 0);
                                        $maxPhysicalForOrder = (int) ($eRow['max_available_for_order'] ?? ($eRow['current_stock'] ?? 0));
                                        $oldDeductedQty = (int) ($eRow['old_deducted_qty'] ?? 0);
                                        $itemDeficitNow = max(0, $lineQty - $maxPhysicalForOrder);
                                        $itemFromShelfNow = max(0, $lineQty - $itemDeficitNow);
                                    @endphp
                                    <div wire:key="edit-ord-item-{{ $eProdId }}"
                                        class="p-3 rounded-xl border transition-colors space-y-2.5 {{ $itemDeficitNow > 0 ? 'bg-amber-50/60 dark:bg-amber-950/25 border-amber-400 dark:border-amber-600' : 'bg-slate-50 dark:bg-slate-800/70 border-slate-200 dark:border-slate-700' }}">
                                        {{-- Baris Atas: SKU, Judul Kitab & Tombol Hapus di Pojok Kanan --}}
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 font-mono text-[10px] font-bold">{{ $eRow['sku'] }}</span>
                                                    <span class="font-extrabold text-xs sm:text-sm text-slate-800 dark:text-white leading-snug">{{ $eRow['name'] }}</span>
                                                </div>
                                                <div class="text-[11px] text-slate-500 mt-1">
                                                    Rp {{ number_format((float) $eRow['unit_price'], 0, ',', '.') }} / {{ $eRow['unit'] }}
                                                    • Sisa Stok Rak: <strong>{{ $eRow['current_stock'] }} {{ $eRow['unit'] }}</strong>
                                                    @if($oldDeductedQty > 0)
                                                        <span class="text-emerald-600 dark:text-emerald-400 font-semibold">
                                                            (+{{ $oldDeductedQty }} {{ $eRow['unit'] }} sudah disisihkan = Maks Fisik: <strong>{{ $maxPhysicalForOrder }} {{ $eRow['unit'] }}</strong>)
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <button type="button" wire:click="removeEditOrderItem('{{ $eProdId }}')"
                                                class="p-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500 hover:text-white text-rose-500 text-xs cursor-pointer flex-shrink-0"
                                                title="Hapus kitab ini dari pesanan">
                                                ✕
                                            </button>
                                        </div>

                                        {{-- Baris Bawah: Stepper Qty di Kiri & Subtotal di Kanan (Sangat Rapi di HP) --}}
                                        <div class="flex items-center justify-between gap-3 pt-1.5 border-t border-slate-200/70 dark:border-slate-700/70">
                                            <div class="inline-flex items-center rounded-xl border {{ $itemDeficitNow > 0 ? 'border-amber-500' : 'border-slate-300 dark:border-slate-700' }} bg-white dark:bg-slate-900 p-0.5">
                                                <button type="button" wire:click="decrementEditOrderItem('{{ $eProdId }}')"
                                                    class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center font-bold text-xs cursor-pointer">-</button>
                                                <input type="number" min="1" max="5000"
                                                    value="{{ $lineQty }}"
                                                    wire:change="updateEditOrderItemQty('{{ $eProdId }}', $event.target.value)"
                                                    class="no-spinners w-14 h-8 text-center bg-transparent text-xs sm:text-sm font-black text-slate-900 dark:text-white outline-none">
                                                <button type="button" wire:click="incrementEditOrderItem('{{ $eProdId }}')"
                                                    class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-xs cursor-pointer">+</button>
                                            </div>

                                            <div class="text-right">
                                                <span class="text-[10px] text-slate-400 block">Subtotal Item</span>
                                                <span class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white">
                                                    Rp {{ number_format($lineSub, 0, ',', '.') }}
                                                </span>
                                            </div>
                                        </div>

                                        {{-- Peringatan Real-Time pada Baris Kitab jika Qty Melebihi Stok Fisik --}}
                                        @if($itemDeficitNow > 0)
                                            <div class="px-3 py-1.5 rounded-lg bg-amber-500/15 border border-amber-500/30 text-[11px] font-bold text-amber-800 dark:text-amber-200 flex flex-wrap items-center justify-between gap-2">
                                                <span>
                                                    ⚠️ Jumlah ({{ $lineQty }} {{ $eRow['unit'] }}) melebihi stok fisik tersedia ({{ $maxPhysicalForOrder }} {{ $eRow['unit'] }})!
                                                </span>
                                                <span class="px-2 py-0.5 rounded bg-amber-500 text-slate-950 text-[10px] font-black">
                                                    {{ $itemFromShelfNow }} dari Rak + {{ $itemDeficitNow }} Masuk Pre-Order Cetak
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            {{-- Kotak Peringatan Ringkasan jika Ada Item yang Melebihi Stok Rak --}}
                            @if($totalSimulatedDeficit > 0)
                                <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border-2 border-amber-400 dark:border-amber-600 text-xs space-y-1">
                                    <div class="font-extrabold text-amber-900 dark:text-amber-200">
                                        ⚠️ Pemberitahuan Kekurangan Stok Fisik ({{ $deficitTitlesCount }} Judul • Kurang {{ number_format($totalSimulatedDeficit) }} Eks)
                                    </div>
                                    <p class="text-[11px] text-amber-800 dark:text-amber-300 leading-relaxed">
                                        Saat Anda menekan tombol <strong>Simpan Perubahan</strong>, stok rak akan diambil semaksimal yang tersedia dan selisih kekurangan <strong>{{ number_format($totalSimulatedDeficit) }} Eks</strong> akan otomatis dicatat ke dalam <strong>Antrean Cetak (Pre-Order)</strong>.
                                        @if(in_array($managingOrder->order_status, ['ready_pickup', 'completed'], true))
                                            <br><strong class="text-rose-600 dark:text-rose-400">Perhatian:</strong> Karena status pesanan saat ini adalah <em>"{{ $managingOrder->order_status === 'completed' ? 'Sudah Diambil' : 'Siap Diambil' }}"</em>, status barang akan otomatis disesuaikan ke <strong>"🖨️ Proses Cetak (Pre-Order)"</strong> sampai kekurangan kitab selesai dicetak.
                                        @endif
                                    </p>
                                </div>
                            @endif

                            {{-- Peringatan jika Revisi Item / Diskon Menyebabkan Kelebihan Bayar (Overpayment) --}}
                            @if($simulatedOverpayment > 0)
                                <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border-2 border-rose-400 dark:border-rose-600 text-xs space-y-1">
                                    <div class="font-extrabold text-rose-800 dark:text-rose-200">
                                        ⚠️ Deteksi Kelebihan Bayar / Kembalian: Rp {{ number_format($simulatedOverpayment, 0, ',', '.') }}
                                    </div>
                                    <p class="text-[11px] text-rose-700 dark:text-rose-300">
                                        Pemesan sudah membayar terverifikasi sebesar <strong>Rp {{ number_format($verifiedPaidSoFar, 0, ',', '.') }}</strong>, sedangkan total tagihan baru setelah perubahan ini adalah <strong>Rp {{ number_format($editCalculatedGrandTotal, 0, ',', '.') }}</strong>. Setelah menyimpan, Anda dapat menyesuaikan nominal pembayaran di tab <strong>💳 Pembayaran &amp; Cicilan</strong>.
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- 3. Input Potongan Diskon Manual, Data Pemesan & Jatuh Tempo --}}
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <div class="sm:col-span-7 space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold text-emerald-700 dark:text-emerald-400 mb-1">Potongan Diskon Manual (Rp)</label>
                                        <input type="number" min="0" wire:model.live.debounce.250ms="editOrderDiscountAmount"
                                            class="no-spinners w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border-2 border-emerald-500/60 text-xs sm:text-sm font-black">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Keterangan Diskon</label>
                                        <input type="text" wire:model="editOrderDiscountNote" placeholder="Misal: Potongan koordinator kamar"
                                            class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Pemesan *</label>
                                        <input type="text" wire:model="editOrderBuyerName"
                                            class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Asrama / Unit</label>
                                        <input type="text" wire:model="editOrderBuyerUnit"
                                            class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">No. WhatsApp Pemesan</label>
                                        <input type="text" wire:model="editOrderBuyerPhone" placeholder="0812xxxx..."
                                            class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Jatuh Tempo Piutang</label>
                                        <input type="date" wire:model="editOrderDueDate"
                                            class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                    </div>
                                </div>
                            </div>

                            <div class="sm:col-span-5 p-4 rounded-2xl bg-slate-900 text-white flex flex-col justify-between space-y-3 text-xs">
                                <div class="space-y-1.5">
                                    <div class="flex justify-between text-slate-400">
                                        <span>Subtotal Kitab Baru:</span>
                                        <span>Rp {{ number_format($editCalculatedSubtotal, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex justify-between text-emerald-400">
                                        <span>Potongan Diskon Manual:</span>
                                        <span>- Rp {{ number_format($editParsedDiscount, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm font-black pt-1.5 border-t border-slate-800">
                                        <span>Grand Total Tagihan:</span>
                                        <span class="text-emerald-400">Rp {{ number_format($editCalculatedGrandTotal, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <button type="button" wire:click="saveOrderItemsAndDiscount"
                                    class="w-full py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs sm:text-sm cursor-pointer">
                                    💾 Simpan Perubahan Item &amp; Diskon
                                </button>
                            </div>
                        </div>
                    @else
                        {{-- ================================================= --}}
                        {{-- TAB MODAL 2: PEMBAYARAN, CICILAN & KOREKSI BAYAR  --}}
                        {{-- ================================================= --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Total Tagihan Bersih</span>
                                <span class="text-lg font-black text-slate-900 dark:text-white">
                                    Rp {{ number_format((float) $managingOrder->grand_total, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-300 dark:border-emerald-800">
                                <span class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300 block">Sudah Dibayar (Terverifikasi)</span>
                                <span class="text-lg font-black text-emerald-700 dark:text-emerald-300">
                                    Rp {{ number_format((float) $managingOrder->paid_amount, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="p-3.5 rounded-2xl {{ $managingOrder->remaining_amount > 0 ? 'bg-rose-50/60 dark:bg-rose-950/30 border border-rose-300 dark:border-rose-800' : 'bg-emerald-50/60 border border-emerald-300' }}">
                                <span class="text-[10px] font-bold uppercase {{ $managingOrder->remaining_amount > 0 ? 'text-rose-600' : 'text-emerald-600' }} block">Sisa Tagihan / Piutang</span>
                                <span class="text-lg font-black {{ $managingOrder->remaining_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600' }}">
                                    Rp {{ number_format((float) $managingOrder->remaining_amount, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        @if($actualOverpayment > 0)
                            <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border-2 border-amber-400 text-xs">
                                <strong class="text-amber-900 dark:text-amber-200">⚠️ Terdapat Kelebihan Bayar (Kembalian): Rp {{ number_format($actualOverpayment, 0, ',', '.') }}</strong>
                                <p class="text-[11px] text-amber-800 dark:text-amber-300 mt-0.5">
                                    Total pembayaran terverifikasi melebihi total tagihan nota saat ini. Silakan klik tombol <strong>"✏️ Koreksi"</strong> pada salah satu riwayat pembayaran di bawah untuk menyesuaikan nominal setelah uang kembalian diserahkan.
                                </p>
                            </div>
                        @endif

                        {{-- Form Catat Pembayaran / Cicilan Baru oleh Admin --}}
                        @if($managingOrder->order_status !== 'cancelled' && (float) $managingOrder->remaining_amount > 0)
                            <div class="p-4 rounded-2xl bg-emerald-50/40 dark:bg-emerald-950/20 border-2 border-emerald-500/40 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-800 dark:text-white">
                                        💵 Catat Pembayaran Tunai / Cicilan / Pelunasan Baru
                                    </h4>
                                    <button type="button" wire:click="fillFullRemainingPayment"
                                        class="px-3 py-1 rounded-lg bg-emerald-600/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-extrabold cursor-pointer self-start sm:self-auto">
                                        ⚡ Isi Nominal Pelunasan Penuh (Rp {{ number_format((float) $managingOrder->remaining_amount, 0, ',', '.') }})
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                    <div class="sm:col-span-4">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Nominal Bayar (Rp) *</label>
                                        <input type="number" min="1" wire:model="adminPayAmount"
                                            class="no-spinners w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border-2 border-emerald-500 text-sm font-black">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Metode Pembayaran</label>
                                        <select wire:model="adminPayMethod"
                                            class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                            <option value="cash">💵 Tunai (Cash)</option>
                                            <option value="qris">📱 QRIS Koperasi</option>
                                            <option value="transfer">🏦 Transfer Bank</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal</label>
                                        <input type="date" wire:model="adminPayDate"
                                            class="w-full px-2.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <button type="button" wire:click="recordAdminPayment"
                                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                                            + Simpan Pembayaran
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <input type="text" wire:model="adminPayNotes"
                                        placeholder="Catatan pembayaran (Misal: Cicilan ke-1 diserahkan oleh ketua kamar...)"
                                        class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs">
                                </div>
                            </div>
                        @endif

                        {{-- Kotak Konfirmasi Hapus Pembayaran Salah Catat --}}
                        @if($deletingPaymentId)
                            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border-2 border-rose-500 space-y-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center font-bold flex-shrink-0">🗑️</div>
                                    <div>
                                        <h5 class="text-xs sm:text-sm font-extrabold text-rose-900 dark:text-rose-200">
                                            Hapus / Batalkan Pembayaran Salah Catat #{{ $deletingPaymentNo }}?
                                        </h5>
                                        <p class="text-xs text-rose-700 dark:text-rose-300 mt-0.5">
                                            Nominal sebesar <strong>Rp {{ number_format($deletingPaymentAmount, 0, ',', '.') }}</strong> akan dihapus dari riwayat pembayaran dan sisa hutang pesanan akan otomatis dihitung ulang.
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" wire:click="cancelDeletePayment"
                                        class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="button" wire:click="deleteMistakenPayment"
                                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold cursor-pointer">
                                        Ya, Hapus Pembayaran Salah Catat
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- Riwayat Pembayaran, Verifikasi Bukti Transfer & Koreksi Salah Catat --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                                    🧾 Riwayat Cicilan &amp; Bukti Pembayaran Masuk ({{ $managingOrder->payments->count() }})
                                </h4>
                                <span class="text-[11px] text-slate-400">Klik "✏️ Koreksi" jika ada salah input nominal/metode</span>
                            </div>

                            @forelse($managingOrder->payments->sortByDesc('created_at') as $pay)
                                <div wire:key="ord-pay-{{ $pay->id }}"
                                    class="p-3.5 rounded-2xl border space-y-3 {{ $pay->status === 'pending_verification' ? 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-400' : ($pay->status === 'verified' ? 'bg-slate-50 dark:bg-slate-800/60 border-slate-200 dark:border-slate-700' : 'bg-rose-50/40 dark:bg-rose-950/20 border-rose-200 opacity-75') }}">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex items-start gap-3">
                                            @if($pay->proof_path)
                                                <a href="{{ asset('storage/' . $pay->proof_path) }}" target="_blank"
                                                    class="w-14 h-14 rounded-xl overflow-hidden border border-slate-300 dark:border-slate-700 flex-shrink-0 block relative group"
                                                    title="Klik untuk memperbesar foto bukti bayar">
                                                    <img src="{{ asset('storage/' . $pay->proof_path) }}" alt="Bukti Bayar" class="w-full h-full object-cover">
                                                    <span class="absolute inset-0 bg-slate-950/50 text-white text-[9px] font-bold flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                                        Lihat
                                                    </span>
                                                </a>
                                            @endif

                                            <div>
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="font-mono text-xs font-bold text-slate-800 dark:text-white">{{ $pay->payment_no }}</span>
                                                    <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 text-[10px] font-extrabold uppercase">{{ $pay->payment_method }}</span>
                                                    @if($pay->status === 'pending_verification')
                                                        <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-black">⏳ Menunggu Verifikasi Admin</span>
                                                    @elseif($pay->status === 'verified')
                                                        <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">✓ Terverifikasi</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold">✕ Ditolak</span>
                                                    @endif
                                                </div>
                                                <div class="text-sm font-black text-emerald-700 dark:text-emerald-400 mt-0.5">
                                                    Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}
                                                </div>
                                                <div class="text-[11px] text-slate-500">
                                                    Tanggal: {{ $pay->payment_date ? $pay->payment_date->format('d/m/Y') : '-' }}
                                                    @if($pay->notes)
                                                        • "{{ $pay->notes }}"
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Tombol Aksi Verifikasi & Koreksi / Hapus Salah Catat --}}
                                        <div class="flex flex-wrap items-center gap-1.5 self-end sm:self-center">
                                            @if($pay->status === 'pending_verification')
                                                <button type="button" wire:click="verifyBuyerPayment('{{ $pay->id }}')"
                                                    class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold cursor-pointer">
                                                    ✅ Terima
                                                </button>
                                                <button type="button" wire:click="rejectBuyerPayment('{{ $pay->id }}')"
                                                    class="px-2.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold cursor-pointer">
                                                    ❌ Tolak
                                                </button>
                                            @endif

                                            <button type="button" wire:click="startEditPayment('{{ $pay->id }}')"
                                                class="px-2.5 py-1.5 rounded-xl bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer"
                                                title="Koreksi nominal, metode, tanggal, atau status pembayaran ini">
                                                ✏️ Koreksi
                                            </button>

                                            <button type="button" wire:click="confirmDeletePayment('{{ $pay->id }}')"
                                                class="px-2.5 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-600 hover:text-white text-rose-600 text-xs font-bold cursor-pointer"
                                                title="Hapus pembayaran yang salah catat">
                                                🗑️ Hapus
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Form Inline Koreksi Pembayaran Salah Catat --}}
                                    @if($editingPaymentId === $pay->id)
                                        <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border-2 border-amber-500 space-y-3">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-extrabold text-amber-700 dark:text-amber-400">
                                                    ✏️ Koreksi Data Pembayaran #{{ $pay->payment_no }}
                                                </span>
                                                <button type="button" wire:click="cancelEditPayment"
                                                    class="text-xs text-slate-400 hover:text-slate-600 font-bold cursor-pointer">
                                                    ✕ Tutup
                                                </button>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Nominal Benar (Rp) *</label>
                                                    <input type="number" min="1" wire:model="editPayAmount"
                                                        class="no-spinners w-full px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-amber-500 text-xs font-black">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Metode Bayar</label>
                                                    <select wire:model="editPayMethod"
                                                        class="w-full px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                                        <option value="cash">💵 Tunai</option>
                                                        <option value="qris">📱 QRIS</option>
                                                        <option value="transfer">🏦 Transfer</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Tanggal Bayar</label>
                                                    <input type="date" wire:model="editPayDate"
                                                        class="w-full px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Status Verifikasi</label>
                                                    <select wire:model="editPayStatus"
                                                        class="w-full px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                                        <option value="verified">✓ Terverifikasi (Sah)</option>
                                                        <option value="pending_verification">⏳ Menunggu Cek</option>
                                                        <option value="rejected">✕ Ditolak / Batal</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                                <input type="text" wire:model="editPayNotes"
                                                    placeholder="Catatan koreksi pembayaran..."
                                                    class="flex-1 px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                                <div class="flex items-center justify-end gap-2">
                                                    <button type="button" wire:click="cancelEditPayment"
                                                        class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 cursor-pointer">
                                                        Batal
                                                    </button>
                                                    <button type="button" wire:click="saveEditedPayment"
                                                        class="px-4 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold cursor-pointer">
                                                        💾 Simpan Koreksi
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="p-6 rounded-2xl border-2 border-dashed border-slate-200 dark:border-slate-800 text-center text-xs text-slate-400">
                                    Belum ada riwayat pembayaran atau cicilan untuk pesanan ini.
                                </div>
                            @endforelse
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
