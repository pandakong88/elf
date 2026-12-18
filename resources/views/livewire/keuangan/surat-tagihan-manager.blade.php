<div class="space-y-6 pb-12">
    {{-- ─── HEADER HALAMAN & NAVIGASI TAB ───────────────────────────────────── --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-lg shadow-emerald-500/20 shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                            Surat Pemberitahuan Administrasi Akhir Tahun
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            Formal F4 &bull; Arsip Snapshot
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                        Susun, arsipkan, dan cetak massal surat pemberitahuan pelunasan santri aktif (tunggakan berjalan + kewajiban lanjutan s.d. habis Lebaran).
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 bg-slate-100 dark:bg-slate-950 p-1.5 rounded-2xl border border-slate-200/80 dark:border-slate-800 self-start lg:self-center">
                @if($canManageSuratTagihan)
                    <button type="button"
                            wire:click="switchTab('create')"
                            class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-1.5 {{ $activeTab === 'create' ? 'bg-white dark:bg-slate-800 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                        <span>📝</span>
                        <span>Buat Gelombang Surat</span>
                    </button>
                @endif
                <button type="button"
                        wire:click="switchTab('archives')"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-1.5 {{ $activeTab === 'archives' ? 'bg-white dark:bg-slate-800 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                    <span>🗂️</span>
                    <span>Arsip &amp; Cetak PDF</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $activeTab === 'archives' ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                        {{ $batches->count() }}
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: BUAT GELOMBANG SURAT BARU                                      --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'create' && $canManageSuratTagihan)
        <div class="space-y-6">
            {{-- LANGKAH 1: SASARAN, PERIODE, JENIS TAGIHAN & (OPSIONAL) GENERATE --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-sm space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Langkah 1</span>
                        <h2 class="text-base font-black text-slate-900 dark:text-white">Sasaran Santri, Target Periode &amp; Jenis Tagihan</h2>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span wire:loading wire:target="targetMonth,targetYear,genderFilter,dormitoryId,includedConfigIds,includeEventBills,includeMajek,includeLoans,includePrivateLoans,includeUnconfiguredBills,includeUpcomingSemester"
                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                            Menyegarkan preview...
                        </span>
                        <span>Periode berjalan: <strong class="text-slate-800 dark:text-slate-200">{{ $currentMonthLabel }}</strong></span>
                    </div>
                </div>

                {{-- 1A. Pilih Sasaran (Unit + Komplek) & Target Bulan Pelunasan --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-[11px] font-extrabold text-slate-700 dark:text-slate-300 mb-1">
                            1. Unit Santri Aktif
                        </label>
                        <select wire:model.live="genderFilter" @disabled($lockedScope !== null)
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500 disabled:opacity-60">
                            <option value="">Semua (Putra &amp; Putri)</option>
                            <option value="L">Khusus Putra</option>
                            <option value="P">Khusus Putri</option>
                        </select>
                        <p class="text-[10px] text-slate-400 mt-1">Berlaku untuk Generate Tagihan &amp; Preview Surat.</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-extrabold text-slate-700 dark:text-slate-300 mb-1">
                            2. Komplek / Asrama <span class="font-normal text-slate-400">(Opsional)</span>
                        </label>
                        <select wire:model.live="dormitoryId"
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                            <option value="">Semua Komplek (Termasuk Laju)</option>
                            @foreach($dormitories as $d)
                                <option value="{{ $d->id }}">{{ $d->name }}</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-400 mt-1">Irisan aman: mempersempit target tanpa menimpa config iuran.</p>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-1">
                        <label class="block text-[11px] font-extrabold text-slate-700 dark:text-slate-300 mb-1">
                            3. Target Pelunasan Sampai Bulan
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model.live="targetMonth"
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                                @foreach($months as $mNum => $mName)
                                    <option value="{{ $mNum }}">{{ $mName }}</option>
                                @endforeach
                            </select>
                            <select wire:model.live="targetYear"
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                                @foreach($yearOptions as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">
                            s.d. <strong>{{ $currentMonthLabel }}</strong> → Bag. A &bull; s.d. <strong>{{ $targetPeriodLabel }}</strong> → Bag. B
                        </p>
                    </div>
                </div>

                {{-- 1B. Pilihan Jenis Tagihan --}}
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-3">
                    <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-300">
                        4. Centang Jenis Tagihan yang Dimasukkan ke Surat <span class="font-normal text-slate-400">(otomatis memperbarui preview &amp; daftar generate)</span>:
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($configs as $cfg)
                            @php
                                $isSemOrYear = in_array($cfg->interval ?? '', ['semester', '2x_yearly', 'yearly']);
                            @endphp
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 hover:border-emerald-400 bg-slate-50/70 dark:bg-slate-950/60 cursor-pointer transition-all">
                                <input type="checkbox"
                                       wire:model.live="includedConfigIds"
                                       value="{{ $cfg->id }}"
                                       class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300 dark:border-slate-700">
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5 flex-wrap">
                                        <span class="truncate">{{ $cfg->label }}</span>
                                        @if(!$cfg->is_visible_to_wali)
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800" title="Tagihan ini tidak tampil di Portal Wali (hanya via Kasir/Surat)">
                                                Non-Portal
                                            </span>
                                        @endif
                                        @if($isSemOrYear && !$includeUpcomingSemester)
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-200 dark:border-sky-800" title="Semester/tahun mendatang tidak ikut diterbitkan & ditagih; hanya tunggakan lama/berjalan yang masuk Bagian A">
                                                Hanya Tunggakan
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                        Rp {{ number_format((float)$cfg->amount, 0, ',', '.') }} &bull; {{ strtoupper($cfg->interval ?? 'monthly') }}
                                    </div>
                                </div>
                            </label>
                        @endforeach

                        {{-- Sumber Tambahan --}}
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-amber-200/80 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/20 cursor-pointer">
                            <input type="checkbox" wire:model.live="includeMajek" class="w-4 h-4 rounded text-amber-600 focus:ring-amber-500">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-100">🍽️ Majek (Katering Terdaftar)</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">Hanya santri yang terdaftar Majek &amp; belum lunas</div>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-indigo-200/80 dark:border-indigo-800/60 bg-indigo-50/50 dark:bg-indigo-950/20 cursor-pointer">
                            <input type="checkbox" wire:model.live="includeEventBills" class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-100">🎉 Tagihan Event / Kegiatan</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">Iuran Akhirussanah, Haflah, dll.</div>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-rose-200/80 dark:border-rose-800/60 bg-rose-50/50 dark:bg-rose-950/20 cursor-pointer">
                            <input type="checkbox" wire:model.live="includeLoans" class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-100">💳 Pinjaman Santri (Portal Wali)</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">Hanya pinjaman yang disetujui tampil ke wali</div>
                            </div>
                        </label>

                        @if($includeLoans)
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-dashed border-rose-300 dark:border-rose-800/70 bg-rose-50/30 dark:bg-rose-950/10 cursor-pointer">
                                <input type="checkbox" wire:model.live="includePrivateLoans" class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-rose-800 dark:text-rose-300 flex items-center gap-1">
                                        <span>🔒 Sertakan Pinjaman Privat</span>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-200">Opsional</span>
                                    </div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400">Default OFF agar pinjaman rahasia santri tidak bocor</div>
                                </div>
                            </label>
                        @endif

                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60 cursor-pointer">
                            <input type="checkbox" wire:model.live="includeUnconfiguredBills" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-100">📂 Tagihan Legacy / Tunggakan Impor</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">Tagihan lama tanpa ID konfigurasi</div>
                            </div>
                        </label>
                    </div>

                    {{-- Pengaman Semesteran/Tahunan --}}
                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50/80 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                        <input type="checkbox"
                               wire:model.live="includeUpcomingSemester"
                               class="mt-0.5 w-4 h-4 rounded text-sky-600 focus:ring-sky-500 border-slate-300 dark:border-slate-700">
                        <div class="text-[11px] leading-snug">
                            <div class="font-extrabold text-slate-800 dark:text-slate-100">
                                Ikut terbitkan &amp; tagih periode mendatang untuk tagihan Semesteran / Tahunan (Madrasah, Kebersihan, dll.)
                            </div>
                            <div class="text-slate-500 dark:text-slate-400 mt-0.5">
                                <strong>Default MATI (Aman untuk Akhirussanah):</strong> Semester/tahun ajaran baru tidak akan diterbitkan dulu sebelum perubahan tarif. Tunggakan semester lama/berjalan tetap otomatis masuk <em>Bagian A</em>.
                            </div>
                        </div>
                    </label>
                </div>

                {{-- 1C. Panel Aksi Opsional: Generate Tagihan Mendatang (Ditaruh SETELAH Sasaran & Checklist!) --}}
                <div class="p-4 rounded-2xl bg-sky-50/70 dark:bg-sky-950/25 border border-sky-200/80 dark:border-sky-800/60 space-y-3">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-sky-600 text-white">Opsional</span>
                                <h3 class="text-xs sm:text-sm font-black text-sky-950 dark:text-sky-100">
                                    Terbitkan Tagihan Bulan Mendatang (Jika Belum Ada)
                                </h3>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-sky-900 dark:text-sky-200">
                                <span class="font-bold">Sasaran Generate:</span>
                                <span class="px-2 py-0.5 rounded-lg bg-white/90 dark:bg-slate-900/80 border border-sky-200 dark:border-sky-800 font-extrabold">{{ $unitScopeLabel }}</span>
                                <span class="px-2 py-0.5 rounded-lg bg-white/90 dark:bg-slate-900/80 border border-sky-200 dark:border-sky-800 font-extrabold">{{ $selectedDormitoryName }}</span>
                                <span class="px-2 py-0.5 rounded-lg bg-white/90 dark:bg-slate-900/80 border border-sky-200 dark:border-sky-800 font-extrabold">{{ $generateSourceSummary }}</span>
                                <span class="px-2 py-0.5 rounded-lg bg-white/90 dark:bg-slate-900/80 border border-sky-200 dark:border-sky-800 font-extrabold">{{ $currentMonthLabel }} s.d. {{ $targetPeriodLabel }}</span>
                            </div>
                            <p class="text-[11px] text-sky-800/90 dark:text-sky-300/90 leading-relaxed">
                                Boleh dilewati jika tagihan bulan mendatang sudah diterbitkan lewat menu Keuangan. Target asli masing-masing config iuran tetap dihormati (irisan aman, tidak akan salah tagih antar komplek &amp; anti-dobel).
                            </p>
                        </div>

                        <div class="shrink-0">
                            <button type="button"
                                    wire:click="generateUpcomingBills"
                                    wire:confirm="Terbitkan tagihan mendatang yang belum ada dengan sasaran berikut?&#10;• Unit: {{ $unitScopeLabel }}&#10;• Komplek: {{ $selectedDormitoryName }}&#10;• Sumber: {{ $generateSourceSummary }}&#10;• Periode: {{ $currentMonthLabel }} s.d. {{ $targetPeriodLabel }}&#10;&#10;Target asli setiap config iuran tetap dihormati (irisan aman) dan tagihan yang sudah ada tidak akan diduplikasi."
                                    wire:loading.attr="disabled"
                                    wire:target="generateUpcomingBills"
                                    @disabled($generatableConfigsCount === 0 && !$includeMajek)
                                    class="w-full lg:w-auto px-4 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition-all flex items-center justify-center gap-1.5 disabled:opacity-50 cursor-pointer">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                <span wire:loading.remove wire:target="generateUpcomingBills">Generate ({{ $generateButtonScope }} &bull; s.d. {{ $targetPeriodLabel }})</span>
                                <span wire:loading wire:target="generateUpcomingBills">Menerbitkan Tagihan...</span>
                            </button>
                        </div>
                    </div>

                    @if($lastGenerateInfo)
                        <div class="px-3 py-2 rounded-xl bg-emerald-100/80 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-800 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                            ✅ {{ $lastGenerateInfo }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- LANGKAH 2: PENGATURAN REDAKSI & KOP SURAT F4 --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Langkah 2</span>
                        <h2 class="text-base font-black text-slate-900 dark:text-white">Nomor Surat Gelombang &amp; Redaksi Surat F4</h2>
                    </div>
                    <button type="button"
                            wire:click="$toggle('showLetterEditor')"
                            class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400 hover:underline self-start sm:self-center">
                        {{ $showLetterEditor ? '▲ Sembunyikan Redaksi Lengkap' : '✏️ Edit Kop, Paragraf Pembuka/Penutup & TTD' }}
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Judul Gelombang Arsip *</label>
                        <input type="text" wire:model="title"
                               class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        @error('title') <span class="text-[11px] text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Nomor Surat Bersama (1 Gelombang) *</label>
                        <input type="text" wire:model="letterNumber"
                               class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        @error('letterNumber') <span class="text-[11px] text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Tanggal Surat *</label>
                        <input type="date" wire:model="letterDate"
                               class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Batas Waktu Pelunasan</label>
                        <input type="date" wire:model="dueDate"
                               class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                    </div>
                </div>

                {{-- Opsi Cepat Tampilan Surat F4 (QR Code, Rekening, Cut-off) --}}
                <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 cursor-pointer font-bold text-slate-700 dark:text-slate-200">
                        <input type="checkbox" wire:model="showQrCode" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                        <span>📱 QR Code Portal Wali</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 cursor-pointer font-bold text-slate-700 dark:text-slate-200">
                        <input type="checkbox" wire:model="showPaymentBox" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                        <span>🏦 Kotak Rekening &amp; Cara Bayar</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 cursor-pointer font-bold text-slate-700 dark:text-slate-200">
                        <input type="checkbox" wire:model="showCutoffNote" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                        <span>🕒 Catatan Cut-off Data</span>
                    </label>
                    <span class="px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] font-bold">
                        ✅ Pengesahan Digital QR (Tanpa TTD Basah)
                    </span>
                </div>

                @if($showLetterEditor)
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Baris Atas Kop (Sub-Judul)</label>
                                <input type="text" wire:model="institutionSubtitle" placeholder="PONDOK PESANTREN PUTRA-PUTRI" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Nama Utama Kop (Besar)</label>
                                <input type="text" wire:model="institutionName" placeholder="AL-FITHROH" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Perihal (Hal)</label>
                                <input type="text" wire:model="subject" placeholder="Pemberitahuan" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Alamat &amp; Telp Kop Surat</label>
                            <input type="text" wire:model="institutionAddress" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Paragraf Pembuka (pisahkan 2 paragraf dengan 1 baris kosong)</label>
                                <textarea wire:model="openingText" rows="4" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100"></textarea>
                                <p class="text-[10px] text-slate-400 mt-1">
                                    Placeholder otomatis: <code class="text-emerald-600 dark:text-emerald-400">{nama_santri}</code>, <code class="text-emerald-600 dark:text-emerald-400">{bulan_target}</code>, <code class="text-emerald-600 dark:text-emerald-400">{komplek}</code>, <code class="text-emerald-600 dark:text-emerald-400">{kamar}</code>
                                </p>
                            </div>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Keterangan Bawah Tabel (<span class="font-mono">Ket: ...</span> — Opsional)</label>
                                    <textarea wire:model="tableNote" rows="2" placeholder="Contoh: Khusus kas komplek A, nominal mulai tahun 2025 adalah Rp 5.000..." class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100"></textarea>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Paragraf Penutup</label>
                                    <textarea wire:model="closingText" rows="2" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100"></textarea>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan Cara Pembayaran (Tampil di Kotak Rekening)</label>
                            <textarea wire:model="paymentNotes" rows="2" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        {{-- Pengesahan Digital (Kota & Label Unit Bendahara — Tanpa TTD Manual) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Kota Tanggal Surat</label>
                                <input type="text" wire:model="signatoryCity" placeholder="Bantul" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Label Unit Pengesahan (di atas QR Code)</label>
                                <input type="text" wire:model="signatoryTitle" placeholder="Bendahara Pondok (otomatis Putra/Putri)" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                                <p class="text-[10px] text-slate-400 mt-1">Jika dibiarkan umum (misal "Bendahara Pondok"), PDF otomatis menyesuaikan menjadi <strong>Bendahara Putra</strong> / <strong>Bendahara Putri</strong> sesuai santri.</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- LANGKAH 3: PREVIEW DAFTAR SANTRI & SIMPAN ARSIP --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Langkah 3</span>
                        <h2 class="text-base font-black text-slate-900 dark:text-white">
                            Preview Penerima Surat ({{ $previewSummary['selected_count'] }} / {{ $previewSummary['total_candidates'] }} Santri Aktif)
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Hilangkan centang jika ada santri tertentu yang mendapat dispensasi khusus dan tidak perlu dicetakkan surat.
                        </p>
                    </div>

                    <button type="button"
                            wire:click="saveBatchArchive"
                            wire:loading.attr="disabled"
                            wire:target="saveBatchArchive"
                            @disabled($previewSummary['selected_count'] === 0)
                            class="px-5 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-2xl text-xs sm:text-sm font-black shadow-lg shadow-emerald-600/20 transition-all flex items-center justify-center gap-2 disabled:opacity-40 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        <span wire:loading.remove wire:target="saveBatchArchive">Simpan Arsip &amp; Lanjut Cetak PDF F4 ({{ $previewSummary['selected_count'] }})</span>
                        <span wire:loading wire:target="saveBatchArchive">Menyimpan Arsip Snapshot...</span>
                    </button>
                </div>

                {{-- KPI Ringkasan Preview --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800">
                        <div class="text-[10px] font-extrabold uppercase text-slate-500">Santri Terpilih</div>
                        <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($previewSummary['selected_count']) }}</div>
                        <div class="text-[10px] text-slate-400">dari {{ number_format($previewSummary['total_candidates']) }} kandidat</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200/70 dark:border-rose-900/50">
                        <div class="text-[10px] font-extrabold uppercase text-rose-600 dark:text-rose-400">Bagian A — Tunggakan s.d. {{ $currentMonthLabel }}</div>
                        <div class="text-lg font-black text-rose-700 dark:text-rose-300 mt-0.5">Rp {{ number_format($previewSummary['arrears_total'], 0, ',', '.') }}</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200/70 dark:border-sky-900/50">
                        <div class="text-[10px] font-extrabold uppercase text-sky-600 dark:text-sky-400">Bagian B — Lanjutan s.d. {{ $targetPeriodLabel }}</div>
                        <div class="text-lg font-black text-sky-700 dark:text-sky-300 mt-0.5">Rp {{ number_format($previewSummary['upcoming_total'], 0, ',', '.') }}</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200/70 dark:border-emerald-900/50">
                        <div class="text-[10px] font-extrabold uppercase text-emerald-700 dark:text-emerald-400">Total Pelunasan (A + B)</div>
                        <div class="text-lg font-black text-emerald-800 dark:text-emerald-300 mt-0.5">Rp {{ number_format($previewSummary['grand_total'], 0, ',', '.') }}</div>
                    </div>
                </div>

                {{-- Peringatan Santri dengan Transfer Manual Pending Verifikasi --}}
                @if(($previewSummary['pending_santri_count'] ?? 0) > 0)
                    <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-amber-900 dark:text-amber-200 leading-relaxed">
                            <strong>⏳ Perhatian:</strong> Ada <strong>{{ $previewSummary['pending_santri_count'] }} santri</strong> terpilih yang memiliki pengajuan transfer manual <strong>menunggu verifikasi bendahara</strong>. Sebaiknya verifikasi dulu atau lewati santri tersebut agar tidak tertagih ulang.
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('keuangan.billing', ['tab' => 'transfers']) }}" target="_blank"
                               class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-300 text-[11px] font-extrabold hover:bg-amber-100">
                                Cek Transfer ↗
                            </a>
                            <button type="button"
                                    wire:click="deselectPendingTransferCandidates"
                                    class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-extrabold">
                                Lewati Santri Pending
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Toolbar Filter Cetak Khusus Preview (Kelas, Minimal Total, Cari & Centang) --}}
                <div class="p-3.5 rounded-2xl bg-slate-50/80 dark:bg-slate-950/60 border border-slate-200/70 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">
                            Filter Tampilan &amp; Daftar Cetak Surat <span class="font-normal normal-case text-slate-400">(khusus menyaring penerima surat, tidak memengaruhi Generate)</span>
                        </span>
                        <span wire:loading wire:target="kelasId,minTotal,loadPreview"
                              class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                            Memperbarui daftar...
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
                        <div class="lg:col-span-4">
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">Cari Santri</label>
                            <input type="text"
                                   wire:model.live.debounce.250ms="previewSearch"
                                   placeholder="Nama, NIS, komplek, kamar, atau kelas..."
                                   class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100">
                        </div>

                        <div class="lg:col-span-3">
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">Filter Kelas Madrasah</label>
                            <select wire:model.live="kelasId"
                                    class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-200">
                                <option value="">Semua Kelas</option>
                                @foreach($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">Minimal Total (Rp)</label>
                            <input type="number" wire:model.live.debounce.400ms="minTotal" min="1" step="1000"
                                   class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-200">
                        </div>

                        <div class="lg:col-span-3 flex items-center gap-1.5 justify-end flex-wrap">
                            <button type="button" wire:click="selectAllCandidates" class="px-2.5 py-2 rounded-xl bg-white hover:bg-slate-100 dark:bg-slate-900 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                ✓ Semua
                            </button>
                            <button type="button" wire:click="deselectAllCandidates" class="px-2.5 py-2 rounded-xl bg-white hover:bg-slate-100 dark:bg-slate-900 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                ✕ Batal
                            </button>
                            <button type="button"
                                    wire:click="loadPreview"
                                    wire:loading.attr="disabled"
                                    wire:target="loadPreview"
                                    title="Muat ulang data tagihan terbaru"
                                    class="px-2.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-700 text-white text-[11px] font-extrabold transition-all cursor-pointer disabled:opacity-50">
                                <span wire:loading.remove wire:target="loadPreview">🔄</span>
                                <span wire:loading wire:target="loadPreview">...</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Tabel Kandidat --}}
                @if(empty($filteredCandidates))
                    <div class="py-12 text-center border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">
                        <div class="text-3xl mb-2">🎉</div>
                        <div class="text-sm font-bold text-slate-700 dark:text-slate-300">Tidak ada santri aktif yang memiliki tagihan sesuai filter saat ini.</div>
                        <p class="text-xs text-slate-500 mt-1">Jika tagihan bulan mendatang belum terbit, klik tombol <strong>Generate Tagihan</strong> pada Langkah 1 di atas.</p>
                    </div>
                @else
                    <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-2xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase tracking-wider text-slate-500 font-extrabold">
                                    <th class="py-3 px-3 w-10 text-center">Pilih</th>
                                    <th class="py-3 px-3">Santri</th>
                                    <th class="py-3 px-3">Komplek / Kamar &amp; Kelas</th>
                                    <th class="py-3 px-3 text-right">Bagian A (Tunggakan)</th>
                                    <th class="py-3 px-3 text-right">Bagian B (Mendatang)</th>
                                    <th class="py-3 px-3 text-right">Total Pelunasan</th>
                                    <th class="py-3 px-3 text-center">Rincian</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                                @foreach($filteredCandidates as $c)
                                    @php $isChecked = in_array((string)$c['person_id'], $selectedPersonIds, true); @endphp
                                    <tr wire:key="cand-{{ $c['person_id'] }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 {{ !$isChecked ? 'opacity-50' : '' }}">
                                        <td class="py-2.5 px-3 text-center">
                                            <input type="checkbox"
                                                   wire:click="toggleCandidate('{{ $c['person_id'] }}')"
                                                   {{ $isChecked ? 'checked' : '' }}
                                                   class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-extrabold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                                <span>{{ $c['santri_name'] }}</span>
                                                @if(($c['pending_transfer_count'] ?? 0) > 0)
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300 border border-amber-300 dark:border-amber-800" title="Ada {{ $c['pending_transfer_count'] }} pengajuan transfer manual (Rp {{ number_format((float)$c['pending_transfer_amount'], 0, ',', '.') }}) menunggu verifikasi">
                                                        ⏳ Transfer Pending (Rp {{ number_format((float)$c['pending_transfer_amount'], 0, ',', '.') }})
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-[10px] text-slate-500">
                                                {{ $c['santri_nis'] ?: 'Tanpa NIS' }} &bull; {{ $c['santri_gender'] === 'P' ? 'Putri' : 'Putra' }}
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-semibold text-slate-700 dark:text-slate-300">{{ $c['dormitory_name'] }} — {{ $c['room_name'] }}</div>
                                            <div class="text-[10px] text-slate-500">Kelas: {{ $c['kelas_name'] }}</div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-bold">
                                            @if((float)$c['arrears_total'] <= 0)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">Lunas (Rp 0)</span>
                                            @else
                                                <span class="text-rose-600 dark:text-rose-400">Rp {{ number_format((float)$c['arrears_total'], 0, ',', '.') }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-bold">
                                            @if((float)$c['upcoming_total'] > 0)
                                                <span class="text-sky-700 dark:text-sky-400">Rp {{ number_format((float)$c['upcoming_total'], 0, ',', '.') }}</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-black text-slate-900 dark:text-white">
                                            Rp {{ number_format((float)$c['grand_total'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <button type="button"
                                                    wire:click="inspectCandidate('{{ $c['person_id'] }}')"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-emerald-100 dark:bg-slate-800 dark:hover:bg-emerald-900/40 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                                👁 Lihat
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 2: ARSIP GELOMBANG & CETAK PDF F4                                 --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'archives')
        @if(!$selectedBatch)
            {{-- DAFTAR ARSIP GELOMBANG --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h2 class="text-base font-black text-slate-900 dark:text-white">Arsip Gelombang Surat Tagihan</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Setiap gelombang menyimpan snapshot nominal permanen &amp; memantau progres pelunasan secara real-time.
                        </p>
                    </div>
                    @if($canManageSuratTagihan)
                        <button type="button" wire:click="switchTab('create')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold self-start sm:self-center">
                            + Buat Gelombang Baru
                        </button>
                    @else
                        <span class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-bold self-start sm:self-center">
                            👁️ Mode Lihat &amp; Cetak
                        </span>
                    @endif
                </div>

                @if($batches->isEmpty())
                    <div class="py-14 text-center border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">
                        <div class="text-4xl mb-2">🗂️</div>
                        <div class="text-sm font-bold text-slate-700 dark:text-slate-300">Belum ada arsip gelombang surat tagihan.</div>
                        @if($canManageSuratTagihan)
                            <p class="text-xs text-slate-500 mt-1">Silakan buat gelombang surat pada tab <strong>Buat Gelombang Surat</strong> untuk mulai mencetak PDF F4.</p>
                        @else
                            <p class="text-xs text-slate-500 mt-1">Arsip gelombang surat yang diterbitkan Bendahara akan otomatis muncul di sini untuk dicetak.</p>
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4">
                        @foreach($batches as $b)
                            @php $real = $batchRealizations[$b->id] ?? null; @endphp
                            <div wire:key="batch-card-{{ $b->id }}" class="p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50 hover:border-emerald-400/70 transition-all">
                                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                    <div class="space-y-1.5 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $b->title }}</h3>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                No. {{ $b->letter_number }}
                                            </span>
                                            @if($b->gender_scope)
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ $b->gender_scope === 'P' ? 'bg-pink-100 text-pink-700 dark:bg-pink-950/60 dark:text-pink-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' }}">
                                                    Unit {{ $b->gender_scope === 'P' ? 'Putri' : 'Putra' }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap gap-x-4 gap-y-1">
                                            <span>📅 Tgl Surat: <strong>{{ $b->letter_date?->locale('id')->translatedFormat('d M Y') }}</strong></span>
                                            <span>🎯 Target: <strong>s.d. {{ $b->target_period_label }}</strong></span>
                                            <span>👥 Penerima: <strong>{{ $b->total_recipients }} santri</strong></span>
                                            <span>💰 Total Snapshot: <strong class="text-slate-800 dark:text-slate-200">Rp {{ number_format((float)$b->total_grand_amount, 0, ',', '.') }}</strong></span>
                                        </div>

                                        @if($real)
                                            <div class="pt-1.5 max-w-xl">
                                                <div class="flex items-center justify-between text-[11px] mb-1">
                                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">
                                                        Realisasi Masuk: Rp {{ number_format($real['total_collected'], 0, ',', '.') }} ({{ $real['percent'] }}%)
                                                    </span>
                                                    <span class="text-slate-500">
                                                        ✅ {{ $real['settled_count'] }} Lunas &bull; ⏳ {{ $real['partial_count'] }} Sebagian &bull; {{ $real['unpaid_count'] }} Belum
                                                    </span>
                                                </div>
                                                <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                                    <div class="h-full bg-gradient-to-r from-emerald-500 to-teal-500 rounded-full" style="width: {{ min(100, $real['percent']) }}%"></div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <button type="button"
                                                wire:click="openBatchDetail('{{ $b->id }}')"
                                                class="px-4 py-2 bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white rounded-xl text-xs font-extrabold transition-all">
                                            📂 Buka Arsip &amp; Filter Cetak
                                        </button>
                                        <a href="{{ route('keuangan.surat-tagihan.batch.pdf', $b->id) }}"
                                           target="_blank"
                                           class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold transition-all flex items-center gap-1.5">
                                            <span>🖨️</span>
                                            <span>Cetak Semua F4</span>
                                        </a>
                                        @if($canManageSuratTagihan)
                                            <button type="button"
                                                    wire:click="confirmDeleteBatch('{{ $b->id }}')"
                                                    class="p-2 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-xl transition-all"
                                                    title="Hapus Arsip Gelombang">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            {{-- DETAIL ARSIP GELOMBANG + MONITORING REALISASI + CETAK BATCH PER KOMPLEK/KELAS --}}
            @php
                $perNotice = $selectedBatchRealization['per_notice'] ?? [];
                $pdfParams = array_filter([
                    'dormitory_id' => $archiveDormitoryFilter ?: null,
                    'kelas'        => $archiveKelasFilter ?: null,
                    'only_unpaid'  => $onlyUnpaidPdf ? 1 : null,
                ]);
                $streamPdfUrl   = route('keuangan.surat-tagihan.batch.pdf', array_merge(['batchId' => $selectedBatch->id], $pdfParams));
                $downloadPdfUrl = route('keuangan.surat-tagihan.batch.pdf', array_merge(['batchId' => $selectedBatch->id, 'mode' => 'download'], $pdfParams));
            @endphp

            <div class="space-y-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-sm space-y-5">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <button type="button" wire:click="backToArchiveList" class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400 hover:underline mb-1.5 inline-flex items-center gap-1">
                                ← Kembali ke Daftar Arsip Gelombang
                            </button>
                            <h2 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white">{{ $selectedBatch->title }}</h2>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap gap-x-4 gap-y-1">
                                <span>No. Surat: <strong>{{ $selectedBatch->letter_number }}</strong></span>
                                <span>Cut-off: <strong>{{ $selectedBatch->cutoff_at?->locale('id')->translatedFormat('d M Y H:i') }} WIB</strong></span>
                                <span>Target: <strong>s.d. {{ $selectedBatch->target_period_label }}</strong></span>
                                @if($selectedBatch->due_date)
                                    <span>Batas Lunas: <strong>{{ $selectedBatch->due_date->locale('id')->translatedFormat('d M Y') }}</strong></span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($canManageSuratTagihan)
                                <button type="button"
                                        wire:click="openEditBatchModal"
                                        class="px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-extrabold transition-all flex items-center gap-1.5">
                                    <span>✏️</span>
                                    <span>Edit Redaksi</span>
                                </button>
                            @endif
                            <a href="{{ $streamPdfUrl }}" target="_blank"
                               class="px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-xl text-xs font-black shadow-md transition-all flex items-center gap-1.5">
                                <span>🖨️</span>
                                <span>Preview / Cetak PDF F4 ({{ $printableCount }})</span>
                            </a>
                            <a href="{{ $downloadPdfUrl }}"
                               class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white rounded-xl text-xs font-extrabold transition-all flex items-center gap-1.5">
                                <span>⬇️</span>
                                <span>Unduh PDF F4</span>
                            </a>
                        </div>
                    </div>

                    {{-- Cetak Bertahap Anti-Timeout jika surat > 50 halaman --}}
                    @if($printableCount > 50)
                        @php
                            $perChunk = 50;
                            $totalChunks = (int) ceil($printableCount / $perChunk);
                        @endphp
                        <div class="p-3.5 rounded-2xl bg-sky-50/80 dark:bg-sky-950/25 border border-sky-200/80 dark:border-sky-800/60 space-y-2">
                            <div class="text-xs font-extrabold text-sky-900 dark:text-sky-200">
                                ⚡ Cetak Bertahap Anti-Timeout ({{ $printableCount }} Surat — 50 lembar F4 per file PDF):
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @for($cIdx = 1; $cIdx <= $totalChunks; $cIdx++)
                                    @php
                                        $fromNum = ($cIdx - 1) * $perChunk + 1;
                                        $toNum   = min($printableCount, $cIdx * $perChunk);
                                        $chunkUrl = route('keuangan.surat-tagihan.batch.pdf', array_merge(
                                            ['batchId' => $selectedBatch->id, 'chunk' => $cIdx, 'per_chunk' => $perChunk],
                                            $pdfParams
                                        ));
                                    @endphp
                                    <a href="{{ $chunkUrl }}" target="_blank"
                                       class="px-3 py-1.5 rounded-xl bg-white hover:bg-sky-600 hover:text-white dark:bg-slate-900 dark:hover:bg-sky-600 text-sky-800 dark:text-sky-200 border border-sky-300 dark:border-sky-800 text-[11px] font-extrabold transition-all">
                                        🖨️ Hal {{ $fromNum }}–{{ $toNum }}
                                    </a>
                                @endfor
                            </div>
                        </div>
                    @endif

                    {{-- KPI Realisasi Live --}}
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800">
                            <div class="text-[10px] font-extrabold uppercase text-slate-500">Total Surat Arsip</div>
                            <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ $selectedBatchRealization['total_recipients'] }} Santri</div>
                            <div class="text-[10px] text-slate-500">
                                ✅ {{ $selectedBatchRealization['settled_count'] }} Lunas &bull; ⏳ {{ $selectedBatchRealization['partial_count'] }} Sebagian
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800">
                            <div class="text-[10px] font-extrabold uppercase text-slate-500">Total Snapshot Surat</div>
                            <div class="text-lg font-black text-slate-900 dark:text-white mt-0.5">Rp {{ number_format($selectedBatchRealization['total_snapshot'], 0, ',', '.') }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200/70 dark:border-emerald-900/50">
                            <div class="text-[10px] font-extrabold uppercase text-emerald-700 dark:text-emerald-400">Sudah Masuk (Live)</div>
                            <div class="text-lg font-black text-emerald-800 dark:text-emerald-300 mt-0.5">
                                Rp {{ number_format($selectedBatchRealization['total_collected'], 0, ',', '.') }}
                                <span class="text-xs">({{ $selectedBatchRealization['percent'] }}%)</span>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200/70 dark:border-rose-900/50">
                            <div class="text-[10px] font-extrabold uppercase text-rose-600 dark:text-rose-400">Sisa Belum Lunas (Live)</div>
                            <div class="text-lg font-black text-rose-700 dark:text-rose-300 mt-0.5">Rp {{ number_format($selectedBatchRealization['total_remaining'], 0, ',', '.') }}</div>
                        </div>
                    </div>

                    {{-- Filter Arsip & Filter Batch PDF --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800">
                        <input type="text" wire:model.live.debounce.250ms="archiveSearch" placeholder="Cari nama / NIS / kamar..."
                               class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100">

                        <select wire:model.live="archiveDormitoryFilter"
                                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            <option value="">Semua Komplek (Cetak Semua)</option>
                            @foreach($archiveDormitories as $d)
                                <option value="{{ $d['id'] }}">{{ $d['name'] }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="archiveKelasFilter"
                                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            <option value="">Semua Kelas</option>
                            @foreach($archiveKelasList as $kName)
                                <option value="{{ $kName }}">{{ $kName }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="archiveStatusFilter"
                                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            <option value="all">Semua Status Pelunasan</option>
                            <option value="unpaid">Belum Bayar</option>
                            <option value="partial">Cicilan / Sebagian</option>
                            <option value="settled">Sudah Lunas</option>
                        </select>

                        <label class="flex items-center gap-2 px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 cursor-pointer text-xs font-bold text-slate-700 dark:text-slate-300">
                            <input type="checkbox" wire:model.live="onlyUnpaidPdf" class="w-4 h-4 rounded text-emerald-600">
                            <span>PDF: Hanya Belum Lunas</span>
                        </label>
                    </div>

                    {{-- Tabel Surat Per Santri --}}
                    <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-2xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase tracking-wider text-slate-500 font-extrabold">
                                    <th class="py-3 px-3">Santri</th>
                                    <th class="py-3 px-3">Komplek / Kamar &amp; Kelas</th>
                                    <th class="py-3 px-3 text-right">Snapshot Surat (A + B)</th>
                                    <th class="py-3 px-3 text-right">Sisa Live</th>
                                    <th class="py-3 px-3 text-center">Status Live</th>
                                    <th class="py-3 px-3 text-center">Cetak</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                                @forelse($archiveNotices as $n)
                                    @php
                                        $nr = $perNotice[$n->id] ?? ['remaining' => (float)$n->grand_total, 'status' => 'unpaid', 'paid' => 0];
                                        $waUrl = $noticeService->buildDirectWaUrl($n);
                                    @endphp
                                    <tr wire:key="notice-row-{{ $n->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                        <td class="py-2.5 px-3">
                                            <div class="font-extrabold text-slate-900 dark:text-white">{{ $n->santri_name }}</div>
                                            <div class="text-[10px] text-slate-500">
                                                {{ $n->santri_nis ?: '-' }}
                                                @if($n->guardian_name) &bull; Wali: {{ $n->guardian_name }} @endif
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-semibold text-slate-700 dark:text-slate-300">{{ $n->location_label }}</div>
                                            <div class="text-[10px] text-slate-500">Kelas: {{ $n->kelas_name ?: '-' }}</div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <div class="font-black text-slate-900 dark:text-white">Rp {{ number_format((float)$n->grand_total, 0, ',', '.') }}</div>
                                            <div class="text-[10px] text-slate-500">
                                                A: {{ number_format((float)$n->arrears_total, 0, ',', '.') }} &bull; B: {{ number_format((float)$n->upcoming_total, 0, ',', '.') }}
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-extrabold {{ $nr['remaining'] <= 0 ? 'text-emerald-600' : 'text-rose-600 dark:text-rose-400' }}">
                                            Rp {{ number_format($nr['remaining'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            @if($nr['status'] === 'settled')
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">✅ Lunas</span>
                                            @elseif($nr['status'] === 'partial')
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">⏳ Sebagian</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300">Belum Bayar</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-center text-[11px] text-slate-500">
                                            {{ $n->print_count }}x
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a href="{{ route('keuangan.surat-tagihan.notice.pdf', $n->id) }}"
                                                   target="_blank"
                                                   class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-extrabold">
                                                    🖨️ PDF F4
                                                </a>
                                                @if($waUrl)
                                                    <a href="{{ $waUrl }}"
                                                       target="_blank"
                                                       wire:click="markWaSent('{{ $n->id }}')"
                                                       class="px-2.5 py-1.5 rounded-lg {{ $n->wa_sent_at ? 'bg-teal-100 text-teal-800 dark:bg-teal-950/60 dark:text-teal-300' : 'bg-slate-100 hover:bg-teal-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200' }} text-[11px] font-bold"
                                                       title="Kirim pesan manual via wa.me ({{ $n->guardian_phone }})">
                                                        💬 {{ $n->wa_sent_at ? 'WA ✓' : 'WA' }}
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-10 text-center text-slate-400">
                                            Tidak ada data surat santri yang cocok dengan filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- MODAL INTIP RINCIAN KANDIDAT --}}
    @if($inspectingCandidate)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-lg w-full p-5 sm:p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-600">Preview Rincian Surat F4</span>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $inspectingCandidate['santri_name'] }}</h3>
                        <p class="text-xs text-slate-500">{{ $inspectingCandidate['dormitory_name'] }} — {{ $inspectingCandidate['room_name'] }} &bull; Kelas {{ $inspectingCandidate['kelas_name'] }}</p>
                    </div>
                    <button type="button" wire:click="closeInspectModal" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">✕</button>
                </div>

                <div class="space-y-3 max-h-[60vh] overflow-y-auto text-xs">
                    <div>
                        <div class="font-extrabold text-slate-700 dark:text-slate-200 mb-1.5">A. Kekurangan s.d. {{ $currentMonthLabel }}</div>
                        @if(empty($inspectingCandidate['arrears_summary']))
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 font-semibold">
                                Alhamdulillah, tidak ada tunggakan (Rp 0).
                            </div>
                        @else
                            <div class="space-y-1.5">
                                @foreach($inspectingCandidate['arrears_summary'] as $row)
                                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800">
                                        <div>
                                            <div class="font-bold text-slate-800 dark:text-slate-100">{{ $row['label'] }}</div>
                                            <div class="text-[10px] text-slate-500">{{ $row['period_desc'] }}</div>
                                        </div>
                                        <div class="font-extrabold text-rose-600 dark:text-rose-400 shrink-0">Rp {{ number_format((float)$row['amount'], 0, ',', '.') }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if(!empty($inspectingCandidate['upcoming_summary']))
                        <div>
                            <div class="font-extrabold text-sky-700 dark:text-sky-300 mb-1.5">B. Kewajiban Lanjutan s.d. {{ $targetPeriodLabel }}</div>
                            <div class="space-y-1.5">
                                @foreach($inspectingCandidate['upcoming_summary'] as $row)
                                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200/70 dark:border-sky-900/50">
                                        <div>
                                            <div class="font-bold text-slate-800 dark:text-slate-100">{{ $row['label'] }}</div>
                                            <div class="text-[10px] text-slate-500">{{ $row['period_desc'] }}</div>
                                        </div>
                                        <div class="font-extrabold text-sky-700 dark:text-sky-300 shrink-0">Rp {{ number_format((float)$row['amount'], 0, ',', '.') }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <div class="text-[10px] font-bold uppercase text-slate-500">Total Pelunasan</div>
                        <div class="text-lg font-black text-emerald-700 dark:text-emerald-400">Rp {{ number_format((float)$inspectingCandidate['grand_total'], 0, ',', '.') }}</div>
                    </div>
                    <button type="button" wire:click="closeInspectModal" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-slate-800 text-white text-xs font-extrabold">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL EDIT REDAKSI / NOMOR SURAT ARSIP --}}
    @if($showEditBatchModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-600">Edit Redaksi Arsip</span>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Ubah Nomor Surat, Tanggal &amp; Redaksi F4</h3>
                        <p class="text-[11px] text-slate-500">Nominal &amp; rincian snapshot santri tetap terkunci aman — hanya header, redaksi, dan penandatangan yang diubah.</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" wire:click="applyAlFithrohKopToEdit"
                                class="px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[10px] font-extrabold">
                            🕌 Terapkan Kop Al-Fithroh (Bantul)
                        </button>
                        <button type="button" wire:click="closeEditBatchModal" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">✕</button>
                    </div>
                </div>

                <div class="space-y-3.5 max-h-[65vh] overflow-y-auto pr-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Judul Gelombang *</label>
                            <input type="text" wire:model="editTitle" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Nomor Surat *</label>
                            <input type="text" wire:model="editLetterNumber" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Tanggal Surat *</label>
                            <input type="date" wire:model="editLetterDate" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Batas Waktu Pelunasan</label>
                            <input type="date" wire:model="editDueDate" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Nama Lembaga (Kop) *</label>
                            <input type="text" wire:model="editInstitutionName" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Sub-Judul Kop</label>
                            <input type="text" wire:model="editInstitutionSubtitle" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Perihal *</label>
                        <input type="text" wire:model="editSubject" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Alamat Kop</label>
                        <input type="text" wire:model="editInstitutionAddress" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Paragraf Pembuka *</label>
                        <textarea wire:model="editOpeningText" rows="2" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Paragraf Penutup *</label>
                        <textarea wire:model="editClosingText" rows="2" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Keterangan Bawah Tabel (Ket: ...)</label>
                        <textarea wire:model="editTableNote" rows="2" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan Cara Pembayaran</label>
                        <textarea wire:model="editPaymentNotes" rows="2" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" wire:model="editShowQrCode" class="w-4 h-4 rounded text-emerald-600">
                            <span>📱 QR Code Portal Wali</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" wire:model="editShowPaymentBox" class="w-4 h-4 rounded text-emerald-600">
                            <span>🏦 Kotak Rekening</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" wire:model="editShowCutoffNote" class="w-4 h-4 rounded text-emerald-600">
                            <span>🕒 Catatan Cut-off</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Kota Tanggal Surat *</label>
                            <input type="text" wire:model="editSignatoryCity" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Label Unit Pengesahan (di atas QR) *</label>
                            <input type="text" wire:model="editSignatoryTitle" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2">
                    <button type="button" wire:click="closeEditBatchModal" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
                        Batal
                    </button>
                    <button type="button" wire:click="saveBatchEdits" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                        💾 Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL KONFIRMASI HAPUS ARSIP --}}
    @if($confirmDeleteBatchId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-black text-slate-900 dark:text-white">Hapus Arsip Gelombang Surat?</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Arsip gelombang surat ini akan dipindahkan ke tempat sampah (soft-delete). Data tagihan asli santri di sistem keuangan <strong>tidak ikut terhapus</strong>.
                </p>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" wire:click="cancelDeleteBatch" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteBatch" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold">
                        Ya, Hapus Arsip
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
