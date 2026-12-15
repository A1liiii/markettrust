<!-- Global Floating Chat Widget Experience (MarketTrust Bubble Pop UI) -->
@auth
<!-- 1. Floating Action Bubble Launcher (Sudut Kanan Bawah) -->
<div id="global-dm-floating-launcher"
     class="fixed bottom-6 right-6 z-40 transition-all duration-400 ease-[cubic-bezier(0.16,1,0.3,1)]"
     title="Buka Obrolan Langsung">
    <button type="button"
            id="global-dm-launcher-btn"
            class="dm-floating-launcher relative w-14 h-14 rounded-full text-white flex items-center justify-center cursor-pointer shadow-xl focus:outline-none focus:ring-4 focus:ring-indigo-300/50"
            aria-label="Buka Obrolan">
        <!-- Chat Bubble Icon (saat widget tertutup) -->
        <svg id="global-dm-launcher-icon-chat" class="w-6 h-6 transition-transform duration-300 ease-[cubic-bezier(0.16,1,0.3,1)]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
        </svg>
        <!-- Close / Minimize Icon (saat widget terbuka) -->
        <svg id="global-dm-launcher-icon-close" class="w-6 h-6 hidden transition-transform duration-300 ease-[cubic-bezier(0.16,1,0.3,1)]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
        </svg>
        <!-- Floating unread pulse badge -->
        <span id="global-dm-launcher-badge"
              class="hidden absolute -top-1 -right-1 bg-rose-500 text-white font-bold text-[10px] min-w-5 h-5 px-1.5 rounded-full flex items-center justify-center border-2 border-white shadow-md animate-bounce">
            0
        </span>
    </button>
</div>

<!-- 2. Image Lightbox Modal for Full View Zoom (Hanya aktif saat preview foto diklik) -->
<div id="global-dm-lightbox-modal"
     class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden items-center justify-center p-4 transition-all duration-400 ease-[cubic-bezier(0.16,1,0.3,1)] opacity-0"
     aria-hidden="true">
    <div class="relative max-w-3xl max-h-[90vh] flex flex-col items-center">
        <button type="button"
                id="global-dm-lightbox-close"
                class="absolute -top-10 right-0 p-1.5 rounded-full text-white/80 hover:text-white bg-white/10 hover:bg-white/20 transition duration-200 ease-[cubic-bezier(0.16,1,0.3,1)] cursor-pointer active:scale-95"
                title="Tutup Preview">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
        <img id="global-dm-lightbox-img" src="" alt="Preview Gambar" class="max-h-[80vh] max-w-full rounded-2xl shadow-2xl object-contain border border-white/20 transition-transform duration-400 ease-[cubic-bezier(0.16,1,0.3,1)]">
        <div class="mt-3 flex items-center justify-between w-full px-2 text-white text-xs">
            <span id="global-dm-lightbox-name" class="truncate font-medium text-slate-300 max-w-[70%]"></span>
            <a id="global-dm-lightbox-download" href="#" class="glass-btn-primary text-xs py-1.5 px-3 rounded-xl shrink-0" download>Unduh File</a>
        </div>
    </div>
</div>

<!-- 3. Floating Chat Widget Window (Ringkas, mengambang di pojok kanan bawah, tanpa backdrop pengganggu) -->
<div id="global-dm-drawer"
     class="dm-floating-widget is-closed fixed bottom-24 right-4 sm:right-6 w-[360px] sm:w-[390px] h-[520px] sm:h-[560px] max-h-[calc(100vh-7.5rem)] rounded-3xl shadow-2xl bg-white/98 backdrop-blur-2xl border border-slate-200/90 flex flex-col z-40 overflow-hidden"
     role="dialog"
     aria-modal="false">

    <!-- ========================================== -->
    <!-- VIEW 1: DAFTAR CHAT (Inbox List)           -->
    <!-- ========================================== -->
    <div id="global-dm-inbox-view" class="flex flex-col h-full">
        <!-- Inbox Header -->
        <div class="p-3.5 border-b border-slate-200/80 bg-white/90 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-md shadow-indigo-500/20">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">Pesan</h3>
                        <span id="global-dm-total-unread-badge" class="hidden text-[10px] font-bold px-2 py-0.2 rounded-full bg-indigo-600 text-white shadow-xs">0</span>
                    </div>
                    <p class="text-[10px] text-slate-500 font-medium">Obrolan Aman &bull; MarketTrust</p>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <!-- Close Button -->
                <button type="button"
                        class="global-dm-close-btn p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                        title="Tutup Widget">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Inbox Conversation Items Container -->
        <div id="global-dm-inbox-container" class="dm-chat-scroll flex-1 overflow-y-auto p-3 space-y-2 bg-slate-50/50">
            <!-- Loading Spinner -->
            <div id="global-dm-inbox-loading" class="py-20 text-center text-slate-400">
                <div class="relative w-8 h-8 mx-auto mb-2.5">
                    <div class="w-8 h-8 rounded-full border-2 border-indigo-200 border-t-indigo-600 animate-spin"></div>
                </div>
                <p class="text-xs font-semibold text-slate-600">Memuat obrolan...</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Menyiapkan daftar percakapan</p>
            </div>

            <!-- Empty State -->
            <div id="global-dm-inbox-empty" class="hidden py-16 text-center text-slate-400">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center mx-auto mb-2.5 text-indigo-500 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-800">Belum Ada Percakapan</p>
                <p class="text-[11px] text-slate-500 mt-1 max-w-[220px] mx-auto leading-relaxed">Mulai obrolan dari katalog Marketplace atau thread Forum.</p>
            </div>

            <!-- List Elements Container (Pop Cards) -->
            <div id="global-dm-inbox-list" class="space-y-2"></div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- VIEW 2: RUANG OBROLAN (Active Chat Thread) -->
    <!-- ========================================== -->
    <div id="global-dm-thread-view" class="hidden flex flex-col h-full">
        <!-- Thread Header: Tombol Kembali, Info Lawan Bicara, Minimize & Close -->
        <div class="p-2.5 sm:p-3 border-b border-slate-200/80 bg-white/90 backdrop-blur-md flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <!-- Back to Inbox Button -->
                <button type="button"
                        id="global-dm-back-to-inbox-btn"
                        class="p-1.5 rounded-xl text-slate-500 hover:text-indigo-600 hover:bg-indigo-50/80 transition cursor-pointer shrink-0"
                        title="Kembali ke Daftar Chat">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                <!-- Avatar & Opponent Info -->
                <div id="global-dm-thread-avatar" class="w-8 h-8 rounded-full bg-slate-400 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-xs overflow-hidden">
                    ?
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h3 id="global-dm-thread-username" class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                            @<span>Pengguna</span>
                        </h3>
                        <span id="global-dm-thread-status" class="inline-block w-2 h-2 rounded-full bg-emerald-500 shadow-xs shrink-0" title="Akun Terverifikasi"></span>
                    </div>
                    <p class="text-[10px] text-slate-400 truncate">Terverifikasi &bull; Rekber Trust</p>
                </div>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <!-- Close Button -->
                <button type="button"
                        class="global-dm-close-btn p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                        title="Tutup Widget">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Context Ribbon (Product / Forum Context Preview) -->
        <div id="global-dm-thread-context" class="hidden mx-2.5 mt-2 p-2 rounded-2xl bg-white/95 border border-slate-200/90 shadow-2xs flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span id="global-dm-context-badge" class="font-bold text-[8px] uppercase px-1 py-0.2 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/60 inline-block"></span>
                    <h4 id="global-dm-context-title" class="text-[11px] font-semibold text-slate-800 truncate"></h4>
                </div>
            </div>
            <div id="global-dm-context-price" class="text-[10px] font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded-lg shrink-0"></div>
        </div>

        <!-- Active Agreement Card (Jika percakapan memiliki kesepakatan transaksi) -->
        <div id="global-dm-agreement-card" class="hidden mx-2.5 mt-2 p-3 rounded-2xl bg-gradient-to-br from-white via-indigo-50/40 to-purple-50/40 border border-indigo-200/90 shadow-sm shrink-0 space-y-2.5">
            <!-- Header: Status, Rev, and Title -->
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-7 h-7 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 mb-0.5">
                            <span id="global-dm-agreement-status" class="font-bold text-[9px] uppercase px-1.5 py-0.2 rounded bg-indigo-100 text-indigo-800 border border-indigo-200/70 inline-block">DRAFT</span>
                            <span id="global-dm-agreement-rev" class="font-mono text-[9px] text-slate-500 font-semibold">Rev #1</span>
                        </div>
                        <h4 id="global-dm-agreement-title" class="text-xs font-bold text-slate-900 truncate"></h4>
                    </div>
                </div>
                <a id="global-dm-agreement-action-link" href="#" class="glass-btn-primary text-[9px] py-1 px-2 rounded-lg font-bold shrink-0">
                    Buka Halaman Penuh
                </a>
            </div>

            <!-- Item & Financial Breakdown -->
            <div class="p-2 rounded-xl bg-white/80 border border-slate-200/70 text-[10px] space-y-1">
                <div class="flex items-center justify-between text-slate-600">
                    <span>Harga Transaksi:</span>
                    <span id="global-dm-agr-display-price" class="font-bold text-slate-900">Rp 0</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span>Biaya Rekber:</span>
                    <span id="global-dm-agr-display-fee" class="font-semibold text-slate-700">Rp 0</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span>Total Pembeli:</span>
                    <span id="global-dm-agr-display-total" class="font-bold text-indigo-700">Rp 0</span>
                </div>
                <div class="flex items-center justify-between text-slate-600 pt-1 border-t border-slate-100">
                    <span>Metode & Batas:</span>
                    <span id="global-dm-agr-display-delivery" class="text-slate-700 font-medium">-</span>
                </div>
            </div>

            <!-- Rejection Alert (If Rejected) -->
            <div id="global-dm-agr-rejection-box" class="hidden p-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[10px] space-y-0.5">
                <div class="font-bold flex items-center gap-1 text-rose-700">
                    <svg class="w-3 h-3 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Kesepakatan Ditolak</span>
                </div>
                <p id="global-dm-agr-rejection-text" class="text-rose-700 break-words font-medium"></p>
            </div>

            <!-- Footer Action Buttons: Tolak | Terima di bawah sheet kesepakatan -->
            <div id="global-dm-agr-action-area" class="pt-1.5 border-t border-indigo-100/80">
                <!-- If DRAFT: Recipient actions (Tolak | Terima) -->
                <div id="global-dm-agr-recipient-actions" class="hidden space-y-1.5">
                    <div class="text-[9px] text-slate-500 font-medium flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-pulse"></span>
                        <span>Konfirmasi kesepakatan transaksi:</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button"
                                id="global-dm-card-btn-reject"
                                class="w-full py-1.5 px-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition cursor-pointer flex items-center justify-center gap-1 shadow-xs hover:scale-[1.02]">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Tolak</span>
                        </button>
                        <button type="button"
                                id="global-dm-card-btn-accept"
                                class="w-full py-1.5 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition cursor-pointer flex items-center justify-center gap-1 shadow-xs hover:scale-[1.02]">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Terima</span>
                        </button>
                    </div>
                </div>

                <!-- If DRAFT: Proposer waiting state -->
                <div id="global-dm-agr-proposer-waiting" class="hidden flex items-center justify-between text-[10px] text-amber-800 bg-amber-50/90 border border-amber-200/80 p-2 rounded-xl">
                    <span class="flex items-center gap-1.5 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        <span>Menunggu respon pihak lawan</span>
                    </span>
                    <button type="button" id="global-dm-card-btn-cancel" class="text-rose-600 hover:underline text-[9px] font-bold">Batalkan</button>
                </div>

                <!-- If FINALIZED: Link to transaction -->
                <div id="global-dm-agr-finalized-area" class="hidden">
                    <a id="global-dm-agr-tx-link" href="#" class="w-full py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition flex items-center justify-center gap-1.5 shadow-sm text-center">
                        <span>Arahkan ke Detail Transaksi</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>

                <!-- If REJECTED: Option to propose again -->
                <div id="global-dm-agr-rejected-actions" class="hidden">
                    <button type="button" id="global-dm-agr-repropose-btn" class="w-full py-1.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Ajukan Kesepakatan Baru</span>
                    </button>
                </div>
            </div>

            <!-- Inline Rejection Form Area (When Tolak is clicked) -->
            <div id="global-dm-reject-input-area" class="hidden p-2.5 rounded-xl bg-rose-50/95 border border-rose-200 text-rose-900 space-y-2">
                <div class="flex items-center justify-between text-[11px] font-bold text-rose-800">
                    <span>Sebutkan Alasan Penolakan:</span>
                    <button type="button" id="global-dm-cancel-reject-box-btn" class="text-slate-400 hover:text-slate-600 text-xs">✕</button>
                </div>
                <textarea id="global-dm-reject-reason-input"
                          rows="2"
                          placeholder="Tulis alasan penolakan (misal: harga kurang cocok, ingin waktu pengiriman lebih cepat)..."
                          class="w-full p-2 text-xs bg-white rounded-lg border border-rose-300 focus:ring-1 focus:ring-rose-500 focus:outline-none"></textarea>
                <div class="flex justify-end gap-1.5">
                    <button type="button" id="global-dm-dismiss-reject-btn" class="px-2 py-1 text-[10px] rounded-lg border border-slate-200 bg-white text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="button" id="global-dm-submit-reject-btn" class="px-3 py-1 text-[10px] rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-xs cursor-pointer">Kirim Penolakan</button>
                </div>
            </div>
        </div>

        <!-- In-Chat Agreement Sheet Form (Collapsible inside Thread View) -->
        <div id="global-dm-inchat-sheet" class="hidden mx-2 mt-1.5 p-2.5 rounded-2xl bg-white border border-indigo-200 shadow-md shrink-0 space-y-1.5 max-h-[72vh] overflow-y-auto z-20">
            <!-- Sheet Header (Ultra Compact) -->
            <div class="flex items-center justify-between pb-1.5 border-b border-slate-100">
                <div class="flex items-center gap-1.5 min-w-0">
                    <div class="w-5 h-5 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h4 class="text-[11px] font-bold text-slate-900 leading-none">Lembar Kesepakatan</h4>
                        <p class="text-[8px] text-slate-400 mt-0.5 truncate">Isi rincian transaksi rekber di dalam chat ini</p>
                    </div>
                </div>
                <button type="button" id="global-dm-close-inchat-sheet-btn" class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer" title="Tutup">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- STEP 1: Input Form (Compact) -->
            <div id="global-dm-sheet-step-1" class="space-y-1.5 text-[10px]">
                <!-- Role Toggle (Compact Segmented) -->
                <div>
                    <div class="grid grid-cols-2 gap-1 p-0.5 rounded-lg bg-slate-100 border border-slate-200/80">
                        <label class="flex items-center justify-center gap-1.5 py-1 px-2 rounded-md cursor-pointer text-[10px] font-semibold text-slate-700 has-[:checked]:bg-white has-[:checked]:text-indigo-700 has-[:checked]:shadow-2xs transition">
                            <input type="radio" name="global_dm_sheet_role" value="BUYER" checked class="text-indigo-600 w-3 h-3">
                            <span>Saya Pembeli</span>
                        </label>
                        <label class="flex items-center justify-center gap-1.5 py-1 px-2 rounded-md cursor-pointer text-[10px] font-semibold text-slate-700 has-[:checked]:bg-white has-[:checked]:text-indigo-700 has-[:checked]:shadow-2xs transition">
                            <input type="radio" name="global_dm_sheet_role" value="SELLER" class="text-indigo-600 w-3 h-3">
                            <span>Saya Penjual</span>
                        </label>
                    </div>
                </div>

                <!-- Product Variant Select (Auto-filled from Forum Post) -->
                <div>
                    <label for="global-dm-sheet-variant" class="block text-[9px] font-bold text-slate-600 mb-0.5 flex items-center justify-between">
                        <span>Varian Produk Digital:</span>
                        <span class="text-indigo-600 font-normal text-[8px] flex items-center gap-0.5">
                            <svg class="w-2.5 h-2.5 text-indigo-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            Otomatis terisi
                        </span>
                    </label>
                    <select id="global-dm-sheet-variant" class="glass-input text-[10px] w-full py-1 px-2 rounded-lg font-medium leading-tight">
                        <option value="">Memuat daftar varian...</option>
                    </select>
                </div>

                <!-- Item Title -->
                <div>
                    <label for="global-dm-sheet-title" class="block text-[9px] font-bold text-slate-600 mb-0.5">Judul Kesepakatan:</label>
                    <input type="text" id="global-dm-sheet-title" placeholder="Contoh: 1120 VP Valorant Legal Fast" class="glass-input text-[10px] w-full py-1 px-2 rounded-lg">
                </div>

                <!-- Item Description -->
                <div>
                    <label for="global-dm-sheet-desc" class="block text-[9px] font-bold text-slate-600 mb-0.5">Rincian & Ketentuan:</label>
                    <textarea id="global-dm-sheet-desc" rows="1" placeholder="Ketentuan spesifikasi, akun, garansi..." class="glass-input text-[10px] w-full py-1 px-2 rounded-lg resize-none"></textarea>
                </div>

                <!-- Delivery Method & Minutes Grid -->
                <div class="grid grid-cols-2 gap-1.5">
                    <div>
                        <label for="global-dm-sheet-delivery-method" class="block text-[9px] font-bold text-slate-600 mb-0.5">Penyerahan:</label>
                        <select id="global-dm-sheet-delivery-method" class="glass-input text-[9px] w-full py-1 px-1.5 rounded-lg">
                            <option value="DIRECT_CHAT">Chat DM</option>
                            <option value="INSTANT">Instant Code</option>
                        </select>
                    </div>
                    <div>
                        <label for="global-dm-sheet-delivery-time" class="block text-[9px] font-bold text-slate-600 mb-0.5">Estimasi (Menit):</label>
                        <input type="number" id="global-dm-sheet-delivery-time" value="60" min="1" max="10080" class="glass-input text-[9px] w-full py-1 px-1.5 rounded-lg">
                    </div>
                </div>

                <!-- Price & Fee Type Grid -->
                <div class="grid grid-cols-2 gap-1.5">
                    <div>
                        <label for="global-dm-sheet-price" class="block text-[9px] font-bold text-slate-600 mb-0.5">Harga Dasar (Rp):</label>
                        <input type="number" id="global-dm-sheet-price" min="5000" step="1000" placeholder="50000" class="glass-input text-[10px] font-bold text-slate-900 w-full py-1 px-2 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-600 mb-0.5">Beban Biaya Rekber:</label>
                        <div class="grid grid-cols-2 gap-1 p-0.5 rounded-lg bg-slate-100 border border-slate-200/80">
                            <label class="flex items-center justify-center gap-1 py-0.5 px-1 rounded cursor-pointer text-[8px] font-semibold text-slate-700 has-[:checked]:bg-white has-[:checked]:text-indigo-700 has-[:checked]:shadow-2xs transition">
                                <input type="radio" name="global_dm_sheet_fee" value="EXCLUDE" checked class="text-indigo-600 w-2.5 h-2.5">
                                <span>Pembeli</span>
                            </label>
                            <label class="flex items-center justify-center gap-1 py-0.5 px-1 rounded cursor-pointer text-[8px] font-semibold text-slate-700 has-[:checked]:bg-white has-[:checked]:text-indigo-700 has-[:checked]:shadow-2xs transition">
                                <input type="radio" name="global_dm_sheet_fee" value="INCLUDE" class="text-indigo-600 w-2.5 h-2.5">
                                <span>Penjual</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Live Fee Preview (Ultra Sleek 3-Column Bar) -->
                <div class="p-1.5 rounded-xl bg-gradient-to-r from-indigo-50/80 via-slate-50 to-purple-50/70 border border-indigo-100 grid grid-cols-3 gap-1 text-center shadow-2xs">
                    <div>
                        <span class="text-slate-500 block text-[8px] uppercase tracking-wider font-semibold">Fee (1.5%)</span>
                        <span id="global-dm-sheet-fee-calc" class="font-bold text-slate-800 text-[10px]">Rp 0</span>
                    </div>
                    <div class="border-x border-slate-200/60 px-1">
                        <span class="text-indigo-600 block text-[8px] uppercase tracking-wider font-semibold">Total Bayar</span>
                        <span id="global-dm-sheet-buyer-calc" class="font-bold text-indigo-700 text-[10px]">Rp 0</span>
                    </div>
                    <div>
                        <span class="text-emerald-600 block text-[8px] uppercase tracking-wider font-semibold">Net Penjual</span>
                        <span id="global-dm-sheet-seller-calc" class="font-bold text-emerald-700 text-[10px]">Rp 0</span>
                    </div>
                </div>

                <!-- Next button to Step 2 Review -->
                <div class="pt-0.5">
                    <button type="button" id="global-dm-sheet-to-step2-btn" class="w-full py-1.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-[10px] transition flex items-center justify-center gap-1 shadow-xs cursor-pointer hover:scale-[1.01]">
                        <span>Periksa & Konfirmasi Data</span>
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            <!-- STEP 2: Konfirmasi / Check Data (Compact) -->
            <div id="global-dm-sheet-step-2" class="hidden space-y-1.5 text-[10px]">
                <div class="p-2 rounded-xl bg-indigo-50/80 border border-indigo-200/80 text-indigo-900 text-[10px]">
                    <div class="font-bold flex items-center gap-1 mb-0.5">
                        <svg class="w-3 h-3 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Konfirmasi Data Kesepakatan</span>
                    </div>
                    <p class="text-[9px] text-indigo-700 leading-tight">Periksa rincian sebelum diajukan ke pihak lawan.</p>
                </div>

                <div class="p-2 rounded-xl bg-slate-50 border border-slate-200 text-[9px] space-y-1">
                    <div class="flex justify-between pb-0.5 border-b border-slate-200/60">
                        <span class="text-slate-500">Peran:</span>
                        <span id="global-dm-review-role" class="font-bold text-slate-800">Pembeli</span>
                    </div>
                    <div class="flex justify-between pb-0.5 border-b border-slate-200/60">
                        <span class="text-slate-500">Judul Item:</span>
                        <span id="global-dm-review-title" class="font-semibold text-slate-800 truncate max-w-[170px]">-</span>
                    </div>
                    <div class="flex justify-between pb-0.5 border-b border-slate-200/60">
                        <span class="text-slate-500">Harga Pokok:</span>
                        <span id="global-dm-review-price" class="font-bold text-slate-800">Rp 0</span>
                    </div>
                    <div class="flex justify-between pb-0.5 border-b border-slate-200/60">
                        <span class="text-slate-500">Total Pembayaran:</span>
                        <span id="global-dm-review-total" class="font-bold text-indigo-700">Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Penyerahan:</span>
                        <span id="global-dm-review-delivery" class="text-slate-700 font-medium">-</span>
                    </div>
                </div>

                <label class="flex items-start gap-1.5 p-1.5 rounded-lg bg-slate-50 border border-slate-200/80 cursor-pointer text-[9px] text-slate-700">
                    <input type="checkbox" id="global-dm-review-check" class="rounded text-indigo-600 mt-0.5 w-3 h-3">
                    <span class="leading-tight">Saya menyatakan data di atas sudah benar dan siap diajukan.</span>
                </label>

                <div class="flex items-center gap-1.5 pt-0.5">
                    <button type="button" id="global-dm-sheet-back-step1-btn" class="w-1/3 py-1.5 px-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold text-[10px] cursor-pointer">
                        Kembali
                    </button>
                    <button type="button" id="global-dm-sheet-submit-btn" disabled class="w-2/3 py-1.5 px-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-[10px] transition flex items-center justify-center gap-1 shadow-xs cursor-pointer">
                        <span>Ajukan Kesepakatan</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Chat Stream (Message Bubbles) -->
        <div id="global-dm-thread-messages" class="dm-chat-scroll flex-1 p-3 overflow-y-auto space-y-2.5 min-h-0 bg-slate-50/40">
            <!-- Thread Loading -->
            <div id="global-dm-thread-loading" class="h-full flex items-center justify-center py-16 text-slate-400">
                <div class="text-center">
                    <div class="w-7 h-7 rounded-full border-2 border-indigo-200 border-t-indigo-600 animate-spin mx-auto mb-2"></div>
                    <p class="text-xs font-semibold text-slate-600">Memuat pesan...</p>
                </div>
            </div>

            <!-- Empty Chat State -->
            <div id="global-dm-thread-empty" class="hidden text-center py-12 text-slate-400">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center mx-auto mb-2 text-indigo-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-700">Belum ada pesan.</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Kirim pesan pertama atau gunakan template.</p>
            </div>

            <!-- Message List Container -->
            <div id="global-dm-thread-message-list" class="space-y-2.5"></div>
        </div>

        <!-- Bottom Controls & Input Area -->
        <div class="p-2.5 border-t border-slate-200/80 bg-white/95 backdrop-blur-md shrink-0">
            <!-- Action Bar Above Template Pesan: Button Buat Kesepakatan -->
            <div id="global-dm-agreement-trigger-bar" class="hidden mb-2">
                <button type="button"
                        id="global-dm-btn-open-agreement-sheet"
                        class="w-full flex items-center justify-center gap-1.5 py-1.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm transition cursor-pointer hover:shadow-md">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Buat Kesepakatan</span>
                </button>
            </div>

            <!-- Quick Message Templates -->
            <div class="mb-1.5 flex items-center justify-between text-xs">
                <div class="relative inline-block text-left" id="global-dm-template-wrapper">
                    <button type="button"
                            id="global-dm-template-btn"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-slate-600 hover:text-indigo-600 bg-slate-100 hover:bg-indigo-50 border border-slate-200/80 transition text-[10px] font-semibold cursor-pointer">
                        <svg class="w-3 h-3 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span>Template Pesan</span>
                        <svg class="w-2.5 h-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="global-dm-template-menu" class="hidden absolute left-0 bottom-full mb-1.5 w-64 rounded-2xl bg-white shadow-xl border border-slate-200/90 p-1.5 z-50 space-y-0.5">
                        <div class="px-2 py-0.5 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Pilih template pesan</div>
                        <button type="button" class="global-dm-template-item w-full text-left px-2 py-1 text-xs rounded-xl text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 transition font-medium" data-text="Halo, apakah produk/postingan ini masih tersedia?">
                            "Halo, apakah masih tersedia?"
                        </button>
                        <button type="button" class="global-dm-template-item w-full text-left px-2 py-1 text-xs rounded-xl text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 transition font-medium" data-text="Halo, saya berminat dengan penawaran ini. Apakah harga masih bisa dinegosiasikan?">
                            "Apakah harga masih bisa dinegosiasikan?"
                        </button>
                        <button type="button" class="global-dm-template-item w-full text-left px-2 py-1 text-xs rounded-xl text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 transition font-medium" data-text="Halo, bagaimana spesifikasi dan ketentuan penyerahannya?">
                            "Bagaimana ketentuan penyerahannya?"
                        </button>
                        <button type="button" class="global-dm-template-item w-full text-left px-2 py-1 text-xs rounded-xl text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 transition font-medium" data-text="Halo, saya ingin mengajukan lembar kesepakatan transaksi rekber untuk ini.">
                            "Saya ingin ajukan kesepakatan rekber."
                        </button>
                    </div>
                </div>

                <span class="text-[9px] text-slate-400">
                    <kbd class="px-1 py-0.2 rounded bg-slate-100 border border-slate-200 text-[9px] font-mono text-slate-500">Enter</kbd> kirim
                </span>
            </div>

            <!-- Error Alert Banner -->
            <div id="global-dm-error-alert" class="hidden mb-1.5 items-center justify-between px-2.5 py-1.5 bg-rose-50/95 border border-rose-200/90 rounded-xl text-xs text-rose-800 shadow-2xs">
                <div class="flex items-center gap-1.5 min-w-0">
                    <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="global-dm-error-message" class="font-medium text-[11px] leading-tight break-words"></span>
                </div>
                <button type="button" id="global-dm-dismiss-error-btn" class="p-0.5 text-rose-400 hover:text-rose-600 transition ml-1 rounded hover:bg-rose-100 shrink-0" title="Tutup peringatan">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Attachment Badge Pill -->
            <div id="global-dm-attachment-badge" class="hidden mb-1.5 items-center justify-between px-2.5 py-1 bg-indigo-50/90 border border-indigo-200/80 rounded-xl text-xs text-indigo-700 shadow-2xs">
                <div class="flex items-center gap-1.5 truncate">
                    <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                    </svg>
                    <span id="global-dm-attachment-name" class="font-medium truncate text-[11px]">dokumen.pdf</span>
                    <span id="global-dm-attachment-size" class="text-indigo-500 text-[9px] shrink-0"></span>
                </div>
                <button type="button" id="global-dm-remove-attachment-btn" class="p-0.5 text-slate-400 hover:text-rose-600 transition ml-1 rounded hover:bg-rose-50" title="Hapus lampiran">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Message Form -->
            <form id="global-dm-form" enctype="multipart/form-data" data-allow-double-submit>
                <input type="file"
                       name="attachment"
                       id="global-dm-file-input"
                       class="hidden"
                       accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">

                <div class="flex items-end gap-1.5">
                    <button type="button"
                            id="global-dm-attach-btn"
                            class="p-2 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50 text-slate-500 hover:text-indigo-600 transition shrink-0 cursor-pointer shadow-2xs"
                            title="Lampirkan Gambar atau PDF (Maks. 5 MB)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                        </svg>
                    </button>

                    <div class="flex-1">
                        <textarea
                            name="content"
                            id="global-dm-textarea"
                            rows="1"
                            placeholder="Tulis pesan..."
                            class="glass-input resize-none w-full text-xs py-2 px-3 rounded-xl focus:ring-2 focus:ring-indigo-500 leading-relaxed"></textarea>
                    </div>

                    <!-- Forward Send Button -->
                    <button type="submit"
                            id="global-dm-submit-btn"
                            class="dm-floating-launcher p-2 shrink-0 inline-flex items-center justify-center cursor-pointer text-white rounded-xl shadow-xs"
                            title="Kirim Pesan">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.125A59.769 59.769 0 0121.485 12 59.768 59.768 0 013.27 20.875L5.999 12zm0 0h7.5"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const drawer = document.getElementById('global-dm-drawer');
    const floatingLauncher = document.getElementById('global-dm-floating-launcher');
    const launcherBtn = document.getElementById('global-dm-launcher-btn');
    const launcherIconChat = document.getElementById('global-dm-launcher-icon-chat');
    const launcherIconClose = document.getElementById('global-dm-launcher-icon-close');
    const launcherBadge = document.getElementById('global-dm-launcher-badge');
    const closeBtns = document.querySelectorAll('.global-dm-close-btn');
    const minimizeBtns = document.querySelectorAll('.global-dm-minimize-btn');

    // Inbox View Elements
    const inboxView = document.getElementById('global-dm-inbox-view');
    const inboxList = document.getElementById('global-dm-inbox-list');
    const inboxLoading = document.getElementById('global-dm-inbox-loading');
    const inboxEmpty = document.getElementById('global-dm-inbox-empty');
    const totalUnreadBadge = document.getElementById('global-dm-total-unread-badge');

    // Thread View Elements
    const threadView = document.getElementById('global-dm-thread-view');
    const backToInboxBtn = document.getElementById('global-dm-back-to-inbox-btn');
    const threadAvatar = document.getElementById('global-dm-thread-avatar');
    const threadUsername = document.getElementById('global-dm-thread-username');
    const threadStatus = document.getElementById('global-dm-thread-status');
    const threadContext = document.getElementById('global-dm-thread-context');
    const contextBadge = document.getElementById('global-dm-context-badge');
    const contextTitle = document.getElementById('global-dm-context-title');
    const contextPrice = document.getElementById('global-dm-context-price');
    const messagesContainer = document.getElementById('global-dm-thread-messages');
    const messageList = document.getElementById('global-dm-thread-message-list');
    const threadLoading = document.getElementById('global-dm-thread-loading');
    const threadEmpty = document.getElementById('global-dm-thread-empty');
    const form = document.getElementById('global-dm-form');
    const textarea = document.getElementById('global-dm-textarea');
    const submitBtn = document.getElementById('global-dm-submit-btn');
    const fileInput = document.getElementById('global-dm-file-input');
    const attachBtn = document.getElementById('global-dm-attach-btn');
    const attachBadge = document.getElementById('global-dm-attachment-badge');
    const attachName = document.getElementById('global-dm-attachment-name');
    const attachSize = document.getElementById('global-dm-attachment-size');
    const removeAttachBtn = document.getElementById('global-dm-remove-attachment-btn');
    const drawerErrorAlert = document.getElementById('global-dm-error-alert');
    const drawerErrorMessage = document.getElementById('global-dm-error-message');
    const drawerDismissErrorBtn = document.getElementById('global-dm-dismiss-error-btn');
    const templateBtn = document.getElementById('global-dm-template-btn');
    const templateMenu = document.getElementById('global-dm-template-menu');

    const inboxApiUrl = @json(route('conversations.index'));
    const csrfToken = @json(csrf_token());
    const dmUserId = @json(auth()->id());
    const INBOX_CACHE_KEY = dmUserId ? `mt_inbox_${dmUserId}` : null;
    const THREAD_CACHE_PREFIX = dmUserId ? `mt_thread_${dmUserId}_` : null;
    const MAX_CACHED_THREADS = 5;

    let inboxCache = null;
    let isLoadingInbox = false;
    const threadCache = {};
    const threadPrefetching = new Set();

    function readJsonStorage(key) {
        if (!key) return null;
        try {
            const raw = sessionStorage.getItem(key);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function writeJsonStorage(key, value) {
        if (!key || !value) return;
        try {
            sessionStorage.setItem(key, JSON.stringify(value));
        } catch (e) {
            // Ignore quota errors
        }
    }

    function saveThreadCache(convId, payload) {
        if (!convId || !payload) return;
        threadCache[convId] = payload;
        if (!THREAD_CACHE_PREFIX) return;
        try {
            const key = `${THREAD_CACHE_PREFIX}${convId}`;
            const indexKey = `${THREAD_CACHE_PREFIX}index`;
            let recentIds = readJsonStorage(indexKey) || [];
            recentIds = recentIds.filter(id => String(id) !== String(convId));
            recentIds.unshift(String(convId));
            while (recentIds.length > MAX_CACHED_THREADS) {
                const evicted = recentIds.pop();
                sessionStorage.removeItem(`${THREAD_CACHE_PREFIX}${evicted}`);
            }
            writeJsonStorage(indexKey, recentIds);
            writeJsonStorage(key, payload);
        } catch (e) {
            // Ignore storage errors
        }
    }

    function getThreadCache(convId) {
        if (!convId) return null;
        if (threadCache[convId]) return threadCache[convId];
        if (!THREAD_CACHE_PREFIX) return null;
        const stored = readJsonStorage(`${THREAD_CACHE_PREFIX}${convId}`);
        if (stored) {
            threadCache[convId] = stored;
        }
        return stored;
    }

    function appendMessageToCache(convId, msg) {
        if (!convId || !msg) return;
        const cached = getThreadCache(convId);
        if (!cached) return;
        if (!Array.isArray(cached.messages)) cached.messages = [];
        if (cached.messages.some(m => Number(m.message_id) === Number(msg.message_id))) return;
        cached.messages.push(msg);
        if (cached.messages.length > 40) {
            cached.messages = cached.messages.slice(-40);
        }
        saveThreadCache(convId, cached);
    }

    function clearAllDmCaches() {
        try {
            if (INBOX_CACHE_KEY) sessionStorage.removeItem(INBOX_CACHE_KEY);
            if (THREAD_CACHE_PREFIX) {
                const toRemove = [];
                for (let i = 0; i < sessionStorage.length; i++) {
                    const k = sessionStorage.key(i);
                    if (k && k.startsWith(THREAD_CACHE_PREFIX)) {
                        toRemove.push(k);
                    }
                }
                toRemove.forEach(k => sessionStorage.removeItem(k));
            }
        } catch (e) {}
    }

    async function prefetchThread(convId) {
        if (!convId || threadPrefetching.has(String(convId)) || getThreadCache(convId)) return;
        threadPrefetching.add(String(convId));
        try {
            const res = await fetch(`/conversations/${convId}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!res.ok) return;
            const data = await res.json();
            saveThreadCache(convId, data);
        } catch (e) {
            // Silent prefetch error
        } finally {
            threadPrefetching.delete(String(convId));
        }
    }

    let activeConversationId = null;
    let syncUrl = null;
    let sendUrl = null;
    let lastMessageId = 0;
    let syncTimer = null;
    let isSubmitting = false;
    let currentAgreementData = null;
    let currentThreadData = null;
    let currentFeeCalculated = { base_price: 0, fee_amount: 0, buyer_total: 0, seller_net: 0 };

    // Helper functions for drawer in-page error alert
    function showDrawerError(msg) {
        if (drawerErrorMessage && drawerErrorAlert) {
            drawerErrorMessage.textContent = msg;
            drawerErrorAlert.classList.remove('hidden');
            drawerErrorAlert.classList.add('flex');
        }
    }

    function hideDrawerError() {
        if (drawerErrorAlert) {
            drawerErrorAlert.classList.add('hidden');
            drawerErrorAlert.classList.remove('flex');
        }
    }

    if (drawerDismissErrorBtn) {
        drawerDismissErrorBtn.addEventListener('click', hideDrawerError);
    }

    // Checkmark templates: Single tick (✓) for sent, Double tick (✓✓) for read
    const singleTickHtml = `
        <span class="text-slate-400 inline-flex items-center gap-0.5 text-[9px]">
            <svg class="w-3 h-3 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>Terkirim</span>
        </span>
    `;

    const doubleTickHtml = `
        <span class="text-indigo-600 font-semibold inline-flex items-center gap-0.5 text-[9px]">
            <svg class="w-3 h-3 text-indigo-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2 13l4.5 4.5L17 7"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 13l4.5 4.5L22 7"/>
            </svg>
            <span>Dibaca</span>
        </span>
    `;

    function scrollToBottom() {
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
    }

    function updateLauncherIcon(isOpen) {
        if (!launcherIconChat || !launcherIconClose) return;
        if (isOpen) {
            launcherIconChat.classList.add('hidden');
            launcherIconClose.classList.remove('hidden');
        } else {
            launcherIconChat.classList.remove('hidden');
            launcherIconClose.classList.add('hidden');
        }
    }

    // Open Floating Widget
    window.openGlobalDmDrawer = function(convId = null) {
        if (!drawer) return;
        drawer.classList.remove('is-closed');
        drawer.classList.add('is-open');
        updateLauncherIcon(true);

        if (convId) {
            openThread(convId);
        } else {
            showInboxView();
        }
    };

    // Close / Minimize Floating Widget
    window.closeGlobalDmDrawer = function() {
        if (!drawer) return;
        drawer.classList.remove('is-open');
        drawer.classList.add('is-closed');
        updateLauncherIcon(false);

        if (syncTimer) {
            clearInterval(syncTimer);
            syncTimer = null;
        }
    };

    window.minimizeGlobalDmDrawer = window.closeGlobalDmDrawer;

    // Toggle when clicking circular launcher button
    if (launcherBtn) {
        launcherBtn.addEventListener('click', function() {
            if (drawer && drawer.classList.contains('is-open')) {
                window.closeGlobalDmDrawer();
            } else {
                window.openGlobalDmDrawer(null);
            }
        });
    }

    closeBtns.forEach(btn => btn.addEventListener('click', window.closeGlobalDmDrawer));
    minimizeBtns.forEach(btn => btn.addEventListener('click', window.minimizeGlobalDmDrawer));

    if (backToInboxBtn) {
        backToInboxBtn.addEventListener('click', function() {
            showInboxView();
        });
    }

    // Show View 1: Inbox
    function showInboxView() {
        if (syncTimer) {
            clearInterval(syncTimer);
            syncTimer = null;
        }
        threadView.classList.add('hidden');
        inboxView.classList.remove('hidden');
        loadInboxList();
    }

    // Render Inbox payload into DOM (used by both cache & live fetch)
    function renderInboxPayload(data) {
        if (!data) return;
        if (inboxLoading) inboxLoading.classList.add('hidden');

        // Update badge counters
        const unreadCount = data.total_unread || 0;
        if (unreadCount > 0) {
            totalUnreadBadge.textContent = unreadCount;
            totalUnreadBadge.classList.remove('hidden');
            if (launcherBadge) {
                launcherBadge.textContent = unreadCount;
                launcherBadge.classList.remove('hidden');
            }
            if (launcherBtn) launcherBtn.classList.add('has-unread');
        } else {
            totalUnreadBadge.classList.add('hidden');
            if (launcherBadge) launcherBadge.classList.add('hidden');
            if (launcherBtn) launcherBtn.classList.remove('has-unread');
        }

        if (!inboxList) return;
        inboxList.innerHTML = '';

        if (!data.conversations || data.conversations.length === 0) {
            if (inboxEmpty) inboxEmpty.classList.remove('hidden');
            return;
        }
        if (inboxEmpty) inboxEmpty.classList.add('hidden');

        data.conversations.forEach(conv => {
            const item = document.createElement('div');
            item.className = 'dm-bubble-pop-card p-2.5 flex items-center justify-between gap-2.5';
            item.setAttribute('data-conv-id', conv.conversation_id);

            const otherUsername = conv.other_user?.username || '';
            const avatarHtml = window.MarketTrustAvatar
                ? window.MarketTrustAvatar.renderHtml(otherUsername, conv.other_user?.avatar_url, {
                    size: 'w-9 h-9',
                    textSize: 'text-xs',
                    extraClass: 'shadow-xs mt-0.5',
                    fallback: '?',
                })
                : `<div class="w-9 h-9 rounded-full text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-xs mt-0.5" style="${conv.other_user?.avatar_style || 'background: linear-gradient(135deg, #4f46e5, #6366f1);'}">${conv.other_user?.avatar_initial || '?'}</div>`;
            const unreadPill = conv.unread_count > 0
                ? `<span class="bg-gradient-to-r from-indigo-600 to-violet-600 text-white text-[9px] font-bold px-2 py-0.2 rounded-full shrink-0 shadow-xs">${conv.unread_count}</span>`
                : '';

            const badgeBg = conv.context_type === 'MARKETPLACE'
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200/60'
                : (conv.context_type === 'FORUM' ? 'bg-purple-50 text-purple-700 border-purple-200/60' : 'bg-indigo-50 text-indigo-700 border-indigo-200/60');
            const contextLabel = conv.context_type === 'AGREEMENT' ? 'KESEPAKATAN' : conv.context_type;

            item.innerHTML = `
                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                    ${avatarHtml}
                    <div class="min-w-0 flex-1">
                        <div class="flex items-baseline justify-between gap-1.5 min-w-0 w-full mb-0.5">
                            <span class="font-bold text-xs text-slate-900 truncate flex-1">@${conv.other_user?.username || 'Pengguna'}</span>
                            <span class="text-[9px] text-slate-400 shrink-0 ml-1">${conv.updated_at || ''}</span>
                        </div>
                        <div class="flex items-center gap-1.5 min-w-0 mb-1">
                            <span class="text-[8px] uppercase font-bold px-1.5 py-0.2 rounded border ${badgeBg} shrink-0">
                                ${contextLabel}
                            </span>
                            ${conv.context_title && conv.context_title !== 'Percakapan Pribadi' ? `
                                <span class="text-[9px] text-slate-500 font-medium truncate max-w-[130px] inline-flex items-center gap-1 bg-slate-100 border border-slate-200/60 px-1.5 py-0.2 rounded shrink-0" title="${conv.context_title}">
                                    <span class="truncate">${conv.context_title}</span>
                                </span>
                            ` : ''}
                        </div>
                        <p class="text-[11px] text-slate-500 truncate font-normal">${conv.last_message ? conv.last_message.content : 'Belum ada pesan.'}</p>
                    </div>
                </div>
                ${unreadPill ? `<div class="shrink-0 self-center ml-2">${unreadPill}</div>` : ''}
            `;

            item.addEventListener('mouseenter', function() {
                prefetchThread(conv.conversation_id);
            });
            item.addEventListener('touchstart', function() {
                prefetchThread(conv.conversation_id);
            }, { passive: true });
            item.addEventListener('click', function() {
                openThread(conv.conversation_id, conv);
            });

            inboxList.appendChild(item);
        });
    }

    // Fetch and Render Inbox List with Stale-While-Revalidate Cache
    async function loadInboxList(isBackground = false) {
        if (isLoadingInbox) return;

        // Instant zero-spinner render from cache if available
        const cached = inboxCache || readJsonStorage(INBOX_CACHE_KEY);
        if (cached) {
            inboxCache = cached;
            renderInboxPayload(cached);
        } else if (!isBackground) {
            if (inboxLoading) inboxLoading.classList.remove('hidden');
            if (inboxEmpty) inboxEmpty.classList.add('hidden');
            if (inboxList) inboxList.innerHTML = '';
        }

        isLoadingInbox = true;
        try {
            const res = await fetch(inboxApiUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!res.ok) return;

            const data = await res.json();
            inboxCache = data;
            writeJsonStorage(INBOX_CACHE_KEY, data);
            renderInboxPayload(data);

            // Auto-prefetch top 3 conversations in background
            if (Array.isArray(data.conversations) && !document.hidden) {
                data.conversations.slice(0, 3).forEach(conv => {
                    prefetchThread(conv.conversation_id);
                });
            }
        } catch (e) {
            if (inboxLoading) inboxLoading.classList.add('hidden');
        } finally {
            isLoadingInbox = false;
        }
    }

    function applyThreadPayload(data) {
        if (!data) return;
        if (threadLoading) threadLoading.classList.add('hidden');

        // Set Opponent Info
        const otherName = data.other_user?.username || 'Pengguna';
        threadUsername.innerHTML = `@<span>${otherName}</span>`;
        if (window.MarketTrustAvatar) {
            window.MarketTrustAvatar.applyToElement(threadAvatar, data.other_user?.username || '', data.other_user?.avatar_url || null, { fallback: '?' });
        } else {
            threadAvatar.textContent = otherName.substring(0, 1).toUpperCase();
            if (data.other_user?.avatar_style) {
                threadAvatar.setAttribute('style', data.other_user.avatar_style);
            }
        }
        sendUrl = data.send_url;
        syncUrl = data.sync_url;

        // Context Ribbon
        if (data.context && data.context.title && threadContext) {
            if (contextBadge) contextBadge.textContent = data.context.type || '';
            if (contextTitle) contextTitle.textContent = data.context.title;
            if (contextPrice) contextPrice.textContent = data.context.price || '';
            threadContext.classList.remove('hidden');
            threadContext.classList.add('flex');
        } else if (threadContext) {
            threadContext.classList.add('hidden');
        }

        // Agreement UI Handling in Drawer
        const agreementCard = document.getElementById('global-dm-agreement-card');
        const agreementStatus = document.getElementById('global-dm-agreement-status');
        const agreementRev = document.getElementById('global-dm-agreement-rev');
        const agreementTitle = document.getElementById('global-dm-agreement-title');
        const agreementAction = document.getElementById('global-dm-agreement-action-link');
        const triggerBar = document.getElementById('global-dm-agreement-trigger-bar');
        const inchatSheet = document.getElementById('global-dm-inchat-sheet');

        const displayPrice = document.getElementById('global-dm-agr-display-price');
        const displayFee = document.getElementById('global-dm-agr-display-fee');
        const displayTotal = document.getElementById('global-dm-agr-display-total');
        const displayDelivery = document.getElementById('global-dm-agr-display-delivery');

        const recipientActions = document.getElementById('global-dm-agr-recipient-actions');
        const proposerWaiting = document.getElementById('global-dm-agr-proposer-waiting');
        const finalizedArea = document.getElementById('global-dm-agr-finalized-area');
        const rejectedActions = document.getElementById('global-dm-agr-rejected-actions');
        const rejectionBox = document.getElementById('global-dm-agr-rejection-box');
        const rejectionText = document.getElementById('global-dm-agr-rejection-text');
        const rejectInputArea = document.getElementById('global-dm-reject-input-area');
        const txLink = document.getElementById('global-dm-agr-tx-link');

        currentAgreementData = data.agreement;
        currentThreadData = data;

        if (rejectInputArea) rejectInputArea.classList.add('hidden');
        if (inchatSheet) inchatSheet.classList.add('hidden');

        if (data.agreement && data.agreement.status !== 'CANCELLED') {
            if (triggerBar) triggerBar.classList.add('hidden');
            if (agreementCard) {
                agreementCard.classList.remove('hidden');
                if (agreementStatus) agreementStatus.textContent = data.agreement.status;
                if (agreementRev) agreementRev.textContent = `Rev #${data.agreement.revision_no}`;
                if (agreementTitle) agreementTitle.textContent = data.agreement.item_title;
                if (agreementAction) agreementAction.href = data.full_url;

                if (displayPrice) displayPrice.textContent = 'Rp ' + Number(data.agreement.base_price).toLocaleString('id-ID');
                if (displayFee) displayFee.textContent = 'Rp ' + Number(data.agreement.fee_amount).toLocaleString('id-ID');
                if (displayTotal) displayTotal.textContent = 'Rp ' + Number(data.agreement.buyer_total).toLocaleString('id-ID');
                if (displayDelivery) {
                    const methodLabel = data.agreement.delivery_method === 'INSTANT' ? 'Instant Code' : 'Chat DM';
                    displayDelivery.textContent = `${methodLabel} (${data.agreement.delivery_within_minutes} menit)`;
                }

                if (data.agreement.status === 'DRAFT') {
                    const isBuyer = data.current_user_id === data.agreement.buyer_id;
                    const isSeller = data.current_user_id === data.agreement.seller_id;
                    const myAccepted = (isBuyer && data.agreement.buyer_accepted_at) || (isSeller && data.agreement.seller_accepted_at);

                    if (!myAccepted) {
                        if (recipientActions) recipientActions.classList.remove('hidden');
                        if (proposerWaiting) proposerWaiting.classList.add('hidden');
                    } else {
                        if (recipientActions) recipientActions.classList.add('hidden');
                        if (proposerWaiting) proposerWaiting.classList.remove('hidden');
                    }
                    if (finalizedArea) finalizedArea.classList.add('hidden');
                    if (rejectedActions) rejectedActions.classList.add('hidden');
                    if (rejectionBox) rejectionBox.classList.add('hidden');
                } else if (data.agreement.status === 'FINALIZED') {
                    if (recipientActions) recipientActions.classList.add('hidden');
                    if (proposerWaiting) proposerWaiting.classList.add('hidden');
                    if (finalizedArea) finalizedArea.classList.remove('hidden');
                    if (rejectedActions) rejectedActions.classList.add('hidden');
                    if (rejectionBox) rejectionBox.classList.add('hidden');
                    if (txLink && data.agreement.transaction_id) {
                        txLink.href = `/transactions/${data.agreement.transaction_id}`;
                    }
                } else if (data.agreement.status === 'REJECTED') {
                    if (recipientActions) recipientActions.classList.add('hidden');
                    if (proposerWaiting) proposerWaiting.classList.add('hidden');
                    if (finalizedArea) finalizedArea.classList.add('hidden');
                    if (rejectedActions) rejectedActions.classList.remove('hidden');
                    if (rejectionBox) {
                        rejectionBox.classList.remove('hidden');
                        if (rejectionText) rejectionText.textContent = data.agreement.rejection_reason || 'Pihak lawan menolak usulan kesepakatan ini.';
                    }
                } else {
                    if (recipientActions) recipientActions.classList.add('hidden');
                    if (proposerWaiting) proposerWaiting.classList.add('hidden');
                    if (finalizedArea) finalizedArea.classList.add('hidden');
                    if (rejectedActions) rejectedActions.classList.add('hidden');
                    if (rejectionBox) rejectionBox.classList.add('hidden');
                }
            }
        } else {
            if (agreementCard) agreementCard.classList.add('hidden');
            if (triggerBar) triggerBar.classList.remove('hidden');
        }

        // Render Messages
        messageList.innerHTML = '';
        lastMessageId = 0;
        if (!data.messages || data.messages.length === 0) {
            if (threadEmpty) threadEmpty.classList.remove('hidden');
        } else {
            if (threadEmpty) threadEmpty.classList.add('hidden');
            data.messages.forEach(msg => appendMessage(msg));
        }

        scrollToBottom();
    }

    // Open View 2: Thread View (Zero-Spinner SWR when cached)
    async function openThread(convId, meta = null) {
        inboxView.classList.add('hidden');
        threadView.classList.remove('hidden');
        threadEmpty.classList.add('hidden');
        messageList.innerHTML = '';
        activeConversationId = convId;
        hideDrawerError();

        // Populate header immediately from inbox meta (never flash @Memuat... when known)
        const cached = getThreadCache(convId);
        const initialMeta = meta || (inboxCache?.conversations || []).find(c => String(c.conversation_id) === String(convId));
        if (initialMeta?.other_user?.username) {
            const name = initialMeta.other_user.username;
            threadUsername.innerHTML = `@<span>${name}</span>`;
            if (window.MarketTrustAvatar) {
                window.MarketTrustAvatar.applyToElement(threadAvatar, name, initialMeta.other_user?.avatar_url || null, { fallback: '?' });
            } else {
                threadAvatar.textContent = name.substring(0, 1).toUpperCase();
                if (initialMeta.other_user?.avatar_style) {
                    threadAvatar.setAttribute('style', initialMeta.other_user.avatar_style);
                }
            }
        } else if (!cached) {
            threadUsername.innerHTML = '@<span>Memuat...</span>';
            threadAvatar.style.background = '';
            threadAvatar.textContent = '...';
        }

        if (initialMeta?.context_title && threadContext) {
            if (contextBadge) contextBadge.textContent = initialMeta.context_type || '';
            if (contextTitle) contextTitle.textContent = initialMeta.context_title;
            threadContext.classList.remove('hidden');
            threadContext.classList.add('flex');
        } else if (!cached && threadContext) {
            threadContext.classList.add('hidden');
            threadContext.classList.remove('flex');
        }

        if (cached) {
            applyThreadPayload(cached);
            if (textarea) textarea.focus();

            // Incremental sync immediately in background
            pollThreadSync();
            if (syncTimer) clearInterval(syncTimer);
            syncTimer = setInterval(pollThreadSync, 2500);
            return;
        }

        if (threadLoading) threadLoading.classList.remove('hidden');

        try {
            const res = await fetch(`/conversations/${convId}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!res.ok) {
                const errText = await res.text().catch(() => '');
                console.error('Gagal memuat obrolan:', res.status, errText);
                if (threadLoading) threadLoading.classList.add('hidden');
                alert('Gagal memuat obrolan.');
                showInboxView();
                return;
            }

            const data = await res.json();
            saveThreadCache(convId, data);

            // Guard in case user switched thread while request was in-flight
            if (String(activeConversationId) !== String(convId)) return;

            applyThreadPayload(data);
            if (textarea) textarea.focus();

            // Start Sync Interval (2.5s)
            if (syncTimer) clearInterval(syncTimer);
            syncTimer = setInterval(pollThreadSync, 2500);

        } catch (e) {
            console.error('Gangguan saat memuat obrolan:', e);
            if (threadLoading) threadLoading.classList.add('hidden');
            alert('Gangguan jaringan saat memuat pesan.');
            showInboxView();
        }
    }

    function appendMessage(msg) {
        // Prevent duplicate appending
        if (document.querySelector(`[data-dm-msg-id="${msg.message_id}"]`)) {
            return;
        }

        lastMessageId = Math.max(lastMessageId, msg.message_id);
        threadEmpty.classList.add('hidden');

        const isMe = msg.is_me;
        const bubbleWrapper = document.createElement('div');
        bubbleWrapper.className = `flex ${isMe ? 'justify-end' : 'justify-start'} dm-message-bubble-pop`;
        bubbleWrapper.setAttribute('data-dm-msg-id', msg.message_id);

        let attachmentHtml = '';
        if (msg.has_attachment && msg.download_url) {
            const fileName = msg.attachment_name || 'lampiran';
            const lowerName = fileName.toLowerCase();
            const isImg = msg.is_image || lowerName.endsWith('.jpg') || lowerName.endsWith('.jpeg') || lowerName.endsWith('.png') || lowerName.endsWith('.webp') || lowerName.endsWith('.gif');
            const isVid = msg.is_video || lowerName.endsWith('.mp4') || lowerName.endsWith('.webm');
            const isPdf = msg.is_pdf || lowerName.endsWith('.pdf');
            const previewUrl = msg.preview_url || `${msg.download_url}?inline=1`;

            if (isImg) {
                attachmentHtml = `
                    <div class="mt-2 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-900/5 shadow-2xs">
                        <img src="${previewUrl}"
                             alt="${fileName}"
                             class="max-h-48 w-full object-cover rounded-t-2xl cursor-pointer hover:opacity-95 transition"
                             loading="lazy"
                             onclick="window.openDmImageLightbox('${previewUrl}', '${encodeURIComponent(fileName)}', '${msg.download_url}')">
                        <div class="p-1.5 bg-white/95 flex items-center justify-between gap-1.5 border-t border-slate-100 text-xs">
                            <span class="truncate text-[10px] font-medium text-slate-700">${fileName} (${msg.attachment_size})</span>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" onclick="window.openDmImageLightbox('${previewUrl}', '${encodeURIComponent(fileName)}', '${msg.download_url}')" class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                    Zoom
                                </button>
                                <a href="${msg.download_url}" class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition" download>
                                    Unduh
                                </a>
                            </div>
                        </div>
                    </div>
                `;
            } else if (isVid) {
                attachmentHtml = `
                    <div class="mt-2 rounded-2xl overflow-hidden border border-slate-200/90 bg-black shadow-2xs">
                        <video controls preload="metadata" class="max-h-48 w-full rounded-t-2xl">
                            <source src="${previewUrl}" type="${msg.attachment_mime || 'video/mp4'}">
                            Browser tidak mendukung pemutar video.
                        </video>
                        <div class="p-1.5 bg-white/95 flex items-center justify-between gap-1.5 text-xs">
                            <span class="truncate text-[10px] font-medium text-slate-700">${fileName} (${msg.attachment_size})</span>
                            <a href="${msg.download_url}" class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition shrink-0" download>
                                Unduh
                            </a>
                        </div>
                    </div>
                `;
            } else {
                let badgeColor = 'bg-slate-100 text-slate-700 border-slate-200';
                let typeLabel = 'FILE';
                if (isPdf) {
                    badgeColor = 'bg-rose-50 text-rose-700 border-rose-200';
                    typeLabel = 'PDF';
                } else if (lowerName.endsWith('.doc') || lowerName.endsWith('.docx')) {
                    badgeColor = 'bg-blue-50 text-blue-700 border-blue-200';
                    typeLabel = 'DOC';
                } else if (lowerName.endsWith('.xls') || lowerName.endsWith('.xlsx')) {
                    badgeColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    typeLabel = 'XLS';
                } else if (lowerName.endsWith('.zip')) {
                    badgeColor = 'bg-amber-50 text-amber-700 border-amber-200';
                    typeLabel = 'ZIP';
                }

                const previewBtn = isPdf ? `
                    <a href="${previewUrl}" target="_blank" rel="noopener noreferrer" class="px-2 py-0.5 rounded-lg text-[9px] font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs transition shrink-0">
                        Lihat
                    </a>
                ` : '';

                attachmentHtml = `
                    <div class="mt-2 p-2 rounded-xl ${isMe ? 'bg-indigo-700/60 text-white border border-indigo-400/30' : 'bg-slate-50 border border-slate-200 text-slate-800'} flex items-center justify-between gap-2 text-xs shadow-2xs">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="font-bold text-[8px] px-1 py-0.2 rounded border ${badgeColor} shrink-0">
                                ${typeLabel}
                            </span>
                            <div class="min-w-0">
                                <div class="truncate text-[10px] font-semibold">${fileName}</div>
                                <div class="text-[9px] opacity-75">${msg.attachment_size}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            ${previewBtn}
                            <a href="${msg.download_url}" class="px-2 py-0.5 rounded text-[9px] font-bold ${isMe ? 'bg-white/20 hover:bg-white/30 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white'} transition shrink-0" download>
                                Unduh
                            </a>
                        </div>
                    </div>
                `;
            }
        }

        bubbleWrapper.innerHTML = `
            <div class="max-w-[85%]">
                ${!isMe ? `<div class="text-[9px] font-bold text-slate-400 mb-0.5 ml-1">@${msg.sender_name || 'Peserta'}</div>` : ''}
                <div class="px-3 py-2 rounded-2xl text-xs sm:text-sm leading-relaxed shadow-xs ${isMe ? 'bg-gradient-to-tr from-indigo-600 to-indigo-500 text-white rounded-tr-xs' : 'bg-slate-100 text-slate-800 rounded-tl-xs'}">
                    ${msg.content ? `<div class="whitespace-pre-wrap break-words">${msg.content}</div>` : ''}
                    ${attachmentHtml}
                </div>
                <div class="flex items-center gap-1 mt-0.5 text-[9px] text-slate-400 ${isMe ? 'justify-end mr-1' : 'justify-start ml-1'}">
                    <span>${msg.sent_at || ''}</span>
                    ${isMe ? `
                        <span>&bull;</span>
                        <span id="global-dm-status-${msg.message_id}">
                            ${msg.is_read ? doubleTickHtml : singleTickHtml}
                        </span>
                    ` : ''}
                </div>
            </div>
        `;

        messageList.appendChild(bubbleWrapper);
    }

    // Polling Sync Thread (in-flight guard + Page Visibility API)
    let isPollingThread = false;
    async function pollThreadSync() {
        if (!activeConversationId || !syncUrl || document.hidden || isPollingThread) return;

        isPollingThread = true;
        try {
            const res = await fetch(`${syncUrl}?after_id=${lastMessageId}&last_id=${lastMessageId}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!res.ok) return;

            const data = await res.json();

            // Append new incoming messages
            if (data.new_messages && data.new_messages.length > 0) {
                data.new_messages.forEach(msg => {
                    appendMessage(msg);
                    appendMessageToCache(activeConversationId, msg);
                });
                scrollToBottom();
            }

            // Update read status ticks
            const readIds = data.my_read_message_ids || data.read_ids || [];
            if (readIds.length > 0) {
                readIds.forEach(id => {
                    const statusEl = document.getElementById(`global-dm-status-${id}`);
                    if (statusEl) statusEl.innerHTML = doubleTickHtml;
                });
            }
        } catch (e) {
            // Silently continue polling
        } finally {
            isPollingThread = false;
        }
    }

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden && activeConversationId && syncUrl) {
            pollThreadSync();
        }
    });

    // Message Form Submission (Optimistic UI + FormData)
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            if (isSubmitting || !sendUrl) return;

            const content = textarea.value.trim();
            const hasFile = fileInput.files && fileInput.files.length > 0;
            const attachedFileName = hasFile ? fileInput.files[0].name : null;

            if (!content && !hasFile) return;

            const formData = new FormData(form);
            if (!formData.has('_token')) formData.append('_token', csrfToken);
            if (content) formData.set('content', content);
            if (hasFile) formData.set('attachment', fileInput.files[0]);

            // Optimistic UI bubble
            const tempId = `temp-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;
            const tempBubble = document.createElement('div');
            tempBubble.className = 'flex justify-end opacity-75';
            tempBubble.setAttribute('data-dm-temp-id', tempId);
            const escapedContent = content
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
            const escapedFile = attachedFileName
                ? attachedFileName.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                : '';
            tempBubble.innerHTML = `
                <div class="max-w-[85%]">
                    <div class="p-3 rounded-2xl text-sm leading-relaxed shadow-xs bg-indigo-600 text-white rounded-tr-xs">
                        ${escapedContent ? `<div class="whitespace-pre-wrap break-words">${escapedContent}</div>` : ''}
                        ${escapedFile ? `<div class="mt-1.5 text-[11px] opacity-90 italic">Mengunggah: ${escapedFile}</div>` : ''}
                    </div>
                    <div class="flex items-center gap-1 mt-1 text-[10px] text-slate-400 justify-end mr-1">
                        <span>Mengirim...</span>
                    </div>
                </div>
            `;
            if (threadEmpty) threadEmpty.classList.add('hidden');
            messageList.appendChild(tempBubble);
            scrollToBottom();

            const previousText = textarea.value;
            textarea.value = '';
            clearAttachment();
            hideDrawerError();

            isSubmitting = true;
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-60', 'cursor-not-allowed');

            try {
                const res = await fetch(sendUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    tempBubble.remove();
                    textarea.value = previousText;
                    showDrawerError(err.message || 'Gagal mengirim pesan.');
                    return;
                }

                const data = await res.json();
                tempBubble.remove();

                if (data.message) {
                    appendMessage(data.message);
                    appendMessageToCache(activeConversationId, data.message);
                    scrollToBottom();
                }

            } catch (e) {
                tempBubble.remove();
                textarea.value = previousText;
                showDrawerError('Terjadi kesalahan koneksi saat mengirim pesan.');
            } finally {
                isSubmitting = false;
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-60', 'cursor-not-allowed');
                if (textarea) textarea.focus();
            }
        });
    }

    if (textarea) {
        textarea.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form.dispatchEvent(new Event('submit', { cancelable: true }));
            }
        });
    }

    // Quick Templates
    if (templateBtn && templateMenu) {
        templateBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            templateMenu.classList.toggle('hidden');
        });

        document.addEventListener('click', function(e) {
            if (!templateMenu.contains(e.target) && e.target !== templateBtn) {
                templateMenu.classList.add('hidden');
            }
        });

        document.querySelectorAll('.global-dm-template-item').forEach(item => {
            item.addEventListener('click', function() {
                const text = this.getAttribute('data-text');
                if (textarea) {
                    textarea.value = text;
                    textarea.focus();
                }
                templateMenu.classList.add('hidden');
            });
        });
    }

    // File Attachment Picker
    if (attachBtn && fileInput) {
        attachBtn.addEventListener('click', () => fileInput.click());

        fileInput.addEventListener('change', function() {
            hideDrawerError();
            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];
                const extension = file.name.split('.').pop().toLowerCase();
                const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

                if (!allowedExtensions.includes(extension)) {
                    showDrawerError('Format file harus berupa gambar (JPG, JPEG, PNG, WEBP) atau PDF.');
                    clearAttachment();
                    return;
                }

                if (file.size > 5 * 1024 * 1024) {
                    showDrawerError('Ukuran file maksimal adalah 5 MB.');
                    clearAttachment();
                    return;
                }
                attachName.textContent = file.name;
                attachSize.textContent = (file.size / 1024).toFixed(1) + ' KB';
                attachBadge.classList.remove('hidden');
                attachBadge.classList.add('flex');
            } else {
                clearAttachment();
            }
        });

        if (removeAttachBtn) {
            removeAttachBtn.addEventListener('click', function() {
                clearAttachment();
                hideDrawerError();
            });
        }
    }

    function clearAttachment() {
        if (fileInput) fileInput.value = '';
        if (attachBadge) {
            attachBadge.classList.add('hidden');
            attachBadge.classList.remove('flex');
        }
    }

    // Image Lightbox Helpers
    const lightboxModal = document.getElementById('global-dm-lightbox-modal');
    const lightboxClose = document.getElementById('global-dm-lightbox-close');
    const lightboxImg = document.getElementById('global-dm-lightbox-img');
    const lightboxName = document.getElementById('global-dm-lightbox-name');
    const lightboxDownload = document.getElementById('global-dm-lightbox-download');

    window.openDmImageLightbox = function(url, filename, downloadUrl) {
        if (!lightboxModal || !lightboxImg) return;
        lightboxImg.src = url;
        if (lightboxName) lightboxName.textContent = decodeURIComponent(filename);
        if (lightboxDownload) lightboxDownload.href = downloadUrl;

        lightboxModal.classList.remove('hidden');
        lightboxModal.classList.add('flex');
        setTimeout(() => lightboxModal.classList.remove('opacity-0'), 10);
    };

    window.closeDmImageLightbox = function() {
        if (!lightboxModal) return;
        lightboxModal.classList.add('opacity-0');
        setTimeout(() => {
            lightboxModal.classList.add('hidden');
            lightboxModal.classList.remove('flex');
            if (lightboxImg) lightboxImg.src = '';
        }, 300);
    };

    if (lightboxClose) lightboxClose.addEventListener('click', window.closeDmImageLightbox);
    if (lightboxModal) {
        lightboxModal.addEventListener('click', function(e) {
            if (e.target === lightboxModal) window.closeDmImageLightbox();
        });
    }

    // ==========================================
    // IN-CHAT AGREEMENT SHEET & ACTION LOGIC
    // ==========================================
    const btnOpenAgreementSheet = document.getElementById('global-dm-btn-open-agreement-sheet');
    const inchatSheet = document.getElementById('global-dm-inchat-sheet');
    const closeInchatSheetBtn = document.getElementById('global-dm-close-inchat-sheet-btn');

    const sheetStep1 = document.getElementById('global-dm-sheet-step-1');
    const sheetStep2 = document.getElementById('global-dm-sheet-step-2');
    const toStep2Btn = document.getElementById('global-dm-sheet-to-step2-btn');
    const backToStep1Btn = document.getElementById('global-dm-sheet-back-step1-btn');
    const submitAgreementBtn = document.getElementById('global-dm-sheet-submit-btn');
    const reviewCheck = document.getElementById('global-dm-review-check');

    const sheetVariantSelect = document.getElementById('global-dm-sheet-variant');
    const sheetTitleInput = document.getElementById('global-dm-sheet-title');
    const sheetDescInput = document.getElementById('global-dm-sheet-desc');
    const sheetDeliveryMethod = document.getElementById('global-dm-sheet-delivery-method');
    const sheetDeliveryTime = document.getElementById('global-dm-sheet-delivery-time');
    const sheetPriceInput = document.getElementById('global-dm-sheet-price');

    const sheetFeeCalcEl = document.getElementById('global-dm-sheet-fee-calc');
    const sheetBuyerCalcEl = document.getElementById('global-dm-sheet-buyer-calc');
    const sheetSellerCalcEl = document.getElementById('global-dm-sheet-seller-calc');

    // Review Step Elements
    const reviewRoleEl = document.getElementById('global-dm-review-role');
    const reviewTitleEl = document.getElementById('global-dm-review-title');
    const reviewPriceEl = document.getElementById('global-dm-review-price');
    const reviewTotalEl = document.getElementById('global-dm-review-total');
    const reviewDeliveryEl = document.getElementById('global-dm-review-delivery');

    // Bottom Action Buttons in Agreement Card
    const cardAcceptBtn = document.getElementById('global-dm-card-btn-accept');
    const cardRejectBtn = document.getElementById('global-dm-card-btn-reject');
    const cardCancelBtn = document.getElementById('global-dm-card-btn-cancel');
    const reproposeBtn = document.getElementById('global-dm-agr-repropose-btn');

    const rejectArea = document.getElementById('global-dm-reject-input-area');
    const rejectReasonInput = document.getElementById('global-dm-reject-reason-input');
    const submitRejectBtn = document.getElementById('global-dm-submit-reject-btn');
    const dismissRejectBtn = document.getElementById('global-dm-dismiss-reject-btn');
    const cancelRejectBoxBtn = document.getElementById('global-dm-cancel-reject-box-btn');

    function formatRupiahDisplay(num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    function calculateLocalFeeImmediate() {
        if (!sheetPriceInput || !sheetFeeCalcEl || !sheetBuyerCalcEl || !sheetSellerCalcEl) return;
        const basePrice = parseFloat(sheetPriceInput.value) || 0;
        const feeRadio = document.querySelector('input[name="global_dm_sheet_fee"]:checked');
        const feeType = feeRadio ? feeRadio.value : 'EXCLUDE';

        if (basePrice < 5000) {
            sheetFeeCalcEl.textContent = 'Rp 0';
            sheetBuyerCalcEl.textContent = 'Rp 0';
            sheetSellerCalcEl.textContent = 'Rp 0';
            currentFeeCalculated = { base_price: basePrice, fee_amount: 0, buyer_total: 0, seller_net: 0 };
            return;
        }

        const fee = Math.max(1000, Math.round(basePrice * 0.015));
        const buyerTot = feeType === 'EXCLUDE' ? basePrice + fee : basePrice;
        const sellerNet = feeType === 'INCLUDE' ? basePrice - fee : basePrice;

        currentFeeCalculated = { base_price: basePrice, fee_amount: fee, buyer_total: buyerTot, seller_net: sellerNet };
        sheetFeeCalcEl.textContent = formatRupiahDisplay(fee);
        sheetBuyerCalcEl.textContent = formatRupiahDisplay(buyerTot);
        sheetSellerCalcEl.textContent = formatRupiahDisplay(sellerNet);
    }

    let drawerFeeDebounce = null;
    async function updateDrawerFeeCalculation() {
        if (!sheetPriceInput || !sheetFeeCalcEl || !sheetBuyerCalcEl || !sheetSellerCalcEl) return;
        const basePrice = parseFloat(sheetPriceInput.value) || 0;
        const feeRadio = document.querySelector('input[name="global_dm_sheet_fee"]:checked');
        const feeType = feeRadio ? feeRadio.value : 'EXCLUDE';

        if (basePrice < 5000) {
            calculateLocalFeeImmediate();
            return;
        }

        try {
            const response = await fetch('{{ route('fee.preview') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    base_price: basePrice,
                    fee_type: feeType
                })
            });
            if (!response.ok) return;
            const data = await response.json();
            if (data.success) {
                currentFeeCalculated = data;
                sheetFeeCalcEl.textContent = formatRupiahDisplay(data.fee_amount);
                sheetBuyerCalcEl.textContent = formatRupiahDisplay(data.buyer_total);
                sheetSellerCalcEl.textContent = formatRupiahDisplay(data.seller_net);
            }
        } catch (e) {
            calculateLocalFeeImmediate();
        }
    }

    const DRAWER_VARIANTS_CACHE_KEY = 'mt_catalog_variants_v1';
    const DRAWER_VARIANTS_TTL_MS = 5 * 60 * 1000;
    let drawerVariantsLoaded = false;

    function populateDrawerVariantOptions(variants) {
        if (!sheetVariantSelect || !Array.isArray(variants)) return;
        sheetVariantSelect.innerHTML = '';
        variants.forEach(v => {
            const opt = document.createElement('option');
            opt.value = String(v.variant_id);
            opt.dataset.name = v.variant_name || '';
            opt.textContent = v.label || `${v.variant_name} (${v.product_name || 'Produk'})`;
            sheetVariantSelect.appendChild(opt);
        });
        drawerVariantsLoaded = variants.length > 0;
    }

    async function ensureDrawerVariantsLoaded() {
        if (drawerVariantsLoaded) return;

        try {
            const cachedRaw = sessionStorage.getItem(DRAWER_VARIANTS_CACHE_KEY);
            if (cachedRaw) {
                const parsed = JSON.parse(cachedRaw);
                if (parsed && Array.isArray(parsed.variants) && (Date.now() - Number(parsed.cached_at || 0)) < DRAWER_VARIANTS_TTL_MS) {
                    populateDrawerVariantOptions(parsed.variants);
                    return;
                }
            }
        } catch (e) {}

        try {
            const res = await fetch('{{ route('catalog.variants.json') }}', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (Array.isArray(data.variants)) {
                populateDrawerVariantOptions(data.variants);
                try {
                    sessionStorage.setItem(DRAWER_VARIANTS_CACHE_KEY, JSON.stringify({
                        cached_at: Date.now(),
                        variants: data.variants,
                    }));
                } catch (e) {}
            }
        } catch (e) {}
    }

    async function openInchatAgreementSheet() {
        if (!inchatSheet) return;
        inchatSheet.classList.remove('hidden');
        if (sheetStep1) sheetStep1.classList.remove('hidden');
        if (sheetStep2) sheetStep2.classList.add('hidden');
        if (reviewCheck) reviewCheck.checked = false;
        if (submitAgreementBtn) submitAgreementBtn.disabled = true;

        await ensureDrawerVariantsLoaded();

        // Auto-fill from conversation context (Forum Post / Listing / Context)
        if (currentThreadData) {
            // 1. AUTO-FILL VARIANT DARI POSTINGAN FORUM / LISTING
            const targetVariantId = currentThreadData.context?.variant_id || currentThreadData.post?.variant_id;
            if (targetVariantId && sheetVariantSelect) {
                const foundOpt = Array.from(sheetVariantSelect.options).find(opt => String(opt.value) === String(targetVariantId));
                if (foundOpt) {
                    sheetVariantSelect.value = String(targetVariantId);
                }
            } else if (currentThreadData.context?.title && sheetVariantSelect) {
                const titleLower = currentThreadData.context.title.toLowerCase();
                const matchedOpt = Array.from(sheetVariantSelect.options).find(opt => {
                    const optName = (opt.dataset.name || '').toLowerCase();
                    return optName && (titleLower.includes(optName) || optName.includes(titleLower));
                });
                if (matchedOpt) {
                    sheetVariantSelect.value = matchedOpt.value;
                }
            }

            // 2. AUTO-FILL JUDUL DARI POSTINGAN
            if (currentThreadData.context?.title && currentThreadData.context.title !== 'Percakapan Pribadi') {
                if (sheetTitleInput) {
                    sheetTitleInput.value = currentThreadData.context.title;
                }
            }

            // 3. AUTO-FILL HARGA DARI PENAWARAN POSTINGAN
            if (currentThreadData.context?.raw_price) {
                if (sheetPriceInput) {
                    sheetPriceInput.value = currentThreadData.context.raw_price;
                }
            } else if (currentThreadData.context?.price) {
                const numeric = currentThreadData.context.price.replace(/[^0-9]/g, '');
                if (numeric && sheetPriceInput) {
                    sheetPriceInput.value = numeric;
                }
            }
        }

        // 4. Jika harga masih kosong, ambil default harga dari varian terpilih
        if (sheetVariantSelect && (!sheetPriceInput.value || sheetPriceInput.value === '0')) {
            const selectedOpt = sheetVariantSelect.options[sheetVariantSelect.selectedIndex];
            if (selectedOpt && selectedOpt.dataset.price) {
                sheetPriceInput.value = selectedOpt.dataset.price;
                if (sheetTitleInput && !sheetTitleInput.value) {
                    sheetTitleInput.value = selectedOpt.dataset.name || '';
                }
            }
        }

        // 5. AUTO-FILL DETAIL FEE PALING BAWAH LANGSUNG
        calculateLocalFeeImmediate();
        updateDrawerFeeCalculation();
        inchatSheet.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    if (btnOpenAgreementSheet) {
        btnOpenAgreementSheet.addEventListener('click', openInchatAgreementSheet);
    }
    if (reproposeBtn) {
        reproposeBtn.addEventListener('click', openInchatAgreementSheet);
    }
    if (closeInchatSheetBtn) {
        closeInchatSheetBtn.addEventListener('click', function() {
            if (inchatSheet) inchatSheet.classList.add('hidden');
        });
    }

    if (sheetVariantSelect) {
        sheetVariantSelect.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            if (opt) {
                if (sheetTitleInput && (!sheetTitleInput.value || sheetTitleInput.value.length < 3)) {
                    sheetTitleInput.value = opt.dataset.name || '';
                }
                if (sheetPriceInput && opt.dataset.price) {
                    sheetPriceInput.value = opt.dataset.price;
                }
                calculateLocalFeeImmediate();
                updateDrawerFeeCalculation();
            }
        });
    }

    if (sheetPriceInput) {
        // Auto-fill detail fee paling bawah secara instan begitu harga kesepakatan di-input
        ['input', 'keyup', 'change'].forEach(evt => {
            sheetPriceInput.addEventListener(evt, function() {
                calculateLocalFeeImmediate();
                clearTimeout(drawerFeeDebounce);
                drawerFeeDebounce = setTimeout(updateDrawerFeeCalculation, 200);
            });
        });
    }

    document.querySelectorAll('input[name="global_dm_sheet_fee"]').forEach(radio => {
        radio.addEventListener('change', function() {
            calculateLocalFeeImmediate();
            updateDrawerFeeCalculation();
        });
    });

    // Step 1 -> Step 2 Review / Check Confirmation
    if (toStep2Btn) {
        toStep2Btn.addEventListener('click', function() {
            const role = document.querySelector('input[name="global_dm_sheet_role"]:checked')?.value || 'BUYER';
            const variantId = sheetVariantSelect?.value;
            const title = sheetTitleInput?.value.trim() || '';
            const desc = sheetDescInput?.value.trim() || '';
            const price = parseFloat(sheetPriceInput?.value) || 0;
            const deliveryMethod = sheetDeliveryMethod?.value || 'DIRECT_CHAT';
            const deliveryTime = parseInt(sheetDeliveryTime?.value) || 60;

            if (!variantId) {
                alert('Pilih varian produk digital terlebih dahulu.');
                return;
            }
            if (title.length < 3) {
                alert('Judul kesepakatan minimal 3 karakter.');
                sheetTitleInput?.focus();
                return;
            }
            if (desc.length < 5) {
                alert('Rincian spesifikasi minimal 5 karakter.');
                sheetDescInput?.focus();
                return;
            }
            if (price < 5000) {
                alert('Harga dasar kesepakatan minimal Rp5.000.');
                sheetPriceInput?.focus();
                return;
            }

            // Populate Step 2 Review
            if (reviewRoleEl) reviewRoleEl.textContent = role === 'BUYER' ? 'Pembeli' : 'Penjual';
            if (reviewTitleEl) reviewTitleEl.textContent = title;
            if (reviewPriceEl) reviewPriceEl.textContent = formatRupiahDisplay(price);
            if (reviewTotalEl) reviewTotalEl.textContent = formatRupiahDisplay(currentFeeCalculated.buyer_total || price);
            if (reviewDeliveryEl) {
                const methodLabel = deliveryMethod === 'INSTANT' ? 'Instant Code' : 'Chat DM';
                reviewDeliveryEl.textContent = `${methodLabel} (dalam ${deliveryTime} menit)`;
            }

            if (reviewCheck) reviewCheck.checked = false;
            if (submitAgreementBtn) submitAgreementBtn.disabled = true;

            if (sheetStep1) sheetStep1.classList.add('hidden');
            if (sheetStep2) sheetStep2.classList.remove('hidden');
        });
    }

    if (backToStep1Btn) {
        backToStep1Btn.addEventListener('click', function() {
            if (sheetStep2) sheetStep2.classList.add('hidden');
            if (sheetStep1) sheetStep1.classList.remove('hidden');
        });
    }

    if (reviewCheck && submitAgreementBtn) {
        reviewCheck.addEventListener('change', function() {
            submitAgreementBtn.disabled = !this.checked;
        });
    }

    // Submit Agreement Proposal
    if (submitAgreementBtn) {
        submitAgreementBtn.addEventListener('click', async function() {
            if (!activeConversationId) return;

            const role = document.querySelector('input[name="global_dm_sheet_role"]:checked')?.value || 'BUYER';
            const variantId = sheetVariantSelect?.value;
            const title = sheetTitleInput?.value.trim() || '';
            const desc = sheetDescInput?.value.trim() || '';
            const price = parseFloat(sheetPriceInput?.value) || 0;
            const feeType = document.querySelector('input[name="global_dm_sheet_fee"]:checked')?.value || 'EXCLUDE';
            const deliveryMethod = sheetDeliveryMethod?.value || 'DIRECT_CHAT';
            const deliveryTime = parseInt(sheetDeliveryTime?.value) || 60;

            submitAgreementBtn.disabled = true;
            submitAgreementBtn.textContent = 'Mengajukan...';

            try {
                const res = await fetch(`/conversations/${activeConversationId}/agreement`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        role: role,
                        variant_id: parseInt(variantId),
                        item_title: title,
                        item_description: desc,
                        base_price: price,
                        fee_type: feeType,
                        delivery_method: deliveryMethod,
                        delivery_within_minutes: deliveryTime
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    if (inchatSheet) inchatSheet.classList.add('hidden');
                    // Refresh thread to display the newly active agreement card
                    await openThread(activeConversationId);
                } else {
                    alert(data.message || 'Gagal mengajukan kesepakatan.');
                }
            } catch (e) {
                alert('Gangguan jaringan saat mengajukan usulan kesepakatan.');
            } finally {
                submitAgreementBtn.disabled = false;
                submitAgreementBtn.innerHTML = '<span>Ajukan Kesepakatan</span>';
            }
        });
    }

    // Bottom Action Button: Terima Kesepakatan
    if (cardAcceptBtn) {
        cardAcceptBtn.addEventListener('click', async function() {
            if (!activeConversationId || !currentAgreementData) return;
            if (!confirm('Apakah Anda yakin menyetujui lembar kesepakatan transaksi ini? Setelah disetujui, Anda akan diarahkan ke alur transaksi.')) {
                return;
            }

            cardAcceptBtn.disabled = true;
            cardAcceptBtn.innerHTML = `
                <svg class="w-3.5 h-3.5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Menyetujui...</span>
            `;

            try {
                const res = await fetch(`/conversations/${activeConversationId}/agreement/accept`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        revision_no: currentAgreementData.revision_no
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else {
                        await openThread(activeConversationId);
                    }
                } else {
                    showDrawerError(data.message || 'Gagal menyetujui kesepakatan.');
                    cardAcceptBtn.disabled = false;
                    cardAcceptBtn.innerHTML = `
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Terima</span>
                    `;
                }
            } catch (e) {
                showDrawerError('Gangguan jaringan saat menyetujui kesepakatan.');
                cardAcceptBtn.disabled = false;
                cardAcceptBtn.innerHTML = `
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Terima</span>
                `;
            }
        });
    }

    // Bottom Action Button: Tolak Kesepakatan (Tampilkan Input Alasan)
    if (cardRejectBtn) {
        cardRejectBtn.addEventListener('click', function() {
            if (rejectArea) {
                rejectArea.classList.remove('hidden');
                if (rejectReasonInput) {
                    rejectReasonInput.value = '';
                    rejectReasonInput.focus();
                }
            }
        });
    }

    if (cancelRejectBoxBtn) {
        cancelRejectBoxBtn.addEventListener('click', function() {
            if (rejectArea) rejectArea.classList.add('hidden');
        });
    }
    if (dismissRejectBtn) {
        dismissRejectBtn.addEventListener('click', function() {
            if (rejectArea) rejectArea.classList.add('hidden');
        });
    }

    // Submit Penolakan dengan Alasan
    if (submitRejectBtn) {
        submitRejectBtn.addEventListener('click', async function() {
            if (!activeConversationId) return;
            const reason = rejectReasonInput ? rejectReasonInput.value.trim() : '';

            if (reason.length < 5) {
                alert('Alasan penolakan wajib diisi minimal 5 karakter agar pihak lawan mengetahui hal yang perlu diperbaiki.');
                rejectReasonInput?.focus();
                return;
            }

            submitRejectBtn.disabled = true;
            submitRejectBtn.textContent = 'Mengirim...';

            try {
                const res = await fetch(`/conversations/${activeConversationId}/agreement/reject`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        rejection_reason: reason
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    if (rejectArea) rejectArea.classList.add('hidden');
                    await openThread(activeConversationId);
                } else {
                    showDrawerError(data.message || 'Gagal menolak kesepakatan.');
                }
            } catch (e) {
                showDrawerError('Gangguan jaringan saat menolak kesepakatan.');
            } finally {
                submitRejectBtn.disabled = false;
                submitRejectBtn.textContent = 'Kirim Penolakan';
            }
        });
    }

    // Bottom Action Button: Batalkan Kesepakatan (Oleh Pengusul)
    if (cardCancelBtn) {
        cardCancelBtn.addEventListener('click', async function() {
            if (!activeConversationId) return;
            if (!confirm('Apakah Anda yakin ingin membatalkan lembar usulan kesepakatan ini?')) {
                return;
            }

            try {
                const res = await fetch(`/conversations/${activeConversationId}/agreement/cancel`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        rejection_reason: 'Dibatalkan oleh pihak pengusul.'
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    await openThread(activeConversationId);
                } else {
                    showDrawerError(data.message || 'Gagal membatalkan kesepakatan.');
                }
            } catch (e) {
                showDrawerError('Gangguan jaringan saat membatalkan kesepakatan.');
            }
        });
    }

    // Global Click Listener for elements with [data-open-dm-drawer]
    document.addEventListener('click', function(e) {
        const trigger = e.target.closest('[data-open-dm-drawer]');
        if (trigger) {
            e.preventDefault();
            const convId = trigger.getAttribute('data-conversation-id');
            window.openGlobalDmDrawer(convId || null);
        }
    });

    // Clear DM caches on logout
    document.addEventListener('submit', function(e) {
        const submittedForm = e.target;
        if (submittedForm && submittedForm.action && submittedForm.action.includes('/logout')) {
            clearAllDmCaches();
        }
    }, true);

    // Check URL parameters for ?open_dm={id} on page load
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('open_dm')) {
        const targetConvId = urlParams.get('open_dm');
        setTimeout(() => {
            window.openGlobalDmDrawer(targetConvId || null);
        }, 200);
    } else {
        // Hydrate inbox badge immediately from cache, then prefetch after 500ms
        const cachedInbox = readJsonStorage(INBOX_CACHE_KEY);
        if (cachedInbox) {
            inboxCache = cachedInbox;
            renderInboxPayload(cachedInbox);
        }
        setTimeout(() => {
            if (!document.hidden) {
                loadInboxList(true);
            }
        }, 500);
    }
});
</script>
@endauth
