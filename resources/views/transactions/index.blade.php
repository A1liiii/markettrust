@extends('layouts.app')

@section('title', 'Transaksi & Pesanan Saya - MarketTrust')

@section('content')
<div class="py-8 sm:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Breadcrumb & Page Header -->
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-2" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Beranda</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-semibold">Transaksi Saya</span>
            </nav>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight" data-cy="transactions-index-title">
                        Transaksi & Pesanan Saya
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        Pantau status pembayaran rekber, proses penyerahan item, dan riwayat pesanan Anda secara aman.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
                    <button type="button"
                            id="btn-open-tx-agreement-modal"
                            class="text-xs sm:text-sm py-2 px-3.5 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white flex items-center gap-1.5 cursor-pointer shadow-xs hover:scale-105 transition"
                            title="Buat kesepakatan transaksi langsung dengan pengguna lain">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Buat Kesepakatan</span>
                    </button>

                    <a href="{{ route('marketplace.index') }}" class="glass-btn-secondary text-xs sm:text-sm py-2 px-3.5 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <span>Katalog Marketplace</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Filter Navigation Toolbar -->
        <div class="glass-panel p-4 sm:p-5 border border-white/80 shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Role Filter (Semua / Pembelian / Penjualan) -->
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('transactions.index', array_merge(request()->query(), ['role' => 'all', 'page' => 1])) }}"
                        class="text-xs px-3.5 py-1.5 rounded-xl font-semibold transition {{ $currentRole === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white/80 text-slate-600 hover:bg-white' }}"
                        data-cy="filter-role-all"
                    >
                        Semua Transaksi
                    </a>
                    <a
                        href="{{ route('transactions.index', array_merge(request()->query(), ['role' => 'buyer', 'page' => 1])) }}"
                        class="text-xs px-3.5 py-1.5 rounded-xl font-semibold transition {{ $currentRole === 'buyer' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white/80 text-slate-600 hover:bg-white' }}"
                        data-cy="filter-role-buyer"
                    >
                        Pembelian Saya (Buyer)
                    </a>
                    <a
                        href="{{ route('transactions.index', array_merge(request()->query(), ['role' => 'seller', 'page' => 1])) }}"
                        class="text-xs px-3.5 py-1.5 rounded-xl font-semibold transition {{ $currentRole === 'seller' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white/80 text-slate-600 hover:bg-white' }}"
                        data-cy="filter-role-seller"
                    >
                        Penjualan Saya (Seller)
                    </a>
                </div>

                <!-- Status Filter Options -->
                <div class="flex items-center gap-2">
                    <label for="status-filter" class="text-xs font-semibold text-slate-500 whitespace-nowrap">Status:</label>
                    <select
                        id="status-filter"
                        class="glass-input text-xs py-1.5 px-3 rounded-xl border border-slate-200/80 bg-white/80 text-slate-800"
                        onchange="window.location.href = this.value"
                    >
                        <option value="{{ route('transactions.index', array_merge(request()->query(), ['status' => '', 'page' => 1])) }}">
                            Semua Status
                        </option>
                        @foreach (\App\Enums\TransactionStatus::cases() as $statusOption)
                            <option
                                value="{{ route('transactions.index', array_merge(request()->query(), ['status' => $statusOption->value, 'page' => 1])) }}"
                                {{ $currentStatus === $statusOption->value ? 'selected' : '' }}
                            >
                                {{ $statusOption->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Transactions List -->
        @if ($transactions->count() > 0)
            <div class="space-y-4" data-cy="transactions-list">
                @foreach ($transactions as $tx)
                    @php
                        $isBuyer = (int) $tx->agreement?->buyer_id === (int) $user->user_id;
                        $isSeller = (int) $tx->agreement?->seller_id === (int) $user->user_id;
                    @endphp
                    <div class="glass-card p-5 sm:p-6 border border-white/80 shadow-xs hover:border-indigo-200 hover:shadow-md transition group">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                            <!-- Left Metadata -->
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($isBuyer)
                                    <span class="px-2 py-0.5 rounded-md font-bold text-[10px] uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Pembelian
                                    </span>
                                @elseif ($isSeller)
                                    <span class="px-2 py-0.5 rounded-md font-bold text-[10px] uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Penjualan
                                    </span>
                                @endif

                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600">
                                    {{ $tx->source_type->label() }}
                                </span>

                                <span class="text-slate-300">&bull;</span>
                                <span class="font-bold text-slate-800">#TRX-{{ $tx->transaction_id }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="text-slate-500">{{ $tx->created_at->translatedFormat('d F Y, H:i') }} WIB</span>
                            </div>

                            <!-- Right Status Badge -->
                            <div class="shrink-0">
                                <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $tx->status->badgeClass() }}" data-cy="transaction-status-badge">
                                    {{ $tx->status->label() }}
                                </span>
                            </div>
                        </div>

                        <!-- Main Content Details -->
                        <div class="py-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1.5 flex-1">
                                <h3 class="text-base sm:text-lg font-bold text-slate-900 group-hover:text-indigo-600 transition">
                                    <a href="{{ route('transactions.show', $tx) }}">
                                        {{ $tx->agreement?->item_title ?? 'Item Transaksi' }}
                                    </a>
                                </h3>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                    @if ($tx->agreement?->variant)
                                        <span>Varian: <strong class="text-slate-700">{{ $tx->agreement->variant->variant_name }}</strong></span>
                                        <span class="text-slate-300">&bull;</span>
                                    @endif

                                    @if ($isBuyer)
                                        <span>Penjual: <strong class="text-slate-700">@<span>{{ $tx->agreement?->seller?->username }}</span></strong></span>
                                    @elseif ($isSeller)
                                        <span>Pembeli: <strong class="text-slate-700">@<span>{{ $tx->agreement?->buyer?->username }}</span></strong></span>
                                    @endif

                                    <span class="text-slate-300">&bull;</span>
                                    <span>Metode: <strong class="text-slate-700">{{ $tx->agreement?->deliveryMethodLabel() }}</strong></span>
                                </div>
                            </div>

                            <!-- Total Price -->
                            <div class="text-left md:text-right shrink-0">
                                <span class="block text-[10px] uppercase font-bold text-slate-400">Total Pembayaran</span>
                                <span class="text-lg sm:text-xl font-extrabold text-indigo-700">
                                    Rp {{ number_format($tx->agreement?->buyer_total ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <!-- Card Action Buttons -->
                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                            <div class="text-xs text-slate-500">
                                @if ($tx->status === \App\Enums\TransactionStatus::WAITING_PAYMENT)
                                    <span
                                        class="text-amber-700 font-semibold flex items-center gap-1.5"
                                        data-waiting-payment-item
                                        data-sync-url="{{ route('transactions.sync-payment', $tx) }}"
                                        data-remaining-ms="{{ $tx->payment_due_at ? max(0, $tx->payment_due_at->getTimestampMs() - now()->getTimestampMs()) : '' }}"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        Batas Pembayaran: {{ $tx->payment_due_at?->translatedFormat('d M, H:i') ?? '-' }} WIB
                                    </span>
                                @elseif ($tx->status === \App\Enums\TransactionStatus::PAID)
                                    <span class="text-blue-700 font-semibold flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        Rekber Terverifikasi &bull; Penjual Menyiapkan Item
                                    </span>
                                @else
                                    <span>Status Terkini: <strong>{{ $tx->status->label() }}</strong></span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($isBuyer && $tx->status === \App\Enums\TransactionStatus::WAITING_PAYMENT)
                                    <a
                                        href="{{ route('transactions.show', $tx) }}"
                                        class="glass-btn-primary px-3.5 py-1.5 text-xs font-bold shadow-xs"
                                        data-cy="btn-pay-now-index"
                                    >
                                        Bayar Sekarang &rarr;
                                    </a>
                                @endif

                                <a
                                    href="{{ route('transactions.show', $tx) }}"
                                    class="glass-btn-secondary px-3.5 py-1.5 text-xs font-semibold"
                                >
                                    Lihat Rincian Pesanan
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                {{ $transactions->links() }}
            </div>
        @else
            <!-- Empty State -->
            <div class="glass-panel p-12 text-center border border-white/80 max-w-lg mx-auto space-y-4">
                <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto shadow-xs">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Belum Ada Transaksi</h3>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-xs mx-auto">
                        Anda belum memiliki riwayat transaksi untuk filter yang dipilih. Jelajahi katalog marketplace kami untuk menemukan item digital terpercaya.
                    </p>
                </div>
                <div class="pt-2">
                    <a href="{{ route('marketplace.index') }}" class="glass-btn-primary px-5 py-2 text-xs font-bold shadow-md shadow-indigo-500/20 inline-flex items-center gap-1.5">
                        <span>Jelajahi Marketplace</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>
        @endif

    </div>
</div>

<!-- MODAL BUAT KESEPAKATAN TRANSAKSI (POP-UP BLUR TRANSPARAN) -->
<div id="modal-tx-agreement" class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-md hidden items-center justify-center p-4">
    <div class="bg-white/95 backdrop-blur-xl rounded-3xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-white/60">
        <!-- Header -->
        <div class="flex items-center justify-between pb-3 border-b border-slate-200/80">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Buat Kesepakatan Transaksi</h3>
                    <p class="text-[11px] text-slate-500">Inisiasi transaksi rekber langsung dengan pengguna lain</p>
                </div>
            </div>
            <button type="button" id="btn-close-tx-agreement-modal" class="p-1 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="form-tx-direct-agreement" action="{{ route('agreements.direct.store') }}" method="POST" class="mt-4 text-xs">
            @csrf

            <!-- STEP 1: Input Data & Pilih User -->
            <div id="tx-step-input" class="space-y-3.5">
                <!-- A. Cari User Lawan Transaksi -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        Cari User Lawan Transaksi: <span class="text-rose-500">*</span>
                    </label>
                    <input type="hidden" name="target_user_id" id="tx-target-user-id" required>

                    <!-- Selected User Preview Badge -->
                    <div id="tx-selected-user-card" class="hidden mb-2 p-2.5 rounded-xl bg-indigo-50/80 border border-indigo-200/80 items-center justify-between">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-7 h-7 rounded-full bg-slate-400 text-white font-bold text-xs flex items-center justify-center shrink-0 overflow-hidden" id="tx-selected-avatar">
                                U
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 truncate" id="tx-selected-username">@username</div>
                                <div class="text-[10px] text-slate-500 truncate" id="tx-selected-email">email@markettrust.test</div>
                            </div>
                        </div>
                        <button type="button" id="btn-change-selected-user" class="text-[11px] text-indigo-600 hover:text-indigo-800 font-semibold cursor-pointer">
                            Ganti User
                        </button>
                    </div>

                    <!-- Search Input Box -->
                    <div class="relative" id="tx-search-box-wrapper">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input type="text"
                               id="tx-user-search-input"
                               placeholder="Ketik username atau email pengguna..."
                               autocomplete="off"
                               class="glass-input text-xs w-full py-2 pl-9 pr-3">
                        
                        <!-- Search Dropdown Results -->
                        <div id="tx-user-search-dropdown" class="hidden absolute left-0 right-0 top-full mt-1 max-h-48 overflow-y-auto rounded-xl bg-white shadow-xl border border-slate-200 z-30 divide-y divide-slate-100">
                        </div>
                    </div>
                </div>

                <!-- B. Pilihan Peran Pengaju -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Saya bertindak sebagai: <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 cursor-pointer transition">
                            <input type="radio" name="role" value="BUYER" checked class="text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <div class="font-bold text-slate-800">Pembeli (Buyer)</div>
                                <div class="text-[10px] text-slate-500">Membayar dana ke rekber</div>
                            </div>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 cursor-pointer transition">
                            <input type="radio" name="role" value="SELLER" class="text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <div class="font-bold text-slate-800">Penjual (Seller)</div>
                                <div class="text-[10px] text-slate-500">Menyerahkan hasil item</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- C. Varian Produk Digital -->
                <div>
                    <label for="tx-propose-variant" class="block font-bold text-slate-700 mb-1">Pilih Produk & Varian Digital: <span class="text-rose-500">*</span></label>
                    <select name="variant_id" id="tx-propose-variant" required class="glass-input text-xs w-full py-2 px-3">
                        <option value="">-- Pilih Varian Produk Digital --</option>
                        @if(isset($availableVariants))
                            @foreach($availableVariants as $v)
                                <option value="{{ $v->variant_id }}">
                                    {{ $v->product?->product_name }} &bull; {{ $v->variant_name }} ({{ $v->product?->category?->category_name }})
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <!-- D. Judul Item & Deskripsi -->
                <div>
                    <label for="tx-item-title" class="block font-bold text-slate-700 mb-1">Judul Item Kesepakatan: <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="item_title"
                           id="tx-item-title"
                           required
                           maxlength="150"
                           placeholder="Contoh: Akun Digital MLBB Mythic Glory 100+ Skin"
                           class="glass-input text-xs w-full py-2 px-3">
                </div>

                <div>
                    <label for="tx-item-desc" class="block font-bold text-slate-700 mb-1">Rincian Hasil yang Dijanjikan: <span class="text-rose-500">*</span></label>
                    <textarea name="item_description"
                              id="tx-item-desc"
                              required
                              rows="3"
                              placeholder="Jelaskan spesifikasi detail, kredensial, atau bentuk penyerahan yang disepakati..."
                              class="glass-input text-xs w-full py-2 px-3 resize-none"></textarea>
                </div>

                <!-- E. Harga Dasar & Mode Fee -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="tx-base-price" class="block font-bold text-slate-700 mb-1">Harga Dasar (Rp): <span class="text-rose-500">*</span></label>
                        <input type="number"
                               name="base_price"
                               id="tx-base-price"
                               required
                               min="5000"
                               step="1000"
                               value="50000"
                               class="glass-input text-xs w-full py-2 px-3 font-semibold">
                        <span class="text-[10px] text-slate-400 mt-0.5 block">Minimal Rp 5.000</span>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Mode Pembebanan Fee: <span class="text-rose-500">*</span></label>
                        <div class="space-y-1 mt-1">
                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="fee_type" value="EXCLUDE" checked class="text-indigo-600 focus:ring-indigo-500">
                                <span class="font-semibold text-slate-700">EXCLUDE</span>
                                <span class="text-[10px] text-slate-500">(Ditanggung Pembeli)</span>
                            </label>
                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="fee_type" value="INCLUDE" class="text-indigo-600 focus:ring-indigo-500">
                                <span class="font-semibold text-slate-700">INCLUDE</span>
                                <span class="text-[10px] text-slate-500">(Dipotong dari Penjual)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Live Fee Calculation Preview Card (SKPL) -->
                <div class="p-3 rounded-2xl bg-gradient-to-r from-indigo-50/70 via-purple-50/50 to-slate-50 border border-indigo-200/80">
                    <div class="flex items-center justify-between pb-1.5 border-b border-indigo-200/50 text-[10px] uppercase font-bold text-indigo-700 tracking-wider">
                        <span>Pratinjau Kalkulasi Resmi (SKPL)</span>
                        <span class="font-mono text-indigo-500">Live Preview</span>
                    </div>
                    <div class="mt-2 grid grid-cols-3 gap-2 text-center">
                        <div class="p-1.5 rounded-xl bg-white/80 border border-slate-200/60">
                            <div class="text-[10px] text-slate-500">Biaya Platform</div>
                            <div id="tx-fee-amount" class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5">Rp 0</div>
                        </div>
                        <div class="p-1.5 rounded-xl bg-indigo-600/10 border border-indigo-200/80">
                            <div class="text-[10px] text-indigo-700 font-semibold">Total Pembeli</div>
                            <div id="tx-buyer-total" class="font-bold text-indigo-900 text-xs sm:text-sm mt-0.5">Rp 0</div>
                        </div>
                        <div class="p-1.5 rounded-xl bg-emerald-600/10 border border-emerald-200/80">
                            <div class="text-[10px] text-emerald-700 font-semibold">Hak Bersih Penjual</div>
                            <div id="tx-seller-net" class="font-bold text-emerald-900 text-xs sm:text-sm mt-0.5">Rp 0</div>
                        </div>
                    </div>
                </div>

                <!-- Ketentuan Penyerahan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="tx-delivery-method" class="block font-bold text-slate-700 mb-1">Metode Penyerahan: <span class="text-rose-500">*</span></label>
                        <select name="delivery_method" id="tx-delivery-method" required class="glass-input text-xs w-full py-2 px-3">
                            <option value="DIRECT_CHAT" selected>Melalui Chat Transaksi</option>
                            <option value="INSTANT">Pengiriman Otomatis (Instan)</option>
                        </select>
                    </div>
                    <div>
                        <label for="tx-delivery-minutes" class="block font-bold text-slate-700 mb-1">Batas Waktu Penyerahan: <span class="text-rose-500">*</span></label>
                        <div class="flex items-center gap-1.5">
                            <input type="number"
                                   name="delivery_within_minutes"
                                   id="tx-delivery-minutes"
                                   required
                                   min="1"
                                   max="10080"
                                   value="60"
                                   class="glass-input text-xs w-full py-2 px-3">
                            <span class="text-slate-500 shrink-0 font-medium">Menit</span>
                        </div>
                    </div>
                </div>

                <!-- Catatan Tambahan -->
                <div>
                    <label for="tx-note" class="block font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional):</label>
                    <input type="text"
                           name="agreement_note"
                           id="tx-note"
                           maxlength="1000"
                           placeholder="Contoh: Akun lengkap dengan email pertama dan bukti top-up."
                           class="glass-input text-xs w-full py-2 px-3">
                </div>

                <!-- Footer Buttons Step 1 -->
                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" id="btn-cancel-tx-agreement-modal" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="button" id="btn-tx-review-step" class="py-2 px-4 font-bold rounded-xl cursor-pointer shadow-sm hover:scale-[1.02] transition inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white">
                        <span>Periksa & Konfirmasi Data</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            <!-- STEP 2: Konfirmasi / Check Data -->
            <div id="tx-step-review" class="hidden space-y-3.5 text-xs">
                <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/80">
                    <div class="flex items-center gap-2 text-indigo-900 font-bold text-xs mb-1">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Konfirmasi Rincian Kesepakatan Transaksi</span>
                    </div>
                    <p class="text-[11px] text-indigo-700">Usulan ini akan diajukan ke ruang percakapan dengan pihak lawan. Pihak lawan dapat menyetujui (membentuk transaksi) atau menolak kesepakatan.</p>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2 text-slate-700">
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70">
                        <span class="text-slate-500">Pihak Lawan:</span>
                        <span id="tx-review-opponent" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70">
                        <span class="text-slate-500">Peran Anda:</span>
                        <span id="tx-review-role" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70">
                        <span class="text-slate-500">Produk & Varian:</span>
                        <span id="tx-review-variant" class="font-semibold text-slate-800 text-right truncate max-w-[240px]">-</span>
                    </div>
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70">
                        <span class="text-slate-500">Judul Item:</span>
                        <span id="tx-review-title" class="font-bold text-slate-900 text-right truncate max-w-[240px]">-</span>
                    </div>
                    <div class="pb-1.5 border-b border-slate-200/70">
                        <span class="text-slate-500 block mb-0.5">Deskripsi Penyerahan:</span>
                        <p id="tx-review-desc" class="text-[11px] text-slate-800 bg-white p-2 rounded-xl border border-slate-200/70 break-words line-clamp-3">-</p>
                    </div>
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70">
                        <span class="text-slate-500">Harga Dasar:</span>
                        <span id="tx-review-price" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70">
                        <span class="text-slate-500">Biaya Layanan (SKPL):</span>
                        <span id="tx-review-fee" class="font-medium text-slate-700">-</span>
                    </div>
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70 text-indigo-700 font-bold">
                        <span>Total Bayar Pembeli:</span>
                        <span id="tx-review-buyer-total">-</span>
                    </div>
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70 text-emerald-700 font-semibold">
                        <span>Hak Bersih Penjual:</span>
                        <span id="tx-review-seller-net">-</span>
                    </div>
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/70">
                        <span class="text-slate-500">Metode & Durasi:</span>
                        <span id="tx-review-delivery" class="font-medium text-slate-800">-</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block mb-0.5">Catatan:</span>
                        <span id="tx-review-note" class="text-[11px] text-slate-600 italic">-</span>
                    </div>
                </div>

                <!-- Footer Buttons Step 2 -->
                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" id="btn-tx-back-to-input" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold cursor-pointer">
                        &lsaquo; Ubah Kembali
                    </button>
                    <button type="submit" id="btn-tx-final-submit" class="py-2 px-4.5 font-bold rounded-xl cursor-pointer shadow-sm hover:scale-[1.02] transition bg-blue-600 hover:bg-blue-700 text-white">
                        Konfirmasi & Buat Kesepakatan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ==========================================
    // Modal Buat Kesepakatan di Halaman Transaksi
    // ==========================================
    const btnOpenTxModal = document.getElementById('btn-open-tx-agreement-modal');
    const btnCloseTxModal = document.getElementById('btn-close-tx-agreement-modal');
    const btnCancelTxModal = document.getElementById('btn-cancel-tx-agreement-modal');
    const modalTx = document.getElementById('modal-tx-agreement');

    function openTxModal() {
        if (modalTx) {
            modalTx.classList.remove('hidden');
            modalTx.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }
    }

    function closeTxModal() {
        if (modalTx) {
            modalTx.classList.add('hidden');
            modalTx.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }
    }

    if (btnOpenTxModal) btnOpenTxModal.addEventListener('click', openTxModal);
    if (btnCloseTxModal) btnCloseTxModal.addEventListener('click', closeTxModal);
    if (btnCancelTxModal) btnCancelTxModal.addEventListener('click', closeTxModal);

    // Live User Search (Langkah A)
    const userSearchInput = document.getElementById('tx-user-search-input');
    const userSearchDropdown = document.getElementById('tx-user-search-dropdown');
    const targetUserIdInput = document.getElementById('tx-target-user-id');
    const selectedUserCard = document.getElementById('tx-selected-user-card');
    const selectedAvatar = document.getElementById('tx-selected-avatar');
    const selectedUsername = document.getElementById('tx-selected-username');
    const selectedEmail = document.getElementById('tx-selected-email');
    const searchBoxWrapper = document.getElementById('tx-search-box-wrapper');
    const btnChangeSelectedUser = document.getElementById('btn-change-selected-user');

    let userSearchTimer = null;

    if (userSearchInput && userSearchDropdown) {
        userSearchInput.addEventListener('input', function () {
            clearTimeout(userSearchTimer);
            const query = this.value.trim();
            if (query.length === 0) {
                userSearchDropdown.classList.add('hidden');
                userSearchDropdown.innerHTML = '';
                return;
            }

            userSearchTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`{{ route('users.search') }}?q=${encodeURIComponent(query)}`);
                    if (res.ok) {
                        const data = await res.json();
                        const users = data.users || [];
                        if (users.length === 0) {
                            userSearchDropdown.innerHTML = '<div class="p-3 text-slate-500 text-center">Pengguna tidak ditemukan.</div>';
                        } else {
                            userSearchDropdown.innerHTML = users.map(u => {
                                const userAvatarHtml = window.MarketTrustAvatar
                                    ? window.MarketTrustAvatar.renderHtml(u.username, u.avatar_url, { size: 'w-7 h-7', textSize: 'text-xs' })
                                    : `<div class="w-7 h-7 rounded-full text-white font-bold text-xs flex items-center justify-center shrink-0" style="${u.avatar_style || 'background: linear-gradient(135deg, #4f46e5, #6366f1);'}">${u.avatar_initial || u.username.substring(0, 1).toUpperCase()}</div>`;
                                return `
                                <button type="button" class="w-full text-left p-2.5 hover:bg-indigo-50 transition flex items-center gap-2.5 cursor-pointer user-search-item"
                                        data-user-id="${u.user_id}"
                                        data-username="${u.username}"
                                        data-email="${u.email}"
                                        data-avatar-url="${u.avatar_url || ''}">
                                    ${userAvatarHtml}
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-slate-900 truncate">@${u.username}</div>
                                        <div class="text-[10px] text-slate-500 truncate">${u.email}</div>
                                    </div>
                                </button>
                            `;
                            }).join('');

                            userSearchDropdown.querySelectorAll('.user-search-item').forEach(item => {
                                item.addEventListener('click', function () {
                                    const uid = this.getAttribute('data-user-id');
                                    const uname = this.getAttribute('data-username');
                                    const umail = this.getAttribute('data-email');
                                    const uavatar = this.getAttribute('data-avatar-url');

                                    targetUserIdInput.value = uid;
                                    selectedUsername.textContent = '@' + uname;
                                    selectedEmail.textContent = umail;
                                    if (window.MarketTrustAvatar) {
                                        window.MarketTrustAvatar.applyToElement(selectedAvatar, uname, uavatar || null);
                                    } else {
                                        selectedAvatar.textContent = uname.substring(0, 1).toUpperCase();
                                    }

                                    selectedUserCard.classList.remove('hidden');
                                    selectedUserCard.classList.add('flex');
                                    searchBoxWrapper.classList.add('hidden');
                                    userSearchDropdown.classList.add('hidden');
                                });
                            });
                        }
                        userSearchDropdown.classList.remove('hidden');
                    }
                } catch (e) {
                    // Ignore network error
                }
            }, 250);
        });

        if (btnChangeSelectedUser) {
            btnChangeSelectedUser.addEventListener('click', function () {
                targetUserIdInput.value = '';
                selectedUserCard.classList.add('hidden');
                selectedUserCard.classList.remove('flex');
                searchBoxWrapper.classList.remove('hidden');
                userSearchInput.value = '';
                userSearchInput.focus();
            });
        }
    }

    // Live Fee Calculation in Tx Modal (SKPL 7 jenjang)
    const txPriceInput = document.getElementById('tx-base-price');
    const txFeeRadios = document.querySelectorAll('#modal-tx-agreement input[name="fee_type"]');
    const txFeeAmtEl = document.getElementById('tx-fee-amount');
    const txBuyerTotEl = document.getElementById('tx-buyer-total');
    const txSellerNetEl = document.getElementById('tx-seller-net');

    function formatRupiah(num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    let txCalcDebounce = null;
    async function updateTxCalculation() {
        if (!txPriceInput || !txFeeAmtEl || !txBuyerTotEl || !txSellerNetEl) return;
        const basePrice = parseFloat(txPriceInput.value) || 0;
        const checkedRadio = document.querySelector('#modal-tx-agreement input[name="fee_type"]:checked');
        const feeType = checkedRadio ? checkedRadio.value : 'EXCLUDE';

        if (basePrice < 5000) {
            txFeeAmtEl.textContent = 'Rp 0';
            txBuyerTotEl.textContent = 'Rp 0';
            txSellerNetEl.textContent = 'Rp 0';
            return;
        }

        try {
            const response = await fetch('{{ route('fee.preview') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    base_price: basePrice,
                    fee_type: feeType
                })
            });

            if (response.ok) {
                const result = await response.json();
                if (result.status === 'success' && result.data) {
                    txFeeAmtEl.textContent = formatRupiah(result.data.fee_amount);
                    txBuyerTotEl.textContent = formatRupiah(result.data.buyer_total);
                    txSellerNetEl.textContent = formatRupiah(result.data.seller_net);
                }
            }
        } catch (err) {
            // Ignore network err
        }
    }

    if (txPriceInput) {
        txPriceInput.addEventListener('input', function () {
            clearTimeout(txCalcDebounce);
            txCalcDebounce = setTimeout(updateTxCalculation, 250);
        });
        txFeeRadios.forEach(r => r.addEventListener('change', updateTxCalculation));
        updateTxCalculation();
    }

    // Review / Check Step before submission
    const btnTxReviewStep = document.getElementById('btn-tx-review-step');
    const btnTxBackToInput = document.getElementById('btn-tx-back-to-input');
    const txStepInput = document.getElementById('tx-step-input');
    const txStepReview = document.getElementById('tx-step-review');

    if (btnTxReviewStep && txStepInput && txStepReview) {
        btnTxReviewStep.addEventListener('click', function () {
            const form = document.getElementById('form-tx-direct-agreement');
            if (!targetUserIdInput.value) {
                alert('Silakan cari dan pilih user lawan transaksi terlebih dahulu.');
                userSearchInput.focus();
                return;
            }

            if (form && !form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const role = form.querySelector('input[name="role"]:checked')?.value === 'BUYER' ? 'Pembeli (Buyer)' : 'Penjual (Seller)';
            const variantSel = document.getElementById('tx-propose-variant');
            const variantText = variantSel?.options[variantSel.selectedIndex]?.text || '-';
            const title = document.getElementById('tx-item-title')?.value || '-';
            const desc = document.getElementById('tx-item-desc')?.value || '-';
            const price = document.getElementById('tx-base-price')?.value || '0';
            const feeType = form.querySelector('input[name="fee_type"]:checked')?.value || 'EXCLUDE';
            const feeAmt = txFeeAmtEl?.textContent || 'Rp 0';
            const buyerTot = txBuyerTotEl?.textContent || 'Rp 0';
            const sellerNet = txSellerNetEl?.textContent || 'Rp 0';
            const methodSel = document.getElementById('tx-delivery-method');
            const methodText = methodSel?.options[methodSel.selectedIndex]?.text || '-';
            const minutes = document.getElementById('tx-delivery-minutes')?.value || '60';
            const note = document.getElementById('tx-note')?.value || '-';

            document.getElementById('tx-review-opponent').textContent = selectedUsername.textContent;
            document.getElementById('tx-review-role').textContent = role;
            document.getElementById('tx-review-variant').textContent = variantText;
            document.getElementById('tx-review-title').textContent = title;
            document.getElementById('tx-review-desc').textContent = desc;
            document.getElementById('tx-review-price').textContent = 'Rp ' + Number(price).toLocaleString('id-ID');
            document.getElementById('tx-review-fee').textContent = feeAmt + ' (' + feeType + ')';
            document.getElementById('tx-review-buyer-total').textContent = buyerTot;
            document.getElementById('tx-review-seller-net').textContent = sellerNet;
            document.getElementById('tx-review-delivery').textContent = methodText + ' (' + minutes + ' Menit)';
            document.getElementById('tx-review-note').textContent = note.trim() || 'Tidak ada catatan';

            txStepInput.classList.add('hidden');
            txStepReview.classList.remove('hidden');
        });

        if (btnTxBackToInput) {
            btnTxBackToInput.addEventListener('click', function () {
                txStepReview.classList.add('hidden');
                txStepInput.classList.remove('hidden');
            });
        }
    }

    // ==========================================
    // Waiting Payment Auto-Reconciliation
    // ==========================================
    const waitingItems = Array.from(document.querySelectorAll('[data-waiting-payment-item]'));
    if (waitingItems.length === 0) return;

    const csrfToken = '{{ csrf_token() }}';
    let isChecking = false;

    async function reconcileWaitingItems() {
        if (isChecking) return;
        isChecking = true;

        try {
            for (const item of waitingItems) {
                const syncUrl = item.getAttribute('data-sync-url');
                if (!syncUrl) continue;

                const res = await fetch(syncUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                if (res.ok) {
                    const data = await res.json();
                    if (['success', 'already_paid', 'paid', 'expired', 'cancelled', 'held_for_reconciliation'].includes(data.status)) {
                        window.location.reload();
                        return;
                    }
                }
            }
        } catch (err) {
            // Abaikan kendala jaringan sementara
        } finally {
            isChecking = false;
        }
    }

    waitingItems.forEach(function (item) {
        const rawMs = item.getAttribute('data-remaining-ms');
        if (rawMs === null || rawMs === '') return;

        const remainingMs = parseInt(rawMs, 10);
        if (isNaN(remainingMs)) return;

        if (remainingMs <= 0) {
            reconcileWaitingItems();
        } else {
            setTimeout(function () {
                reconcileWaitingItems();
            }, remainingMs + 500);
        }
    });

    setInterval(function () {
        reconcileWaitingItems();
    }, 25000);
});
</script>
@endpush
