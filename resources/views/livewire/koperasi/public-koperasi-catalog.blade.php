<div class="min-h-screen pb-32 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased">
    <style>
        /* Hilangkan panah spinner bawaan browser pada input number */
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
    {{-- OFFICIAL STOREFRONT HEADER                                        --}}
    {{-- ================================================================= --}}
    <section class="relative overflow-hidden bg-slate-950 text-white border-b border-slate-800/80">
        {{-- Subtle architectural grid & radial glow --}}
        <div class="absolute inset-0 opacity-[0.04] pointer-events-none" style="background-image: radial-gradient(#10b981 1px, transparent 1px); background-size: 24px 24px;"></div>
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 sm:py-10 relative z-10">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                {{-- Store Identity --}}
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-[11px] font-bold tracking-wide uppercase">
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span>Official Bookstore</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-400 font-medium">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>{{ $settings['pickup_location'] ?? 'Kantor Koperasi Kitab' }}</span>
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-white">
                        {{ $settings['koperasi_name'] ?? 'Koperasi Kitab Pondok Pesantren Al-Fithroh' }}
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-400 max-w-2xl leading-relaxed">
                        Katalog resmi kitab bahan ajar madrasah diniyah &amp; kajian pesantren. Tersedia layanan pembelian langsung maupun pemesanan cetak kolektif (Pre-Order).
                    </p>
                </div>

                {{-- Storefront Actions (Account & Cart) --}}
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @auth
                        <div class="flex items-center gap-3 px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-800">
                            <div class="w-8 h-8 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] text-slate-400 uppercase tracking-wider block leading-none">Akun Pemesan</span>
                                <strong class="text-xs text-white font-bold truncate block mt-0.5">{{ auth()->user()->name }}</strong>
                            </div>
                        </div>
                    @else
                        <button type="button" wire:click="goToLoginForCheckout"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 hover:text-white text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span>Masuk Akun Elvith</span>
                        </button>
                    @endauth

                    <button type="button" wire:click="openCartDrawer(1)"
                        class="inline-flex items-center justify-center gap-3 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-emerald-600/20 transition-all cursor-pointer">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <span>Keranjang</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-950/30 text-white text-xs font-extrabold">
                            {{ $cartTotalTitles }} ({{ $cartTotalEks }})
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 pt-6 space-y-6">
        {{-- ============================================================= --}}
        {{-- NAVIGATION BAR: KATALOG vs PESANAN SAYA                       --}}
        {{-- ============================================================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
            <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
                <button type="button" wire:click="switchTab('catalog')"
                    class="inline-flex items-center justify-center sm:justify-start gap-1.5 sm:gap-2 px-3 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'catalog' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-950 shadow-xs' : 'bg-white sm:bg-transparent dark:bg-slate-900 sm:dark:bg-transparent border sm:border-0 border-slate-200/80 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200/60 dark:hover:bg-slate-800/60' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span class="truncate">Katalog Kitab</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] sm:text-[11px] font-extrabold {{ $activeTab === 'catalog' ? 'bg-white/20 text-white dark:bg-slate-900/15 dark:text-slate-900' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                        {{ $totalActiveCatalog }}
                    </span>
                </button>

                <button type="button" wire:click="switchTab('my_orders')"
                    class="inline-flex items-center justify-center sm:justify-start gap-1.5 sm:gap-2 px-3 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer {{ $activeTab === 'my_orders' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-950 shadow-xs' : 'bg-white sm:bg-transparent dark:bg-slate-900 sm:dark:bg-transparent border sm:border-0 border-slate-200/80 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200/60 dark:hover:bg-slate-800/60' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span class="truncate">Pesanan Saya</span>
                    @auth
                        @if(($myTotalOrdersCount ?? count($myOrders)) > 0)
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] sm:text-[11px] font-extrabold {{ $activeTab === 'my_orders' ? 'bg-white/20 text-white dark:bg-slate-900/15 dark:text-slate-900' : ($myUnpaidTotal > 0 ? 'bg-amber-500/20 text-amber-600 dark:text-amber-400' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400') }}">
                                {{ $myTotalOrdersCount ?? count($myOrders) }}
                            </span>
                        @endif
                    @endauth
                </button>
            </div>

            @if($activeTab === 'catalog')
                <div class="flex items-center justify-between sm:justify-end gap-2">
                    <span class="text-xs text-slate-400 hidden sm:inline">Tampilan:</span>
                    <div class="inline-flex items-center bg-white dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800">
                        <button type="button" wire:click="$set('viewMode', 'grid')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ $viewMode === 'grid' ? 'bg-slate-900 text-white dark:bg-slate-800 dark:text-emerald-400 shadow-2xs' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}"
                            title="Tampilan Grid">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                            <span>Grid</span>
                        </button>
                        <button type="button" wire:click="$set('viewMode', 'list')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ $viewMode === 'list' ? 'bg-slate-900 text-white dark:bg-slate-800 dark:text-emerald-400 shadow-2xs' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}"
                            title="Tampilan List">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                            <span>List</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>

        {{-- ============================================================= --}}
        {{-- TAB 1: ETALASE KATALOG KITAB                                  --}}
        {{-- ============================================================= --}}
        @if($activeTab === 'catalog')
            {{-- Search & Multi-Select Category Filter Bar --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-3.5 sm:p-4 shadow-2xs space-y-3">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 sm:gap-3">
                    {{-- Search Input (5 Cols) --}}
                    <div class="lg:col-span-5 relative">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" wire:model.live.debounce.300ms="search"
                            placeholder="Cari judul kitab, muallif, atau SKU..."
                            class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/80 text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition-all">
                        @if($search !== '')
                            <button type="button" wire:click="$set('search', '')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        @endif
                    </div>

                    {{-- Multi-Select Category Dropdown (3 Cols) --}}
                    <div class="lg:col-span-3 relative" x-data="{ catOpen: false, catQuery: '' }" @click.outside="catOpen = false">
                        <button type="button" @click="catOpen = !catOpen"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border {{ count($selectedCategories) > 0 ? 'border-emerald-500 ring-1 ring-emerald-500/30' : 'border-slate-200 dark:border-slate-700/80' }} text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 flex items-center justify-between gap-2 cursor-pointer">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                                </svg>
                                <span class="truncate">
                                    @if(count($selectedCategories) === 0)
                                        Semua Bidang Ilmu ({{ count($categories) }})
                                    @elseif(count($selectedCategories) === 1)
                                        {{ $selectedCategories[0] }}
                                    @else
                                        {{ count($selectedCategories) }} Bidang Ilmu Dipilih
                                    @endif
                                </span>
                            </div>
                            <svg class="w-4 h-4 text-slate-400 transition-transform duration-200 flex-shrink-0" :class="catOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        {{-- Dropdown Panel Multi-Select --}}
                        <div x-show="catOpen" x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="absolute left-0 right-0 sm:w-72 mt-1.5 z-40 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
                            <div class="p-2.5 border-b border-slate-100 dark:border-slate-800 flex items-center gap-2">
                                <input type="text" x-model="catQuery" placeholder="Cari bidang ilmu..."
                                    class="w-full px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs outline-none focus:border-emerald-500">
                                @if(count($selectedCategories) > 0)
                                    <button type="button" wire:click="clearSelectedCategories"
                                        class="px-2 py-1 rounded-lg bg-rose-500/10 text-rose-500 text-[11px] font-bold whitespace-nowrap cursor-pointer">
                                        Reset
                                    </button>
                                @endif
                            </div>

                            <div class="max-h-60 overflow-y-auto p-1.5 space-y-0.5">
                                @foreach($categories as $cat)
                                    @php
                                        $isCatChecked = in_array($cat, $selectedCategories, true);
                                    @endphp
                                    <button type="button"
                                        x-show="!catQuery || '{{ strtolower(addslashes($cat)) }}'.includes(catQuery.toLowerCase())"
                                        wire:click="toggleCategorySelection('{{ addslashes($cat) }}')"
                                        class="w-full px-3 py-2 rounded-xl text-left text-xs font-semibold flex items-center justify-between gap-2 transition-colors cursor-pointer {{ $isCatChecked ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/70' }}">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-4 h-4 rounded border flex items-center justify-center flex-shrink-0 {{ $isCatChecked ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 dark:border-slate-600' }}">
                                                @if($isCatChecked)
                                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                @endif
                                            </span>
                                            <span class="truncate">{{ $cat }}</span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Availability & Per-Page Selectors (4 Cols) --}}
                    <div class="lg:col-span-4 grid grid-cols-2 gap-2.5">
                        <select wire:model.live="availabilityFilter"
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/80 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 outline-none focus:border-emerald-500">
                            <option value="all">Semua Stok</option>
                            <option value="ready">Stok Tersedia</option>
                            <option value="preorder">Pre-Order Cetak</option>
                        </select>

                        <select wire:model.live="perPage"
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/80 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 outline-none focus:border-emerald-500">
                            <option value="8">8 / Hal</option>
                            <option value="12">12 / Hal</option>
                            <option value="24">24 / Hal</option>
                            <option value="48">48 / Hal</option>
                        </select>
                    </div>
                </div>

                {{-- Selected Category Chips (Only shown when at least 1 category is selected) --}}
                @if(count($selectedCategories) > 0)
                    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800/80">
                        <span class="text-[11px] font-semibold text-slate-400 mr-1">Filter Aktif:</span>
                        @foreach($selectedCategories as $selCat)
                            <span class="inline-flex items-center gap-1.5 pl-2.5 pr-1.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25 text-xs font-semibold">
                                <span>{{ $selCat }}</span>
                                <button type="button" wire:click="toggleCategorySelection('{{ addslashes($selCat) }}')"
                                    class="p-0.5 rounded hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </span>
                        @endforeach
                        <button type="button" wire:click="clearSelectedCategories"
                            class="text-xs text-slate-400 hover:text-rose-500 font-semibold ml-1 cursor-pointer">
                            Hapus Semua
                        </button>
                    </div>
                @endif
            </div>

            {{-- ========================================================= --}}
            {{-- MODE 1: MARKETPLACE PRODUCT GRID (2 COL MOBILE, 4 DESKTOP)--}}
            {{-- ========================================================= --}}
            @if($viewMode === 'grid')
                <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3.5 sm:gap-5">
                    @forelse($products as $kitab)
                        @php
                            $photos = $kitab->all_photos;
                            $photoCount = count($photos);
                            $inCartQty = (int) ($cart[$kitab->id] ?? 0);
                            $deficitInCart = max(0, $inCartQty - max(0, (int) $kitab->stock));
                        @endphp
                        <div wire:key="pub-grid-{{ $kitab->id }}"
                            class="group bg-white dark:bg-slate-900 rounded-2xl border {{ $inCartQty > 0 ? 'border-emerald-500 ring-2 ring-emerald-500/15' : 'border-slate-200/80 dark:border-slate-800/90 hover:border-slate-300 dark:hover:border-slate-700' }} overflow-hidden flex flex-col justify-between transition-all duration-200 hover:shadow-lg hover:shadow-slate-900/5 dark:hover:shadow-black/30">
                            <div>
                                {{-- Book Cover Frame (3:4 Portrait Aspect Ratio) --}}
                                <div wire:click="openDetailModal('{{ $kitab->id }}')"
                                    class="relative aspect-[4/5] bg-slate-100 dark:bg-slate-800/60 flex items-center justify-center overflow-hidden cursor-pointer border-b border-slate-100 dark:border-slate-800/80">
                                    @if($photoCount > 0)
                                        <img src="{{ asset('storage/' . $photos[0]) }}" alt="{{ $kitab->name }}"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    @else
                                        {{-- Architectural Classic Book Cover Placeholder (No Emojis) --}}
                                        <div class="w-full h-full p-4 sm:p-5 flex flex-col justify-between bg-gradient-to-b from-slate-100 to-slate-200/70 dark:from-slate-800/90 dark:to-slate-900 text-center relative">
                                            <div class="inset-3 sm:inset-4 border border-slate-300/80 dark:border-slate-700/80 rounded-lg flex flex-col justify-between p-3 h-full">
                                                <span class="text-[9px] font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400 truncate">
                                                    {{ $kitab->category }}
                                                </span>
                                                <div class="my-auto space-y-1.5">
                                                    <svg class="w-7 h-7 mx-auto text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                                    </svg>
                                                    <p class="text-[11px] sm:text-xs font-serif-display font-bold text-slate-700 dark:text-slate-200 line-clamp-3 leading-snug">
                                                        {{ $kitab->name }}
                                                    </p>
                                                </div>
                                                <span class="text-[9px] font-mono text-slate-400 dark:text-slate-500">
                                                    {{ $kitab->sku }}
                                                </span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Top-Left SKU Badge --}}
                                    <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-md bg-slate-950/75 backdrop-blur-xs text-white text-[10px] font-mono font-semibold tracking-tight">
                                        {{ $kitab->sku }}
                                    </span>

                                    {{-- Top-Right Clean Availability Dot Pill --}}
                                    @if($kitab->isOutOfStock())
                                        <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-900/85 backdrop-blur-xs text-amber-300 border border-amber-400/30 text-[10px] font-bold shadow-xs">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                            <span>Pre-Order</span>
                                        </span>
                                    @elseif($kitab->isLowStock())
                                        <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-500/95 text-slate-950 text-[10px] font-extrabold shadow-xs">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-950"></span>
                                            <span>Sisa {{ $kitab->stock }}</span>
                                        </span>
                                    @else
                                        <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/90 dark:bg-slate-900/90 backdrop-blur-xs text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 text-[10px] font-bold shadow-xs">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Stok {{ $kitab->stock }}</span>
                                        </span>
                                    @endif

                                    {{-- Multi-Photo Indicator --}}
                                    @if($photoCount > 1)
                                        <span class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-950/75 backdrop-blur-xs text-white text-[10px] font-semibold">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>{{ $photoCount }}</span>
                                        </span>
                                    @endif
                                </div>

                                {{-- Product Metadata --}}
                                <div class="p-3.5 sm:p-4 space-y-1.5">
                                    <div class="text-[10px] sm:text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider truncate">
                                        {{ $kitab->category }}
                                    </div>

                                    <h3 wire:click="openDetailModal('{{ $kitab->id }}')"
                                        class="font-bold text-slate-900 dark:text-white text-xs sm:text-sm line-clamp-2 leading-snug cursor-pointer group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                                        {{ $kitab->name }}
                                    </h3>

                                    @if($kitab->author)
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                            {{ $kitab->author }}
                                        </p>
                                    @endif

                                    @if($kitab->description)
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 line-clamp-2 leading-relaxed pt-0.5 hidden sm:block">
                                            {{ $kitab->description }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            {{-- Price & Cart Control Footer --}}
                            <div class="px-3.5 pb-3.5 sm:px-4 sm:pb-4 pt-2 border-t border-slate-100 dark:border-slate-800/80 space-y-2.5">
                                <div class="flex items-baseline justify-between">
                                    <span class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900 dark:text-white">
                                        Rp {{ number_format((float) $kitab->selling_price, 0, ',', '.') }}
                                    </span>
                                    <span class="text-[10px] font-medium text-slate-400">/ {{ $kitab->unit }}</span>
                                </div>

                                @if($inCartQty > 0)
                                    <div class="space-y-1">
                                        <div class="flex items-center rounded-xl border border-emerald-500 bg-emerald-50/40 dark:bg-emerald-950/30 p-0.5">
                                            <button type="button" wire:click="decrementCartQty('{{ $kitab->id }}')"
                                                class="w-8 h-8 rounded-lg hover:bg-white dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center transition-colors cursor-pointer"
                                                title="Kurangi">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                                                </svg>
                                            </button>
                                            <input type="number" min="0" max="5000"
                                                value="{{ $inCartQty }}"
                                                wire:change="updateCartQty('{{ $kitab->id }}', $event.target.value)"
                                                class="no-spinners flex-1 min-w-0 h-8 bg-transparent text-center text-xs sm:text-sm font-extrabold text-emerald-700 dark:text-emerald-300 outline-none"
                                                title="Ketik jumlah eksemplar">
                                            <button type="button" wire:click="incrementCartQty('{{ $kitab->id }}')"
                                                class="w-8 h-8 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white flex items-center justify-center transition-colors cursor-pointer"
                                                title="Tambah">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                                </svg>
                                            </button>
                                        </div>
                                        @if($deficitInCart > 0)
                                            <div class="flex items-center justify-center gap-1 text-[10px] font-semibold text-amber-600 dark:text-amber-400">
                                                <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                <span>{{ $deficitInCart }} {{ $kitab->unit }} Pre-Order</span>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <button type="button" wire:click="addToCart('{{ $kitab->id }}', 1)"
                                        class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-emerald-600 dark:bg-slate-800 dark:hover:bg-emerald-600 text-white text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>Tambah Keranjang</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full bg-white dark:bg-slate-900 rounded-2xl p-12 text-center border border-slate-200 dark:border-slate-800 space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                            </div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-white">Produk Tidak Ditemukan</h3>
                            <p class="text-xs text-slate-500 max-w-xs mx-auto">Coba gunakan kata kunci pencarian lain atau pilih kategori bidang ilmu yang berbeda.</p>
                        </div>
                    @endforelse
                </div>
            @else
                {{-- ========================================================= --}}
                {{-- MODE 2: LIST VIEW (COMPACT CATALOG ORDER SHEET)           --}}
                {{-- ========================================================= --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800/80 overflow-hidden shadow-2xs">
                    @forelse($products as $kitab)
                        @php
                            $photos = $kitab->all_photos;
                            $photoCount = count($photos);
                            $inCartQty = (int) ($cart[$kitab->id] ?? 0);
                            $deficitInCart = max(0, $inCartQty - max(0, (int) $kitab->stock));
                        @endphp
                        <div wire:key="pub-list-{{ $kitab->id }}"
                            class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors {{ $inCartQty > 0 ? 'bg-emerald-50/30 dark:bg-emerald-950/15' : '' }}">
                            <div class="flex items-start gap-4 min-w-0">
                                <div wire:click="openDetailModal('{{ $kitab->id }}')"
                                    class="w-14 h-20 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 overflow-hidden flex-shrink-0 flex items-center justify-center cursor-pointer">
                                    @if($photoCount > 0)
                                        <img src="{{ asset('storage/' . $photos[0]) }}" alt="{{ $kitab->name }}" class="w-full h-full object-cover">
                                    @else
                                        <svg class="w-6 h-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                        </svg>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono text-[10px] font-semibold text-slate-600 dark:text-slate-300">{{ $kitab->sku }}</span>
                                        <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">{{ $kitab->category }}</span>
                                        @if($kitab->isOutOfStock())
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                <span>Pre-Order Cetak</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Tersedia: {{ $kitab->stock }} {{ $kitab->unit }}</span>
                                            </span>
                                        @endif
                                    </div>

                                    <h3 wire:click="openDetailModal('{{ $kitab->id }}')"
                                        class="font-bold text-slate-900 dark:text-white text-sm sm:text-base cursor-pointer hover:text-emerald-600 transition-colors">
                                        {{ $kitab->name }}
                                    </h3>

                                    @if($kitab->author)
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $kitab->author }}</p>
                                    @endif

                                    @if($kitab->description)
                                        <p class="text-xs text-slate-400 dark:text-slate-500 line-clamp-1">{{ $kitab->description }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-5 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100 dark:border-slate-800 flex-shrink-0">
                                <div class="sm:text-right">
                                    <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Harga</span>
                                    <span class="text-base font-extrabold text-slate-900 dark:text-white">
                                        Rp {{ number_format((float) $kitab->selling_price, 0, ',', '.') }}
                                    </span>
                                </div>

                                <div class="w-36">
                                    @if($inCartQty > 0)
                                        <div class="flex items-center rounded-xl border border-emerald-500 bg-emerald-50/40 dark:bg-emerald-950/30 p-0.5">
                                            <button type="button" wire:click="decrementCartQty('{{ $kitab->id }}')"
                                                class="w-8 h-8 rounded-lg hover:bg-white dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                                            </button>
                                            <input type="number" min="0" max="5000"
                                                value="{{ $inCartQty }}"
                                                wire:change="updateCartQty('{{ $kitab->id }}', $event.target.value)"
                                                class="no-spinners flex-1 min-w-0 h-8 bg-transparent text-center text-xs sm:text-sm font-extrabold text-emerald-700 dark:text-emerald-300 outline-none">
                                            <button type="button" wire:click="incrementCartQty('{{ $kitab->id }}')"
                                                class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                            </button>
                                        </div>
                                        @if($deficitInCart > 0)
                                            <span class="block text-[10px] font-semibold text-amber-600 text-center mt-0.5">
                                                {{ $deficitInCart }} {{ $kitab->unit }} Pre-Order
                                            </span>
                                        @endif
                                    @else
                                        <button type="button" wire:click="addToCart('{{ $kitab->id }}', 1)"
                                            class="w-full py-2.5 px-3 rounded-xl bg-slate-900 hover:bg-emerald-600 dark:bg-slate-800 dark:hover:bg-emerald-600 text-white text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                            <span>Tambah</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-10 text-center text-sm text-slate-500">Tidak ada produk yang ditemukan.</div>
                    @endforelse
                </div>
            @endif

            {{-- Pagination Bar --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    @if($products->total() > 0)
                        Menampilkan <strong class="text-slate-900 dark:text-white">{{ $products->firstItem() }}–{{ $products->lastItem() }}</strong>
                        dari <strong class="text-slate-900 dark:text-white">{{ $products->total() }}</strong> produk
                    @else
                        0 produk ditampilkan
                    @endif
                </div>
                @if($products->hasPages())
                    <div>
                        {{ $products->links(data: ['scrollTo' => false]) }}
                    </div>
                @endif
            </div>
        @endif

        {{-- ============================================================= --}}
        {{-- TAB 2: PESANAN & TAGIHAN SAYA                                 --}}
        {{-- ============================================================= --}}
        @if($activeTab === 'my_orders')
            <div class="space-y-4 sm:space-y-5">
                {{-- Summary Metrics (Mobile Bento 2+1 Grid, Desktop 3 Cols) --}}
                <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    {{-- Card 1: Total Transaksi & Status Aktif --}}
                    <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pesanan</span>
                            <span class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2">
                            <div class="flex items-baseline gap-2">
                                <span class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">{{ $myTotalOrdersCount }}</span>
                                <span class="text-[11px] sm:text-xs font-semibold text-emerald-600 dark:text-emerald-400">{{ $myActiveOrdersCount }} aktif</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10px] sm:text-[11px] text-slate-500">
                                @if(($myOrderStats['ready_pickup'] ?? 0) > 0)
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-blue-500/10 text-blue-600 dark:text-blue-400 font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        {{ $myOrderStats['ready_pickup'] }} Siap Diambil
                                    </span>
                                @else
                                    <span>{{ $myOrderStats['completed'] ?? 0 }} selesai</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Card 2: Sisa Tagihan / Cicilan --}}
                    <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border {{ $myUnpaidTotal > 0 ? 'border-amber-400/70 dark:border-amber-500/40 bg-amber-50/20 dark:bg-amber-950/10' : 'border-slate-200/80 dark:border-slate-800' }} flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400">Sisa Tagihan</span>
                            <span class="w-7 h-7 rounded-lg {{ $myUnpaidTotal > 0 ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' : 'bg-emerald-500/10 text-emerald-600' }} flex items-center justify-center flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2">
                            <span class="text-base sm:text-2xl font-black block truncate {{ $myUnpaidTotal > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                Rp {{ number_format($myUnpaidTotal, 0, ',', '.') }}
                            </span>
                            <span class="text-[10px] sm:text-[11px] text-slate-500 block mt-1 truncate">
                                Terbayar: <strong class="text-slate-700 dark:text-slate-300">Rp {{ number_format($myPaidTotal ?? 0, 0, ',', '.') }}</strong>
                            </span>
                        </div>
                    </div>

                    {{-- Card 3: Rekening Pembayaran & Copy Button + QRIS Preview --}}
                    <div x-data="{ copied: false }"
                        class="col-span-2 lg:col-span-1 bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 flex flex-col justify-between gap-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Rekening &amp; QRIS Koperasi</span>
                                <p class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white mt-1 truncate">
                                    {{ $settings['bank_name'] ?: 'Transfer Bank' }} •
                                    <span class="font-mono text-emerald-600 dark:text-emerald-400">{{ $settings['bank_account_number'] ?: '-' }}</span>
                                </p>
                                <p class="text-[11px] text-slate-500 truncate">a.n. {{ $settings['bank_account_holder'] ?? 'Koperasi Pondok' }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            @if(!empty($settings['bank_account_number']))
                                <button type="button"
                                    @click="navigator.clipboard.writeText('{{ $settings['bank_account_number'] }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-bold transition-colors cursor-pointer">
                                    <svg x-show="!copied" class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                    <svg x-show="copied" x-cloak class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span x-text="copied ? 'Tersalin!' : 'Salin No. Rek'"></span>
                                </button>
                            @endif

                            @if(!empty($settings['qris_image_path']))
                                <button type="button" wire:click="$set('showQrisPreviewModal', true)"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 text-[11px] font-bold transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                                    </svg>
                                    <span>Lihat QRIS</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- SMART FILTER & SEARCH BAR FOR MY ORDERS                   --}}
                {{-- ========================================================= --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-3.5 sm:p-4 shadow-2xs space-y-3">
                    {{-- Quick Status Filter Pills (Horizontal Scroll on Mobile) --}}
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 -mx-1 px-1 no-scrollbar">
                        @php
                            $statusTabs = [
                                ['key' => 'all',           'label' => 'Semua',            'count' => $myOrderStats['all'] ?? 0,           'badge' => 'bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300'],
                                ['key' => 'unpaid_active', 'label' => 'Perlu Dibayar',    'count' => $myOrderStats['unpaid_active'] ?? 0, 'badge' => 'bg-amber-500/20 text-amber-700 dark:text-amber-300'],
                                ['key' => 'processing',    'label' => 'Diproses / Cetak', 'count' => $myOrderStats['processing'] ?? 0,    'badge' => 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300'],
                                ['key' => 'ready_pickup',  'label' => 'Siap Diambil',     'count' => $myOrderStats['ready_pickup'] ?? 0,  'badge' => 'bg-blue-500/15 text-blue-700 dark:text-blue-300'],
                                ['key' => 'completed',     'label' => 'Selesai',          'count' => $myOrderStats['completed'] ?? 0,     'badge' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'],
                                ['key' => 'cancelled',     'label' => 'Dibatalkan',       'count' => $myOrderStats['cancelled'] ?? 0,     'badge' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400'],
                            ];
                        @endphp
                        @foreach($statusTabs as $stTab)
                            @php
                                $isStActive = $myOrderStatusFilter === $stTab['key'];
                            @endphp
                            <button type="button" wire:click="$set('myOrderStatusFilter', '{{ $stTab['key'] }}')"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 {{ $isStActive ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-950 shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700/70' }}">
                                <span>{{ $stTab['label'] }}</span>
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold {{ $isStActive ? 'bg-white/20 text-white dark:bg-slate-900/15 dark:text-slate-900' : $stTab['badge'] }}">
                                    {{ $stTab['count'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Search Input + Payment Filter + Sort Select --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 pt-1 border-t border-slate-100 dark:border-slate-800/80">
                        {{-- Search Input (6 Cols) --}}
                        <div class="sm:col-span-6 relative">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" wire:model.live.debounce.300ms="myOrderSearch"
                                placeholder="Cari No. Nota (KOP-...), judul kitab, atau komplek/kelas..."
                                class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/80 text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition-all">
                            @if($myOrderSearch !== '')
                                <button type="button" wire:click="$set('myOrderSearch', '')"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            @endif
                        </div>

                        {{-- Payment Filter & Sort (6 Cols -> 2 Columns on Mobile too!) --}}
                        <div class="sm:col-span-6 grid grid-cols-2 gap-2.5">
                            <select wire:model.live="myOrderPaymentFilter"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/80 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 outline-none focus:border-emerald-500">
                                <option value="all">Semua Pembayaran</option>
                                <option value="unpaid">Belum Bayar</option>
                                <option value="partial">Cicilan / DP</option>
                                <option value="pending_verification">Menunggu Verifikasi ({{ $myOrderStats['pending_verification'] ?? 0 }})</option>
                                <option value="paid">Sudah Lunas</option>
                            </select>

                            <select wire:model.live="myOrderSort"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/80 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 outline-none focus:border-emerald-500">
                                <option value="newest">Terbaru</option>
                                <option value="unpaid_first">Tagihan Tertinggi</option>
                                <option value="highest_bill">Total Terbesar</option>
                                <option value="oldest">Terlama</option>
                            </select>
                        </div>
                    </div>

                    {{-- Active Filter Reset Notice --}}
                    @if($myOrderSearch !== '' || $myOrderStatusFilter !== 'all' || $myOrderPaymentFilter !== 'all' || $myOrderSort !== 'newest')
                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800/80 text-xs">
                            <span class="text-slate-500">
                                Menampilkan <strong class="text-slate-900 dark:text-white">{{ count($myOrders) }}</strong> dari {{ $myTotalOrdersCount }} pesanan
                            </span>
                            <button type="button" wire:click="resetMyOrderFilters"
                                class="inline-flex items-center gap-1 text-rose-500 hover:text-rose-600 font-bold cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span>Reset Filter</span>
                            </button>
                        </div>
                    @endif
                </div>

                {{-- ========================================================= --}}
                {{-- ORDER HISTORY CARDS (MOBILE-OPTIMIZED)                    --}}
                {{-- ========================================================= --}}
                <div class="space-y-3.5 sm:space-y-4">
                    @forelse($myOrders as $ord)
                        @php
                            $totalTitlesOrd = $ord->items->count();
                            $totalEksOrd = (int) $ord->items->sum('quantity');
                            $pendingPayments = $ord->payments->where('status', 'pending_verification');
                            $pendingVerifCount = $pendingPayments->count();
                            $pendingVerifAmount = (float) $pendingPayments->sum('amount');
                            $paidPct = (float) $ord->grand_total > 0
                                ? min(100, (int) round(((float) $ord->paid_amount / (float) $ord->grand_total) * 100))
                                : 0;

                            $stepNumber = match($ord->order_status) {
                                'pending_confirm' => 1,
                                'waiting_print'   => 2,
                                'ready_pickup'    => 3,
                                'completed'       => 4,
                                default           => 0,
                            };

                            $waOrderAskUrl = $this->buildBuyerOrderWhatsappUrl($ord, $settings, $waNumberClean ?? '');
                        @endphp

                        <div wire:key="my-ord-card-{{ $ord->id }}"
                            class="bg-white dark:bg-slate-900 rounded-2xl border {{ $ord->order_status === 'ready_pickup' ? 'border-blue-400/70 dark:border-blue-500/50 ring-1 ring-blue-500/15' : 'border-slate-200/80 dark:border-slate-800' }} overflow-hidden shadow-2xs transition-all">
                            {{-- Card Top Bar: Order Number, Date & Status Badges --}}
                            <div class="p-3.5 sm:px-5 sm:py-4 border-b border-slate-100 dark:border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-slate-50/50 dark:bg-slate-800/20">
                                <div class="flex items-start sm:items-center justify-between sm:justify-start gap-2 flex-wrap">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white dark:bg-slate-800 font-mono text-xs font-bold tracking-tight">
                                            {{ $ord->order_no }}
                                        </span>
                                        <span class="text-[11px] sm:text-xs text-slate-500 font-medium">
                                            {{ $ord->ordered_at ? $ord->ordered_at->format('d M Y, H:i') : $ord->created_at?->format('d M Y, H:i') }}
                                        </span>
                                    </div>

                                    {{-- Mobile Payment Status Pill (Top Right on Mobile) --}}
                                    @if($ord->order_status !== 'cancelled')
                                        <div class="sm:hidden">
                                            @if($ord->payment_status === 'paid')
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">Lunas</span>
                                            @elseif($ord->payment_status === 'partial')
                                                <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-bold">Cicilan / DP</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold">Belum Bayar</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                {{-- Order & Payment Badges --}}
                                <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300 truncate max-w-[200px] sm:max-w-none">
                                        {{ $ord->buyer_name }} <span class="text-slate-400">•</span> <span class="text-emerald-600 dark:text-emerald-400">{{ $ord->buyer_unit ?: 'Pondok' }}</span>
                                    </span>

                                    <div class="flex items-center gap-1.5">
                                        @if($ord->order_status === 'pending_confirm')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/25 text-[11px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                <span>Menunggu Konfirmasi</span>
                                            </span>
                                        @elseif($ord->order_status === 'waiting_print')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25 text-[11px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                                <span>Proses Cetak (Pre-Order)</span>
                                            </span>
                                        @elseif($ord->order_status === 'ready_pickup')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/30 text-[11px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                                <span>Siap Diambil di Koperasi</span>
                                            </span>
                                        @elseif($ord->order_status === 'completed')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25 text-[11px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Selesai / Sudah Diambil</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-500/10 text-rose-600 text-[11px] font-bold">
                                                <span>Dibatalkan</span>
                                            </span>
                                        @endif

                                        @if($ord->order_status !== 'cancelled')
                                            <div class="hidden sm:block">
                                                @if($ord->payment_status === 'paid')
                                                    <span class="px-2.5 py-1 rounded-full bg-emerald-600 text-white text-[11px] font-bold">Lunas</span>
                                                @elseif($ord->payment_status === 'partial')
                                                    <span class="px-2.5 py-1 rounded-full bg-amber-500 text-slate-950 text-[11px] font-bold">Cicilan / DP</span>
                                                @else
                                                    <span class="px-2.5 py-1 rounded-full bg-rose-600 text-white text-[11px] font-bold">Belum Bayar</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Card Body --}}
                            <div class="p-3.5 sm:p-5 space-y-3.5">
                                {{-- Visual 4-Step Order Progress Tracker (For Active & Completed Orders) --}}
                                @if($ord->order_status !== 'cancelled')
                                    <div class="grid grid-cols-4 gap-1.5 sm:gap-2">
                                        @php
                                            $stepsList = [
                                                1 => 'Dipesan',
                                                2 => 'Disiapkan / Cetak',
                                                3 => 'Siap Diambil',
                                                4 => 'Selesai',
                                            ];
                                        @endphp
                                        @foreach($stepsList as $sIdx => $sLabel)
                                            @php
                                                $isPassed = $stepNumber >= $sIdx;
                                                $isCurrent = $stepNumber === $sIdx;
                                            @endphp
                                            <div class="space-y-1">
                                                <div class="h-1.5 w-full rounded-full transition-all {{ $isPassed ? ($stepNumber === 3 && $isCurrent ? 'bg-blue-500' : 'bg-emerald-500') : 'bg-slate-200 dark:bg-slate-800' }}"></div>
                                                <span class="block text-[10px] sm:text-[11px] leading-tight truncate {{ $isCurrent ? 'font-extrabold text-slate-900 dark:text-white' : ($isPassed ? 'font-semibold text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-600') }}">
                                                    {{ $sIdx }}. {{ $sLabel }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Pending Verification Notice Banner --}}
                                @if($pendingVerifCount > 0)
                                    <div class="px-3.5 py-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300/70 dark:border-amber-700/60 flex items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping flex-shrink-0"></span>
                                            <span class="text-amber-900 dark:text-amber-200 font-medium truncate">
                                                <strong>{{ $pendingVerifCount }} Bukti Bayar</strong> (Rp {{ number_format($pendingVerifAmount, 0, ',', '.') }}) sedang menunggu verifikasi Admin.
                                            </span>
                                        </div>
                                        <button type="button" wire:click="openOrderDetail('{{ $ord->id }}')"
                                            class="text-[11px] font-extrabold text-amber-700 dark:text-amber-300 underline flex-shrink-0 cursor-pointer">
                                            Cek Status
                                        </button>
                                    </div>
                                @endif

                                {{-- Ready Pickup Notice Banner --}}
                                @if($ord->order_status === 'ready_pickup')
                                    <div class="px-3.5 py-2.5 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-center gap-2.5 text-xs text-blue-900 dark:text-blue-200">
                                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>
                                            Kitab sudah siap diambil di <strong>{{ $settings['pickup_location'] ?? 'Kantor Koperasi Kitab' }}</strong>. Tunjukkan nomor nota <strong>{{ $ord->order_no }}</strong> kepada petugas.
                                        </span>
                                    </div>
                                @endif

                                {{-- Order Items Chips & Total Summary --}}
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-[11px] text-slate-400 font-semibold">
                                        <span>Rincian Kitab ({{ $totalTitlesOrd }} Judul • {{ $totalEksOrd }} Eksemplar)</span>
                                        @if($ord->due_date && $ord->remaining_amount > 0)
                                            <span class="text-amber-600 dark:text-amber-400 font-bold">
                                                Tempo: {{ $ord->due_date->format('d M Y') }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap gap-1.5 sm:gap-2">
                                        @foreach($ord->items as $it)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800/90 border border-slate-200/60 dark:border-slate-700/60 text-xs">
                                                <span class="font-semibold text-slate-800 dark:text-slate-200 truncate max-w-[180px] sm:max-w-xs">{{ $it->product_name_snapshot }}</span>
                                                <span class="font-extrabold text-emerald-600 dark:text-emerald-400">×{{ $it->quantity }}</span>
                                                @if($it->deficit_qty > 0)
                                                    <span class="px-1.5 py-0.2 rounded bg-amber-500/15 text-[10px] text-amber-700 dark:text-amber-300 font-bold">{{ $it->deficit_qty }} PO</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Financial Summary Grid + Payment Progress Bar --}}
                                <div class="p-3 sm:p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 space-y-2.5">
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 text-xs">
                                        <div>
                                            <span class="text-[10px] text-slate-400 uppercase block">Total Tagihan</span>
                                            <span class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white">
                                                Rp {{ number_format((float) $ord->grand_total, 0, ',', '.') }}
                                            </span>
                                            @if($ord->discount_amount > 0)
                                                <span class="text-[10px] text-emerald-600 font-semibold block">Hemat Rp {{ number_format((float) $ord->discount_amount, 0, ',', '.') }}</span>
                                            @endif
                                        </div>

                                        <div>
                                            <span class="text-[10px] text-slate-400 uppercase block">Sisa Tagihan</span>
                                            <span class="text-xs sm:text-sm font-black {{ $ord->remaining_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                                Rp {{ number_format((float) $ord->remaining_amount, 0, ',', '.') }}
                                            </span>
                                        </div>

                                        <div>
                                            <span class="text-[10px] text-slate-400 uppercase block">Terverifikasi</span>
                                            <span class="font-bold text-emerald-600 dark:text-emerald-400">
                                                Rp {{ number_format((float) $ord->paid_amount, 0, ',', '.') }}
                                            </span>
                                        </div>

                                        <div class="sm:text-right">
                                            <span class="text-[10px] text-slate-400 uppercase block">Progress Bayar</span>
                                            <span class="font-extrabold text-slate-700 dark:text-slate-200">{{ $paidPct }}% ({{ count($ord->payments) }}x)</span>
                                        </div>
                                    </div>

                                    @if($ord->order_status !== 'cancelled' && (float) $ord->grand_total > 0)
                                        <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-300 {{ $paidPct >= 100 ? 'bg-emerald-500' : ($paidPct > 0 ? 'bg-amber-500' : 'bg-rose-500/40') }}"
                                                style="width: {{ max(3, $paidPct) }}%"></div>
                                        </div>
                                    @endif
                                </div>

                                {{-- Touch-Friendly Action Footer (Mobile Grid + Desktop Row) --}}
                                <div class="pt-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    {{-- Primary CTA on Mobile: Upload Payment Proof --}}
                                    @if($ord->order_status !== 'cancelled' && $ord->remaining_amount > 0)
                                        <button type="button" wire:click="openUploadPaymentModal('{{ $ord->id }}')"
                                            class="w-full sm:w-auto sm:order-2 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm shadow-emerald-600/20 transition-all cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                            </svg>
                                            <span>Unggah Bukti Bayar / Cicilan</span>
                                        </button>
                                    @endif

                                    {{-- Secondary Actions Row --}}
                                    <div class="grid grid-cols-3 sm:flex sm:flex-wrap items-center gap-2 sm:order-1 w-full sm:w-auto">
                                        <button type="button" wire:click="openOrderDetail('{{ $ord->id }}')"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            <span class="truncate">Detail</span>
                                        </button>

                                        <a href="{{ route('koperasi.nota', $ord->order_no) }}" target="_blank"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-bold transition-colors">
                                            <svg class="w-3.5 h-3.5 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                            </svg>
                                            <span class="truncate">Nota PDF</span>
                                        </a>

                                        <button type="button" wire:click="reorderFromPastOrder('{{ $ord->id }}')"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-bold transition-colors cursor-pointer"
                                            title="Salin kitab di pesanan ini ke keranjang">
                                            <svg class="w-3.5 h-3.5 text-slate-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                            <span class="truncate">Pesan Lagi</span>
                                        </button>

                                        <a href="{{ $waOrderAskUrl }}" target="_blank" rel="noopener noreferrer"
                                            class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs font-bold transition-colors">
                                            <svg class="w-3.5 h-3.5 fill-current flex-shrink-0" viewBox="0 0 24 24">
                                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                            </svg>
                                            <span class="truncate">WA Admin</span>
                                        </a>

                                        @if(in_array($ord->order_status, ['pending_confirm', 'waiting_print'], true) && $ord->paid_amount <= 0)
                                            <button type="button" wire:click="confirmCancelMyOrder('{{ $ord->id }}')"
                                                class="inline-flex items-center justify-center px-3 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-600 hover:text-white text-rose-600 text-xs font-bold transition-colors cursor-pointer">
                                                Batalkan
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-10 sm:p-12 text-center space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            @if($myTotalOrdersCount > 0)
                                <h3 class="text-sm font-bold text-slate-800 dark:text-white">Tidak Ada Pesanan yang Sesuai Filter</h3>
                                <p class="text-xs text-slate-500 max-w-sm mx-auto">Coba ubah filter status atau kata kunci pencarian untuk melihat riwayat pesanan lainnya.</p>
                                <button type="button" wire:click="resetMyOrderFilters"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 dark:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                                    Reset Filter Pesanan
                                </button>
                            @else
                                <h3 class="text-sm font-bold text-slate-800 dark:text-white">Belum Ada Riwayat Pesanan</h3>
                                <p class="text-xs text-slate-500 max-w-sm mx-auto">Pilih kitab dari katalog, tentukan jumlah eksemplar, lalu lanjutkan ke proses checkout.</p>
                                <button type="button" wire:click="switchTab('catalog')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                                    Mulai Pilih Kitab
                                </button>
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>

    {{-- ================================================================= --}}
    {{-- FLOATING GLASSMORPHISM CHECKOUT BAR                               --}}
    {{-- ================================================================= --}}
    @if($cartTotalTitles > 0)
        <div class="fixed bottom-4 inset-x-0 z-40 px-3.5 sm:px-6 pointer-events-none">
            <div class="max-w-3xl mx-auto pointer-events-auto bg-slate-900/95 dark:bg-slate-900/95 backdrop-blur-md text-white rounded-2xl p-3.5 sm:px-5 sm:py-4 shadow-2xl border border-slate-700/80 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 text-xs text-slate-300">
                            <span class="font-bold text-white">{{ $cartTotalTitles }} Judul</span>
                            <span>•</span>
                            <span>{{ $cartTotalEks }} Eksemplar</span>
                            @if($cartTotalDeficit > 0)
                                <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 text-[10px] font-semibold">
                                    {{ $cartTotalDeficit }} Eks Pre-Order
                                </span>
                            @endif
                        </div>
                        <p class="text-sm sm:text-base font-extrabold text-emerald-400 truncate">
                            Rp {{ number_format($cartTotalPrice, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    <button type="button" wire:click="openCartDrawer(1)"
                        class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 transition-all cursor-pointer">
                        <span>Lihat Keranjang</span>
                    </button>
                    <button type="button" wire:click="openCartDrawer(1)"
                        class="inline-flex items-center gap-2 px-5 py-2.5 sm:py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-emerald-600/25 transition-all cursor-pointer">
                        <span>Checkout</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL QUICK-VIEW & INTERACTIVE IMAGE SLIDER (OPTIMIZED FOR MOBILE)--}}
    {{-- ================================================================= --}}
    @if($showDetailModal && $detailProduct)
        @php
            $totalSlidePhotos = count($detailPhotos);
        @endphp
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/80 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border-t sm:border border-slate-200 dark:border-slate-800 max-w-2xl w-full max-h-[92vh] sm:max-h-[88vh] flex flex-col overflow-hidden shadow-2xl">
                {{-- Sticky Modal Header (Never Cut Off on Mobile) --}}
                <div class="px-4 sm:px-6 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between flex-shrink-0 bg-white dark:bg-slate-900">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono text-[11px] font-bold text-slate-600 dark:text-slate-300 flex-shrink-0">
                            {{ $detailProduct->sku }}
                        </span>
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider truncate">
                            {{ $detailProduct->category }}
                        </span>
                    </div>
                    <button type="button" wire:click="$set('showDetailModal', false)"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer flex-shrink-0"
                        title="Tutup">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Scrollable Body Content --}}
                <div class="p-4 sm:p-6 overflow-y-auto flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 sm:gap-6 items-start">
                        {{-- Left Column: Responsive Image Slider / Carousel (5 Cols) --}}
                        <div class="sm:col-span-5 space-y-2.5">
                            <div class="relative h-60 sm:h-72 rounded-2xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-center overflow-hidden select-none">
                                @if($totalSlidePhotos > 0)
                                    <img src="{{ asset('storage/' . ($detailPhotos[$detailPhotoIndex] ?? $detailPhotos[0])) }}"
                                        alt="{{ $detailProduct->name }}"
                                        class="max-h-full max-w-full object-contain p-2 transition-all duration-200">

                                    {{-- Slider Left / Right Navigation Arrows --}}
                                    @if($totalSlidePhotos > 1)
                                        <button type="button" wire:click="prevDetailPhoto"
                                            class="absolute left-2.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-slate-900/70 hover:bg-slate-900 text-white backdrop-blur-xs flex items-center justify-center shadow-md transition-all cursor-pointer"
                                            title="Foto Sebelumnya">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                                            </svg>
                                        </button>

                                        <button type="button" wire:click="nextDetailPhoto"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-slate-900/70 hover:bg-slate-900 text-white backdrop-blur-xs flex items-center justify-center shadow-md transition-all cursor-pointer"
                                            title="Foto Berikutnya">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </button>

                                        {{-- Slide Counter Pill (e.g. 1 / 3) --}}
                                        <span class="absolute bottom-2.5 right-2.5 px-2.5 py-0.5 rounded-full bg-slate-950/75 backdrop-blur-xs text-white text-[10px] font-bold">
                                            {{ $detailPhotoIndex + 1 }} / {{ $totalSlidePhotos }}
                                        </span>
                                    @endif
                                @else
                                    <div class="text-center p-6 space-y-2">
                                        <svg class="w-10 h-10 mx-auto text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                        </svg>
                                        <p class="text-xs font-semibold text-slate-500">{{ $detailProduct->name }}</p>
                                    </div>
                                @endif
                            </div>

                            {{-- Slider Thumbnails Strip --}}
                            @if($totalSlidePhotos > 1)
                                <div class="flex items-center justify-center gap-2 pt-0.5">
                                    @foreach($detailPhotos as $idx => $pPath)
                                        <button type="button" wire:click="$set('detailPhotoIndex', {{ $idx }})"
                                            class="w-12 h-14 sm:w-13 sm:h-16 rounded-xl overflow-hidden border-2 transition-all cursor-pointer flex-shrink-0 {{ $detailPhotoIndex === $idx ? 'border-emerald-500 ring-2 ring-emerald-500/20 scale-105' : 'border-slate-200 dark:border-slate-700 opacity-60 hover:opacity-100' }}">
                                            <img src="{{ asset('storage/' . $pPath) }}" class="w-full h-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Right Column: Book Information & Description (7 Cols) --}}
                        <div class="sm:col-span-7 space-y-3.5">
                            <div>
                                <h3 class="text-base sm:text-xl font-extrabold text-slate-900 dark:text-white leading-snug">
                                    {{ $detailProduct->name }}
                                </h3>

                                @if($detailProduct->author)
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                        Muallif / Pengarang: <strong class="text-slate-700 dark:text-slate-200">{{ $detailProduct->author }}</strong>
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-baseline justify-between p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700/70">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Harga Satuan</span>
                                    <div class="flex items-baseline gap-1.5 mt-0.5">
                                        <span class="text-xl sm:text-2xl font-black text-emerald-600 dark:text-emerald-400">
                                            Rp {{ number_format((float) $detailProduct->selling_price, 0, ',', '.') }}
                                        </span>
                                        <span class="text-xs text-slate-400">/ {{ $detailProduct->unit }}</span>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Ketersediaan</span>
                                    @if($detailProduct->stock > 0)
                                        <span class="inline-flex items-center gap-1.5 mt-1 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                            <span>Ready {{ $detailProduct->stock }} {{ $detailProduct->unit }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 mt-1 text-xs font-bold text-amber-600 dark:text-amber-400">
                                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                            <span>Pre-Order Cetak</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($detailProduct->description)
                                <div class="space-y-1">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Deskripsi &amp; Spesifikasi Kitab</span>
                                    <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                        {{ $detailProduct->description }}
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Sticky Modal Footer (Always Visible on Mobile) --}}
                <div class="px-4 sm:px-6 py-3.5 bg-slate-50 dark:bg-slate-900 border-t border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-3 flex-shrink-0">
                    <div class="flex items-center rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-0.5">
                        <button type="button" wire:click="$set('detailInputQty', {{ max(1, (int) $detailInputQty - 1) }})"
                            class="w-9 h-9 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center justify-center text-slate-700 dark:text-slate-200 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                        </button>
                        <input type="number" min="1" max="5000" wire:model="detailInputQty"
                            class="no-spinners w-14 h-9 bg-transparent text-center text-sm font-extrabold outline-none">
                        <button type="button" wire:click="$set('detailInputQty', {{ (int) $detailInputQty + 1 }})"
                            class="w-9 h-9 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center justify-center text-slate-700 dark:text-slate-200 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        </button>
                    </div>

                    <button type="button" wire:click="saveDetailQtyToCart"
                        class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-bold shadow-md shadow-emerald-600/20 transition-all cursor-pointer flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <span>Simpan ke Keranjang</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- SLIDE-OVER CART & CHECKOUT DRAWER (2-STEP SHOPIFY/APPLE STYLE)    --}}
    {{-- ================================================================= --}}
    @if($showCartModal)
        <div class="fixed inset-0 z-50 overflow-hidden bg-slate-950/75 backdrop-blur-xs flex justify-end">
            {{-- Backdrop Click Area --}}
            <div class="fixed inset-0" wire:click="$set('showCartModal', false)"></div>

            {{-- Slide-Over Panel Right --}}
            <div class="relative z-10 w-full max-w-lg bg-white dark:bg-slate-900 h-full flex flex-col shadow-2xl border-l border-slate-200 dark:border-slate-800">
                {{-- Sticky Drawer Header --}}
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between flex-shrink-0 bg-white dark:bg-slate-900">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($cartStep === 2 && !empty($cartDetails))
                            <button type="button" wire:click="$set('cartStep', 1)"
                                class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer flex-shrink-0"
                                title="Kembali ke Daftar Keranjang">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>
                        @else
                            <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                </svg>
                            </div>
                        @endif

                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-extrabold text-slate-900 dark:text-white truncate">
                                    {{ $cartStep === 1 ? 'Keranjang Belanja' : 'Checkout Pesanan' }}
                                </h3>
                                @if(!empty($cartDetails))
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300">
                                        Langkah {{ $cartStep }} / 2
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 truncate">
                                {{ $cartStep === 1 ? 'Tinjau produk & sesuaikan jumlah eksemplar' : 'Lengkapi identitas pemesan untuk mengirim pesanan' }}
                            </p>
                        </div>
                    </div>

                    <button type="button" wire:click="$set('showCartModal', false)"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer flex-shrink-0"
                        title="Tutup">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Step Progress Indicator Bar --}}
                @if(!empty($cartDetails))
                    <div class="grid grid-cols-2 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 text-xs font-bold flex-shrink-0">
                        <button type="button" wire:click="$set('cartStep', 1)"
                            class="py-2.5 px-4 flex items-center justify-center gap-2 border-b-2 transition-all cursor-pointer {{ $cartStep === 1 ? 'border-emerald-600 text-emerald-600 dark:text-emerald-400 bg-white dark:bg-slate-900' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
                            <span class="w-5 h-5 rounded-full text-[10px] flex items-center justify-center {{ $cartStep === 1 ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">1</span>
                            <span>Daftar Kitab ({{ $cartTotalTitles }})</span>
                        </button>
                        <button type="button" wire:click="$set('cartStep', 2)"
                            class="py-2.5 px-4 flex items-center justify-center gap-2 border-b-2 transition-all cursor-pointer {{ $cartStep === 2 ? 'border-emerald-600 text-emerald-600 dark:text-emerald-400 bg-white dark:bg-slate-900' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
                            <span class="w-5 h-5 rounded-full text-[10px] flex items-center justify-center {{ $cartStep === 2 ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">2</span>
                            <span>Data Pemesan</span>
                        </button>
                    </div>
                @endif

                {{-- Scrollable Drawer Content --}}
                <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4">
                    @if(empty($cartDetails))
                        <div class="h-full flex flex-col items-center justify-center text-center py-16 space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center">
                                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <p class="text-sm font-bold text-slate-800 dark:text-white">Keranjang Belanja Kosong</p>
                                <p class="text-xs text-slate-500 max-w-xs">Belum ada kitab yang dipilih. Silakan pilih kitab dari katalog terlebih dahulu.</p>
                            </div>
                            <button type="button" wire:click="$set('showCartModal', false)"
                                class="px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                                Jelajahi Katalog
                            </button>
                        </div>
                    @elseif($cartStep === 1)
                        {{-- ================================================= --}}
                        {{-- STEP 1: REVIEW DAFTAR KITAB DI KERANJANG          --}}
                        {{-- ================================================= --}}
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-500">
                                {{ $cartTotalTitles }} Judul • Total {{ $cartTotalEks }} Eksemplar
                            </span>
                            <button type="button" wire:click="clearCart"
                                class="inline-flex items-center gap-1 text-xs text-rose-500 hover:text-rose-600 font-semibold cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                <span>Kosongkan</span>
                            </button>
                        </div>

                        <div class="space-y-3">
                            @foreach($cartDetails as $cd)
                                @php
                                    /** @var \App\Modules\Koperasi\Models\KoperasiProduct $cp */
                                    $cp = $cd['product'];
                                    $cpPhotos = $cp->all_photos;
                                @endphp
                                <div wire:key="drawer-item-{{ $cp->id }}"
                                    class="p-3.5 rounded-2xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-800 flex gap-3.5">
                                    {{-- Book Cover Thumbnail --}}
                                    <div class="w-14 h-20 rounded-xl bg-slate-200/70 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 overflow-hidden flex-shrink-0 flex items-center justify-center">
                                        @if(!empty($cpPhotos))
                                            <img src="{{ asset('storage/' . $cpPhotos[0]) }}" alt="{{ $cp->name }}" class="w-full h-full object-cover">
                                        @else
                                            <svg class="w-6 h-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                            </svg>
                                        @endif
                                    </div>

                                    {{-- Item Details & Controls --}}
                                    <div class="flex-1 min-w-0 flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="font-mono text-[10px] font-bold text-slate-500">{{ $cp->sku }}</span>
                                                        <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">{{ $cp->category }}</span>
                                                    </div>
                                                    <h4 class="font-bold text-slate-900 dark:text-white text-xs sm:text-sm line-clamp-1 mt-0.5">
                                                        {{ $cp->name }}
                                                    </h4>
                                                </div>

                                                <button type="button" wire:click="removeFromCart('{{ $cp->id }}')"
                                                    class="p-1 rounded-lg text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 transition-colors cursor-pointer flex-shrink-0"
                                                    title="Hapus Item">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                </button>
                                            </div>

                                            <div class="flex items-center justify-between gap-2 mt-1">
                                                <span class="text-[11px] text-slate-500">
                                                    Rp {{ number_format((float) $cp->selling_price, 0, ',', '.') }} / {{ $cp->unit }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded-md bg-slate-200/70 dark:bg-slate-900 text-[10px] font-bold {{ $cp->stock > 0 ? 'text-slate-600 dark:text-slate-300' : 'text-amber-600 dark:text-amber-400' }}">
                                                    Stok: {{ $cp->stock }}
                                                </span>
                                            </div>
                                        </div>

                                        @if($cd['deficit_part'] > 0)
                                            <div class="my-1.5 px-2.5 py-1 rounded-lg bg-amber-500/10 border border-amber-500/20 text-[10px] font-semibold text-amber-700 dark:text-amber-300">
                                                {{ $cd['ready_part'] }} {{ $cp->unit }} dari Stok Tersedia + <strong>{{ $cd['deficit_part'] }} {{ $cp->unit }} Pre-Order Cetak</strong>
                                            </div>
                                        @endif

                                        <div class="flex items-center justify-between gap-2 pt-2 mt-1 border-t border-slate-200/60 dark:border-slate-700/60">
                                            {{-- Clean Stepper Without White Arrows --}}
                                            <div class="flex items-center rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-0.5">
                                                <button type="button" wire:click="decrementCartQty('{{ $cp->id }}')"
                                                    class="w-7 h-7 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-700 dark:text-slate-200 cursor-pointer">
                                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                                                </button>
                                                <input type="number" min="1" max="5000"
                                                    value="{{ $cd['qty'] }}"
                                                    wire:change="updateCartQty('{{ $cp->id }}', $event.target.value)"
                                                    class="no-spinners w-12 h-7 bg-transparent text-center text-xs font-extrabold text-slate-900 dark:text-white outline-none">
                                                <button type="button" wire:click="incrementCartQty('{{ $cp->id }}')"
                                                    class="w-7 h-7 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white flex items-center justify-center cursor-pointer">
                                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                                </button>
                                            </div>

                                            <span class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white">
                                                Rp {{ number_format($cd['line_total'], 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if($cartTotalDeficit > 0)
                            <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>
                                    Sebanyak <strong>{{ $cartTotalDeficit }} eksemplar</strong> melebihi stok rak saat ini dan akan otomatis masuk ke antrean cetak (Pre-Order) Admin Koperasi.
                                </span>
                            </div>
                        @endif
                    @else
                        {{-- ================================================= --}}
                        {{-- STEP 2: FORM IDENTITAS PEMESAN & METODE BAYAR     --}}
                        {{-- ================================================= --}}
                        {{-- Compact Summary Box --}}
                        <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-800 flex items-center justify-between">
                            <div>
                                <span class="text-[11px] text-slate-500 block">Ringkasan Pesanan</span>
                                <strong class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $cartTotalTitles }} Judul Kitab ({{ $cartTotalEks }} Eks)
                                </strong>
                            </div>
                            <button type="button" wire:click="$set('cartStep', 1)"
                                class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:underline cursor-pointer">
                                Ubah Barang
                            </button>
                        </div>

                        @if(auth()->check() && $canCheckoutSystem)
                            <div class="space-y-3.5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Pemesan / Koordinator *</label>
                                    <input type="text" wire:model="buyerName"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                                    @error('buyerName') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kategori Pemesan *</label>
                                        <select wire:model="buyerType"
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-medium">
                                            <option value="santri_putri">Santri Putri (Kolektif)</option>
                                            <option value="santri_putra">Santri Putra</option>
                                            <option value="pengurus">Pengurus / Asatidz</option>
                                            <option value="umum">Umum / Luar</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nomor WhatsApp</label>
                                        <input type="text" wire:model="buyerPhone" placeholder="08123456789"
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Asrama / Komplek / Kelas *</label>
                                    <input type="text" wire:model="buyerUnit" list="unitSuggestionsList"
                                        placeholder="Contoh: Komplek Putri Al-Fath / Kelas 2 Ula"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                                    <datalist id="unitSuggestionsList">
                                        @foreach($unitSuggestions as $uSug)
                                            <option value="{{ $uSug }}"></option>
                                        @endforeach
                                    </datalist>
                                    @error('buyerUnit') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Pesanan (Opsional)</label>
                                    <textarea wire:model="orderNotes" rows="2"
                                        placeholder="Tuliskan keterangan pengambilan atau jadwal..."
                                        class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm"></textarea>
                                </div>

                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                                    Pembayaran dapat dilakukan secara tunai saat pengambilan kitab, atau dengan mengunggah bukti pembayaran QRIS/Transfer pada tab <strong>Pesanan &amp; Tagihan Saya</strong> setelah pesanan dibuat.
                                </div>
                            </div>
                        @else
                            {{-- Guest Checkout Options inside Step 2 --}}
                            <div class="space-y-4">
                                <div class="p-4 rounded-2xl bg-slate-900 text-white space-y-3 border border-slate-800">
                                    <div class="space-y-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400">Jalur Internal Pondok</span>
                                        <h4 class="text-sm font-bold text-white">Koordinator Santri Putri, Pengurus, atau Asatidz?</h4>
                                        <p class="text-xs text-slate-300 leading-relaxed">
                                            Masuk dengan akun Elvith.id agar pesanan tercatat langsung di sistem antrean koperasi dan mendukung pembayaran bertahap/tempo. Isi keranjang Anda tetap tersimpan saat login.
                                        </p>
                                    </div>
                                    <button type="button" wire:click="goToLoginForCheckout"
                                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs sm:text-sm transition-all cursor-pointer">
                                        Masuk Akun Elvith &amp; Checkout
                                    </button>
                                </div>

                                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 space-y-3">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jalur Pembeli Umum</span>
                                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">Pemesanan Umum via WhatsApp Admin</h4>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Bagi pembeli umum di luar pondok yang tidak memiliki akun internal, kirim rincian pesanan ini ke WhatsApp Admin Koperasi:
                                        </p>
                                    </div>

                                    <div class="space-y-2.5">
                                        <input type="text" wire:model.live.debounce.250ms="buyerName" placeholder="Nama Lengkap Anda *"
                                            class="w-full px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <input type="text" wire:model.live.debounce.250ms="buyerUnit" placeholder="Instansi / Kota"
                                                class="w-full px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                                            <input type="text" wire:model.live.debounce.250ms="buyerPhone" placeholder="No. WA (Opsional)"
                                                class="w-full px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                                        </div>
                                        <input type="text" wire:model.live.debounce.250ms="orderNotes" placeholder="Catatan tambahan (opsional)..."
                                            class="w-full px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm">
                                    </div>

                                    <a href="{{ $whatsappCheckoutUrl }}" target="_blank" rel="noopener noreferrer"
                                        class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                        </svg>
                                        <span>Kirim Pesanan via WhatsApp Admin</span>
                                    </a>
                                </div>
                            </div>
                        @endif
                    @endif
                </div>

                {{-- Sticky Drawer Footer --}}
                @if(!empty($cartDetails))
                    <div class="p-4 sm:px-5 sm:py-4 bg-slate-50 dark:bg-slate-900 border-t border-slate-200/80 dark:border-slate-800 flex-shrink-0 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-xs font-semibold text-slate-500 block">Total Estimasi Tagihan</span>
                                <span class="text-[10px] text-slate-400">{{ $cartTotalTitles }} Judul ({{ $cartTotalEks }} Eksemplar)</span>
                            </div>
                            <span class="text-xl font-black text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format($cartTotalPrice, 0, ',', '.') }}
                            </span>
                        </div>

                        @if($cartStep === 1)
                            <button type="button" wire:click="$set('cartStep', 2)"
                                class="w-full py-3 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-emerald-600/20 flex items-center justify-center gap-2 transition-all cursor-pointer">
                                <span>Lanjut ke Checkout</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </button>
                        @elseif(auth()->check() && $canCheckoutSystem)
                            <div class="grid grid-cols-3 gap-2.5">
                                <button type="button" wire:click="$set('cartStep', 1)"
                                    class="py-3 px-3 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">
                                    &larr; Keranjang
                                </button>
                                <button type="button" wire:click="submitAuthenticatedOrder"
                                    class="col-span-2 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-bold shadow-lg shadow-emerald-600/20 cursor-pointer">
                                    Buat Pesanan Sekarang
                                </button>
                            </div>
                        @else
                            <button type="button" wire:click="$set('cartStep', 1)"
                                class="w-full py-2.5 px-4 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">
                                &larr; Kembali ke Daftar Keranjang
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL DETAIL INVOICE & RIWAYAT PEMBAYARAN (BOTTOM-SHEET MOBILE)   --}}
    {{-- ================================================================= --}}
    @if($showOrderDetailModal && $viewingOrder)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/80 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border-t sm:border border-slate-200 dark:border-slate-800 max-w-2xl w-full max-h-[92vh] sm:max-h-[88vh] flex flex-col overflow-hidden shadow-2xl">
                {{-- Sticky Header --}}
                <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between flex-shrink-0 bg-white dark:bg-slate-900">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded bg-slate-900 text-white dark:bg-slate-800 font-mono text-xs font-bold">{{ $viewingOrder->order_no }}</span>
                            <span class="text-xs text-slate-400">{{ $viewingOrder->ordered_at ? $viewingOrder->ordered_at->format('d M Y, H:i') : '-' }}</span>
                        </div>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white mt-0.5 truncate">Detail Invoice &amp; Riwayat Pembayaran</h3>
                    </div>
                    <button type="button" wire:click="$set('showOrderDetailModal', false)"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Scrollable Body --}}
                <div class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 text-xs sm:text-sm">
                    <div class="grid grid-cols-2 gap-3 p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase block">Pemesan</span>
                            <strong class="text-slate-900 dark:text-white">{{ $viewingOrder->buyer_name }}</strong>
                            <span class="block text-xs text-emerald-600 dark:text-emerald-400 font-semibold">{{ $viewingOrder->buyer_unit ?: 'Pondok' }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-slate-400 uppercase block">Lokasi Pengambilan</span>
                            <strong class="text-slate-800 dark:text-slate-200">{{ $settings['pickup_location'] ?? 'Kantor Koperasi Kitab' }}</strong>
                            @if($viewingOrder->due_date && $viewingOrder->remaining_amount > 0)
                                <span class="block text-[11px] text-amber-600 font-bold mt-0.5">Tempo: {{ $viewingOrder->due_date->format('d M Y') }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- Responsive Item List (Mobile Cards / Desktop Table) --}}
                    <div class="border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden">
                        <div class="px-3.5 py-2.5 bg-slate-100 dark:bg-slate-800/90 text-[10px] font-bold uppercase text-slate-500 flex items-center justify-between">
                            <span>Daftar Kitab Dipesan ({{ $viewingOrder->items->count() }} Judul)</span>
                            <span>Total {{ (int) $viewingOrder->items->sum('quantity') }} Eks</span>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($viewingOrder->items as $vit)
                                <div class="p-3 sm:px-4 flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <strong class="text-slate-800 dark:text-white block text-xs sm:text-sm">{{ $vit->product_name_snapshot }}</strong>
                                        <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11px] text-slate-500">
                                            <span>{{ $vit->quantity }} × Rp {{ number_format((float) $vit->unit_price, 0, ',', '.') }}</span>
                                            @if($vit->deficit_qty > 0)
                                                <span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-[10px] text-amber-700 dark:text-amber-300 font-bold">{{ $vit->deficit_qty }} eks Pre-Order Cetak</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-right font-extrabold text-slate-900 dark:text-white flex-shrink-0">
                                        Rp {{ number_format((float) $vit->subtotal, 0, ',', '.') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Financial Breakdown --}}
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/60 dark:border-slate-800 space-y-1.5 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Subtotal:</span>
                            <strong>Rp {{ number_format((float) $viewingOrder->subtotal, 0, ',', '.') }}</strong>
                        </div>
                        @if($viewingOrder->discount_amount > 0)
                            <div class="flex justify-between text-emerald-600">
                                <span>Potongan Diskon {{ $viewingOrder->discount_note ? '(' . $viewingOrder->discount_note . ')' : '' }}:</span>
                                <strong>-Rp {{ number_format((float) $viewingOrder->discount_amount, 0, ',', '.') }}</strong>
                            </div>
                        @endif
                        <div class="flex justify-between pt-1.5 border-t border-slate-200 dark:border-slate-700 text-sm font-black">
                            <span>Total Tagihan Akhir:</span>
                            <span>Rp {{ number_format((float) $viewingOrder->grand_total, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-emerald-600 font-bold">
                            <span>Sudah Dibayar (Terverifikasi):</span>
                            <span>Rp {{ number_format((float) $viewingOrder->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-sm font-black {{ $viewingOrder->remaining_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600' }}">
                            <span>Sisa Tagihan:</span>
                            <span>Rp {{ number_format((float) $viewingOrder->remaining_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    {{-- Payment History List --}}
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                            Riwayat Pembayaran / Cicilan ({{ count($viewingOrder->payments) }})
                        </h4>
                        @forelse($viewingOrder->payments as $pay)
                            <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-mono text-[10px] text-slate-400 block">{{ $pay->payment_no }} • {{ $pay->payment_date?->format('d M Y') }}</span>
                                    <p class="font-extrabold text-slate-800 dark:text-white mt-0.5">
                                        Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}
                                        <span class="uppercase text-[10px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 ml-1">{{ $pay->payment_method }}</span>
                                    </p>
                                    @if($pay->notes)
                                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $pay->notes }}</p>
                                    @endif
                                    @if(!empty($pay->proof_path))
                                        <a href="{{ asset('storage/' . $pay->proof_path) }}" target="_blank"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400 hover:underline mt-1">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            <span>Lihat Bukti Foto</span>
                                        </a>
                                    @endif
                                </div>
                                <div class="flex-shrink-0">
                                    @if($pay->status === 'verified')
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-600 font-bold text-[10px]">Terverifikasi</span>
                                    @elseif($pay->status === 'pending_verification')
                                        <span class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-600 font-bold text-[10px]">Menunggu Verifikasi</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-rose-500/15 text-rose-600 font-bold text-[10px]">Ditolak</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700 text-center text-xs text-slate-400">
                                Belum ada pembayaran yang tercatat untuk pesanan ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Sticky Footer --}}
                <div class="px-4 sm:px-6 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('koperasi.nota', $viewingOrder->order_no) }}" target="_blank"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                            <span>Cetak Nota</span>
                        </a>
                        <button type="button" wire:click="reorderFromPastOrder('{{ $viewingOrder->id }}')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">
                            <span>Pesan Lagi</span>
                        </button>
                        <a href="{{ $this->buildBuyerOrderWhatsappUrl($viewingOrder, $settings, $waNumberClean ?? '') }}" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                            <svg class="w-3.5 h-3.5 fill-current flex-shrink-0" viewBox="0 0 24 24">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                            </svg>
                            <span>WA Admin</span>
                        </a>
                    </div>

                    <div class="flex items-center gap-2">
                        @if($viewingOrder->order_status !== 'cancelled' && $viewingOrder->remaining_amount > 0)
                            <button type="button" wire:click="$set('showOrderDetailModal', false); openUploadPaymentModal('{{ $viewingOrder->id }}')"
                                class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                                Unggah Bukti Bayar
                            </button>
                        @endif
                        <button type="button" wire:click="$set('showOrderDetailModal', false)"
                            class="px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 text-xs font-bold cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL UPLOAD BUKTI PEMBAYARAN / CICILAN (BOTTOM-SHEET MOBILE)     --}}
    {{-- ================================================================= --}}
    @if($showUploadPaymentModal && $payingOrder)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/80 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border-t sm:border border-slate-200 dark:border-slate-800 max-w-md w-full max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between flex-shrink-0">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Unggah Bukti Pembayaran</h3>
                        <p class="text-xs text-slate-500">{{ $payingOrder->order_no }} • Sisa Tagihan: <strong class="text-rose-600 dark:text-rose-400">Rp {{ number_format((float) $payingOrder->remaining_amount, 0, ',', '.') }}</strong></p>
                    </div>
                    <button type="button" wire:click="$set('showUploadPaymentModal', false)"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-5 space-y-4 overflow-y-auto flex-1">
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" wire:click="$set('payMethod', 'qris')"
                            class="py-2.5 px-3 rounded-xl border text-xs font-bold cursor-pointer {{ $payMethod === 'qris' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300' : 'border-slate-200 dark:border-slate-700' }}">
                            QRIS Koperasi
                        </button>
                        <button type="button" wire:click="$set('payMethod', 'transfer')"
                            class="py-2.5 px-3 rounded-xl border text-xs font-bold cursor-pointer {{ $payMethod === 'transfer' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300' : 'border-slate-200 dark:border-slate-700' }}">
                            Transfer Bank
                        </button>
                    </div>

                    @if($payMethod === 'qris' && !empty($settings['qris_image_path']))
                        <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800 text-center space-y-1.5">
                            <img src="{{ asset('storage/' . $settings['qris_image_path']) }}" alt="QRIS Koperasi" class="max-h-48 mx-auto rounded-xl">
                            <span class="text-[11px] text-slate-400 block">Scan QRIS di atas lalu unggah tangkapan layar bukti bayar</span>
                        </div>
                    @elseif($payMethod === 'transfer')
                        <div x-data="{ copiedModalRek: false }" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700/70 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <p class="font-bold text-slate-700 dark:text-slate-300">{{ $settings['bank_name'] ?? 'Bank Koperasi' }}</p>
                                <p class="font-mono text-sm font-black text-emerald-600 dark:text-emerald-400">{{ $settings['bank_account_number'] ?: 'Hubungi Admin' }}</p>
                                <p class="text-[11px] text-slate-500">a.n. {{ $settings['bank_account_holder'] ?? 'Koperasi Pondok' }}</p>
                            </div>
                            @if(!empty($settings['bank_account_number']))
                                <button type="button"
                                    @click="navigator.clipboard.writeText('{{ $settings['bank_account_number'] }}'); copiedModalRek = true; setTimeout(() => copiedModalRek = false, 2000)"
                                    class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] font-bold cursor-pointer">
                                    <span x-text="copiedModalRek ? 'Tersalin!' : 'Salin'"></span>
                                </button>
                            @endif
                        </div>
                    @endif

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nominal Pembayaran / Cicilan (Rp) *</label>
                            <div class="flex items-center gap-1.5">
                                <button type="button" wire:click="setQuickPayAmount('half')"
                                    class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 cursor-pointer">
                                    DP 50%
                                </button>
                                <button type="button" wire:click="setQuickPayAmount('full')"
                                    class="px-2 py-0.5 rounded bg-emerald-500/15 hover:bg-emerald-500/25 text-[10px] font-bold text-emerald-700 dark:text-emerald-300 cursor-pointer">
                                    Lunas 100%
                                </button>
                            </div>
                        </div>
                        <input type="number" wire:model="payAmount" min="1000"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-sm font-extrabold">
                        @error('payAmount') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Foto / Screenshot Bukti Bayar *</label>
                        <input type="file" wire:model="payProofUpload" accept="image/*"
                            class="block w-full text-xs text-slate-500 file:mr-3 file:py-2.5 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-500/15 file:text-emerald-600 cursor-pointer">
                        <div wire:loading wire:target="payProofUpload" class="text-[11px] text-emerald-600 font-semibold mt-1">
                            Mengunggah gambar bukti pembayaran...
                        </div>
                        @error('payProofUpload') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan (Opsional)</label>
                        <input type="text" wire:model="payNotes" placeholder="Keterangan cicilan atau pelunasan..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                    </div>
                </div>

                <div class="px-5 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2 flex-shrink-0">
                    <button type="button" wire:click="$set('showUploadPaymentModal', false)"
                        class="px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 text-xs font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="submitPaymentProof" wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-bold cursor-pointer">
                        <span wire:loading.remove wire:target="submitPaymentProof">Kirim Bukti Bayar</span>
                        <span wire:loading wire:target="submitPaymentProof">Mengirim...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL PREVIEW QRIS KOPERASI                                       --}}
    {{-- ================================================================= --}}
    @if($showQrisPreviewModal && !empty($settings['qris_image_path']))
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-xs" wire:click.self="$set('showQrisPreviewModal', false)">
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 max-w-sm w-full p-5 space-y-4 shadow-2xl text-center">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">QRIS Resmi Koperasi Kitab</h3>
                    <button type="button" wire:click="$set('showQrisPreviewModal', false)"
                        class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center cursor-pointer">✕</button>
                </div>
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800">
                    <img src="{{ asset('storage/' . $settings['qris_image_path']) }}" alt="QRIS Koperasi" class="max-h-72 mx-auto rounded-xl">
                </div>
                <p class="text-xs text-slate-500">Simpan atau scan kode QRIS di atas, kemudian unggah bukti pembayarannya pada kartu pesanan Anda.</p>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL KONFIRMASI BATALKAN PESANAN                                 --}}
    {{-- ================================================================= --}}
    @if($showCancelOrderModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-5 space-y-4 shadow-2xl">
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Batalkan Pesanan {{ $cancellingOrderNo }}?</h3>
                <p class="text-xs text-slate-500">
                    Pesanan yang dibatalkan akan dikeluarkan dari antrean pemesanan koperasi.
                </p>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showCancelOrderModal', false)"
                        class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold cursor-pointer">
                        Kembali
                    </button>
                    <button type="button" wire:click="executeCancelMyOrder"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold cursor-pointer">
                        Konfirmasi Batalkan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
