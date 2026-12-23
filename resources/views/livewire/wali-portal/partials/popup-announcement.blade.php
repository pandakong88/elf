@if(!empty($waliPopupAnnouncement))
    @php($announcementStorageKey = 'wali-popup-announcement-' . $waliPopupAnnouncement['revision'])
    <div x-data="{
            open: false,
            storageKey: @js($announcementStorageKey),
            init() {
                try {
                    this.open = !window.sessionStorage.getItem(this.storageKey);
                } catch (error) {
                    this.open = true;
                }
            },
            dismiss() {
                try {
                    window.sessionStorage.setItem(this.storageKey, 'seen');
                } catch (error) {}
                this.open = false;
            }
        }"
        @open-wali-announcement.window="open = true"
        class="contents">
        @if($showTrigger ?? false)
            <button type="button" @click="open = true"
                    class="inline-flex items-center gap-1.5 text-xs font-extrabold text-amber-800 dark:text-amber-200 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 px-3 py-2 rounded-2xl shadow-xs hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                <span>Pengumuman</span>
            </button>
        @endif

        <div x-cloak x-show="open" x-transition.opacity
             @keydown.escape.window="dismiss()"
             @click.self="dismiss()"
             class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/70 backdrop-blur-sm p-4">
            <section role="dialog" aria-modal="true" aria-labelledby="wali-popup-announcement-title"
                     class="w-full max-w-lg max-h-[85vh] overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-900/60 shadow-2xl">
                <div class="h-2 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
                <div class="p-5 sm:p-7">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-amber-100 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <span class="text-[10px] font-black uppercase tracking-[0.18em] text-amber-600 dark:text-amber-400">Informasi Portal Wali</span>
                            <h2 id="wali-popup-announcement-title" class="mt-1 text-lg sm:text-xl font-black text-slate-900 dark:text-white leading-snug">{{ $waliPopupAnnouncement['title'] }}</h2>
                        </div>
                        <button type="button" @click="dismiss()" aria-label="Tutup pengumuman"
                                class="w-8 h-8 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="mt-5 max-h-[48vh] overflow-y-auto rounded-2xl bg-slate-50 dark:bg-slate-950/70 border border-slate-100 dark:border-slate-800 p-4 sm:p-5 text-sm text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $waliPopupAnnouncement['message'] }}</div>
                    <button type="button" @click="dismiss()"
                            class="w-full mt-5 px-4 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow-lg shadow-emerald-600/20 transition-colors">
                        Saya mengerti
                    </button>
                </div>
            </section>
        </div>
    </div>
@endif
