@extends('layouts.admin')

@section('title', 'Manajemen Transaksi')

@section('content')
@php
    use App\Support\AdminLabelFormatter;
@endphp
<div class="py-8 sm:py-10" data-cy="admin-transactions-page">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-600 mb-1">
                    <a href="{{ route('admin.dashboard') }}" class="hover:underline">Panel Administrasi</a>
                    <span>&bull;</span>
                    <span>Operasional Keuangan</span>
                    <span>&bull;</span>
                    <span class="text-slate-500">Transaksi</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Manajemen Transaksi
                </h1>
                <p class="text-sm text-slate-600 mt-1 max-w-3xl">
                    Pantau seluruh transaksi berjalan, proses pencairan dana penjual, pengembalian dana pembeli, peninjauan pembatalan, serta kewajiban KEEP.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @php
                    $activeExportCount = $recentExports->filter(fn ($e) => $e->isInProgress())->count();
                @endphp
                <button
                    type="button"
                    onclick="openExportModal('filtered')"
                    class="glass-btn-primary text-xs sm:text-sm py-2 px-3.5 inline-flex items-center gap-2"
                    data-cy="btn-open-export-modal"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Ekspor Data</span>
                    <span
                        id="export-active-badge"
                        class="{{ $activeExportCount > 0 ? '' : 'hidden' }} ml-0.5 px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-white/25 text-white"
                    >
                        {{ $activeExportCount }}
                    </span>
                </button>

                <button
                    type="button"
                    onclick="openDisruptionModal()"
                    class="glass-btn-secondary text-xs sm:text-sm py-2 px-3.5 inline-flex items-center gap-2 text-amber-800 border-amber-200 bg-amber-50/80 hover:bg-amber-100/80"
                    data-cy="btn-open-disruption-modal"
                >
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                    </svg>
                    <span>Pengumuman Gangguan</span>
                </button>
            </div>
        </div>

        <!-- 4 Kartu Ringkasan KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.transactions.index', ['tab' => 'all']) }}"
               class="glass-card p-4 sm:p-5 border transition group block {{ $currentTab === 'all' ? 'border-indigo-300 ring-1 ring-indigo-200/70' : 'border-white/80 hover:border-indigo-200' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Transaksi</span>
                    <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black text-slate-900 mt-2">{{ number_format($txSummary['total_transactions'], 0, ',', '.') }}</div>
                <p class="text-[11px] text-slate-500 mt-0.5">Seluruh transaksi tercatat</p>
            </a>

            <a href="{{ route('admin.transactions.index', ['tab' => 'payout']) }}"
               class="glass-card p-4 sm:p-5 border transition group block {{ $currentTab === 'payout' ? 'border-emerald-300 ring-1 ring-emerald-200/70' : 'border-white/80 hover:border-emerald-200' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Antrean Pencairan</span>
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black {{ $payoutQueueCount > 0 ? 'text-emerald-600' : 'text-slate-900' }} mt-2">{{ $payoutQueueCount }}</div>
                <p class="text-[11px] text-slate-500 mt-0.5">Siap dicairkan ke penjual</p>
            </a>

            <a href="{{ route('admin.transactions.index', ['tab' => 'refund']) }}"
               class="glass-card p-4 sm:p-5 border transition group block {{ $currentTab === 'refund' ? 'border-sky-300 ring-1 ring-sky-200/70' : 'border-white/80 hover:border-sky-200' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Antrean Pengembalian</span>
                    <div class="w-8 h-8 rounded-xl bg-sky-500/10 text-sky-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black {{ $refundQueueCount > 0 ? 'text-sky-600' : 'text-slate-900' }} mt-2">{{ $refundQueueCount }}</div>
                <p class="text-[11px] text-slate-500 mt-0.5">Menunggu refund ke pembeli</p>
            </a>

            <a href="{{ route('admin.transactions.index', ['tab' => $pendingCancellationsCount > 0 ? 'cancellations' : 'keep']) }}"
               class="glass-card p-4 sm:p-5 border transition group block {{ in_array($currentTab, ['cancellations', 'keep'], true) ? 'border-amber-300 ring-1 ring-amber-200/70' : 'border-white/80 hover:border-amber-200' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pembatalan &amp; KEEP</span>
                    <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black {{ $pendingCancellationsCount > 0 ? 'text-amber-600' : 'text-slate-900' }} mt-2">{{ $pendingCancellationsCount }}</div>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Menunggu tinjauan &bull; {{ $txSummary['open_keep_count'] }} KEEP aktif
                </p>
            </a>
        </div>

        <!-- Panel Riwayat & Antrean Ekspor Data Transaksi -->
        <div
            id="export-history-panel"
            class="glass-panel overflow-hidden border border-white/80 shadow-sm {{ $recentExports->isEmpty() ? 'hidden' : '' }}"
            data-cy="export-history-panel"
        >
            <div class="px-4 sm:px-6 py-3.5 bg-white/60 border-b border-slate-200/70 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Riwayat &amp; Antrean Ekspor Transaksi</h2>
                        <p id="export-polling-indicator" class="text-[11px] text-slate-500 flex items-center gap-1.5">
                            @if ($activeExportCount > 0)
                                <span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse inline-block"></span>
                                <span>Memproses antrean latar belakang secara otomatis...</span>
                            @else
                                <span>Berkas ekspor disimpan privat dan siap diunduh kapan saja oleh administrator.</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick="fetchExportStatus()"
                        class="glass-btn-secondary text-[11px] py-1.5 px-2.5 inline-flex items-center gap-1"
                        title="Perbarui status antrean ekspor"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Segarkan</span>
                    </button>
                    <button
                        type="button"
                        onclick="toggleExportHistoryBody()"
                        id="btn-toggle-export-history"
                        class="glass-btn-secondary text-[11px] py-1.5 px-2.5"
                    >
                        Sembunyikan
                    </button>
                </div>
            </div>

            <div id="export-history-body" class="p-4 sm:p-5">
                <div id="export-toast-banner" class="hidden mb-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold border"></div>
                <div id="export-history-list" class="space-y-2.5">
                    @foreach ($recentExports as $export)
                        <div class="p-3 rounded-xl bg-white/75 border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3" data-cy="export-item-{{ $export->export_id }}">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-slate-900">#EXP-{{ $export->export_id }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $export->format === 'xlsx' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200' }}">
                                        {{ $export->formatLabel() }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $export->statusBadgeClass() }}" data-cy="export-status-{{ $export->export_id }}">
                                        {{ $export->statusLabel() }}
                                    </span>
                                    <span class="text-[11px] text-slate-500">
                                        {{ $export->columnCount() }} kolom &bull; {{ $export->scopeSummary() }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-x-3 gap-y-0.5">
                                    <span>Oleh: <strong class="text-slate-700">{{ $export->requester?->username ?? 'Administrator' }}</strong></span>
                                    <span>{{ $export->created_at?->format('d M Y, H:i') }}</span>
                                    @if ($export->isCompleted())
                                        <span>{{ number_format((int) ($export->total_rows ?? 0), 0, ',', '.') }} baris &bull; {{ $export->formattedFileSize() }}</span>
                                    @elseif ($export->isInProgress())
                                        <span class="text-indigo-700 font-semibold">
                                            {{ $export->total_rows !== null ? number_format($export->processed_rows, 0, ',', '.') . ' / ' . number_format($export->total_rows, 0, ',', '.') . ' baris (' . $export->progressPercentage() . '%)' : 'Menunggu antrean worker...' }}
                                        </span>
                                    @elseif ($export->isFailed() && $export->error_message)
                                        <span class="text-rose-600 font-medium">{{ $export->error_message }}</span>
                                    @endif
                                </div>
                                @if ($export->isInProgress())
                                    <div class="w-full max-w-md h-1.5 bg-slate-200 rounded-full overflow-hidden mt-1">
                                        <div class="h-full bg-indigo-600 rounded-full transition-all duration-300" style="width: {{ $export->progressPercentage() }}%"></div>
                                    </div>
                                @endif
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if ($export->isCompleted() && $export->hasStoredFile())
                                    <a
                                        href="{{ route('admin.transactions.exports.download', $export) }}"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1.5 transition shadow-xs"
                                        data-cy="btn-download-export-{{ $export->export_id }}"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                        <span>Unduh</span>
                                    </a>
                                @endif

                                @if (! $export->isProcessing())
                                    <button
                                        type="button"
                                        onclick="deleteExportItem('{{ route('admin.transactions.exports.destroy', $export) }}')"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-600 font-semibold text-xs transition"
                                        title="Hapus riwayat dan berkas ekspor"
                                        data-cy="btn-delete-export-{{ $export->export_id }}"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Panel Utama Berbasis Tab -->
        <div class="glass-panel overflow-hidden border border-white/80 shadow-md">
            <!-- Navigasi Tab -->
            <div class="border-b border-slate-200/70 bg-white/50 px-4 sm:px-6 pt-3">
                <nav class="flex space-x-2 sm:space-x-5 -mb-px overflow-x-auto" aria-label="Tab Manajemen Transaksi">
                    <a href="{{ route('admin.transactions.index', ['tab' => 'all']) }}"
                       class="py-2.5 px-2.5 text-xs sm:text-sm font-semibold border-b-2 transition flex items-center gap-2 shrink-0 {{ $currentTab === 'all' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}"
                       data-cy="tab-tx-all">
                        <span>Semua Transaksi</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full {{ $currentTab === 'all' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $txSummary['total_transactions'] }}
                        </span>
                    </a>

                    <a href="{{ route('admin.transactions.index', ['tab' => 'payout']) }}"
                       class="py-2.5 px-2.5 text-xs sm:text-sm font-semibold border-b-2 transition flex items-center gap-2 shrink-0 {{ $currentTab === 'payout' ? 'border-emerald-600 text-emerald-700 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}"
                       data-cy="tab-tx-payout">
                        <span>Pencairan Dana</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full {{ $payoutQueueCount > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $payoutQueueCount }}
                        </span>
                    </a>

                    <a href="{{ route('admin.transactions.index', ['tab' => 'refund']) }}"
                       class="py-2.5 px-2.5 text-xs sm:text-sm font-semibold border-b-2 transition flex items-center gap-2 shrink-0 {{ $currentTab === 'refund' ? 'border-sky-600 text-sky-700 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}"
                       data-cy="tab-tx-refund">
                        <span>Pengembalian Dana</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full {{ $refundQueueCount > 0 ? 'bg-sky-100 text-sky-800' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $refundQueueCount }}
                        </span>
                    </a>

                    <a href="{{ route('admin.transactions.index', ['tab' => 'cancellations']) }}"
                       class="py-2.5 px-2.5 text-xs sm:text-sm font-semibold border-b-2 transition flex items-center gap-2 shrink-0 {{ $currentTab === 'cancellations' ? 'border-amber-600 text-amber-700 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}"
                       data-cy="tab-tx-cancellations">
                        <span>Pengajuan Pembatalan</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full {{ $pendingCancellationsCount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $pendingCancellationsCount }}
                        </span>
                    </a>

                    <a href="{{ route('admin.transactions.index', ['tab' => 'keep']) }}"
                       class="py-2.5 px-2.5 text-xs sm:text-sm font-semibold border-b-2 transition flex items-center gap-2 shrink-0 {{ $currentTab === 'keep' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}"
                       data-cy="tab-tx-keep">
                        <span>Kewajiban KEEP &amp; Riwayat</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full {{ $txSummary['open_keep_count'] > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $txSummary['open_keep_count'] }}
                        </span>
                    </a>
                </nav>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 1: SEMUA TRANSAKSI                                    -->
            <!-- ========================================================= -->
            @if ($currentTab === 'all')
                <div class="p-4 sm:p-6 space-y-5">
                    <!-- Filter & Pencarian -->
                    <form action="{{ route('admin.transactions.index') }}" method="GET" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                        <input type="hidden" name="tab" value="all">
                        <div class="flex flex-wrap items-center gap-2">
                            <select name="status" class="glass-input text-xs py-2 px-3 rounded-xl min-w-[190px]" data-cy="filter-tx-status">
                                <option value="">Semua Status</option>
                                <option value="ACTIVE_ESCROW" {{ $statusFilter === 'ACTIVE_ESCROW' ? 'selected' : '' }}>Transaksi Berjalan</option>
                                <option value="WAITING_PAYMENT" {{ $statusFilter === 'WAITING_PAYMENT' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                                <option value="PAID" {{ $statusFilter === 'PAID' ? 'selected' : '' }}>Sudah Dibayar (Menunggu Kirim)</option>
                                <option value="DELIVERED" {{ $statusFilter === 'DELIVERED' ? 'selected' : '' }}>Item Diserahkan (Menunggu Konfirmasi)</option>
                                <option value="CONFIRMED" {{ $statusFilter === 'CONFIRMED' ? 'selected' : '' }}>Dikonfirmasi Pembeli (Siap Pencairan)</option>
                                <option value="DISPUTED" {{ $statusFilter === 'DISPUTED' ? 'selected' : '' }}>Dalam Komplain</option>
                                <option value="COMPLETED" {{ $statusFilter === 'COMPLETED' ? 'selected' : '' }}>Pesanan Selesai</option>
                                <option value="REFUNDED" {{ $statusFilter === 'REFUNDED' ? 'selected' : '' }}>Dana Dikembalikan</option>
                                <option value="CANCELLED" {{ $statusFilter === 'CANCELLED' ? 'selected' : '' }}>Dibatalkan</option>
                                <option value="FAILED" {{ $statusFilter === 'FAILED' ? 'selected' : '' }}>Pencairan Bermasalah / Gagal</option>
                            </select>

                            <div class="relative w-full sm:w-64">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </div>
                                <input
                                    type="text"
                                    name="search"
                                    value="{{ $search }}"
                                    placeholder="Cari ID, item, pembeli, penjual..."
                                    class="glass-input text-xs py-2 pl-9 pr-3 w-full rounded-xl"
                                    data-cy="input-tx-search"
                                >
                            </div>

                            <button type="submit" class="glass-btn-primary text-xs py-2 px-4">
                                Terapkan
                            </button>

                            @if ($statusFilter !== '' || $search !== '' || $transactionIdFilter !== null)
                                <a href="{{ route('admin.transactions.index', ['tab' => 'all']) }}" class="glass-btn-secondary text-xs py-2 px-3">
                                    Reset
                                </a>
                            @endif
                        </div>

                        <div class="text-xs text-slate-500">
                            @if ($transactionIdFilter !== null)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200 mr-2">
                                    Menampilkan Transaksi #TX-{{ $transactionIdFilter }}
                                </span>
                            @endif
                            Menampilkan <strong class="text-slate-800">{{ $transactions->total() }}</strong> transaksi
                        </div>
                    </form>

                    @if ($transactions->isEmpty())
                        <div class="text-center py-12 text-slate-500">
                            <p class="text-sm font-semibold text-slate-700">Tidak ada transaksi yang sesuai filter</p>
                            <p class="text-xs text-slate-400 mt-1">Coba ubah kriteria status atau kata kunci pencarian.</p>
                        </div>
                    @else
                        <!-- Bilah Aksi Seleksi Baris untuk Ekspor Manual -->
                        <div
                            id="tx-selection-bar"
                            class="hidden px-4 py-2.5 rounded-xl bg-indigo-50/90 border border-indigo-200 flex flex-wrap items-center justify-between gap-2"
                            data-cy="tx-selection-bar"
                        >
                            <div class="text-xs font-semibold text-indigo-900">
                                <span id="tx-selected-count" class="font-extrabold">0</span> transaksi dipilih pada halaman ini
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    onclick="openExportModal('selected')"
                                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs inline-flex items-center gap-1.5 transition"
                                    data-cy="btn-export-selected"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <span>Ekspor Terpilih</span>
                                </button>
                                <button
                                    type="button"
                                    onclick="clearTransactionSelection()"
                                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold text-xs transition"
                                >
                                    Batalkan Pilihan
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                                        <th class="py-2.5 px-3 w-9">
                                            <input
                                                type="checkbox"
                                                id="tx-select-all"
                                                onchange="toggleSelectAllTransactions(this.checked)"
                                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                                aria-label="Pilih semua transaksi di halaman ini"
                                                data-cy="checkbox-tx-select-all"
                                            >
                                        </th>
                                        <th class="py-2.5 px-3">ID Transaksi</th>
                                        <th class="py-2.5 px-3">Item Kesepakatan</th>
                                        <th class="py-2.5 px-3">Pembeli</th>
                                        <th class="py-2.5 px-3">Penjual</th>
                                        <th class="py-2.5 px-3">Nilai Transaksi</th>
                                        <th class="py-2.5 px-3">Status</th>
                                        <th class="py-2.5 px-3 text-right">Rincian</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($transactions as $tx)
                                        <tr class="hover:bg-slate-50/60 transition" data-cy="tx-row-{{ $tx->transaction_id }}">
                                            <td class="py-3 px-3">
                                                <input
                                                    type="checkbox"
                                                    value="{{ $tx->transaction_id }}"
                                                    onchange="updateTransactionSelectionState()"
                                                    class="tx-row-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                                    aria-label="Pilih transaksi #TX-{{ $tx->transaction_id }}"
                                                    data-cy="checkbox-tx-row-{{ $tx->transaction_id }}"
                                                >
                                            </td>
                                            <td class="py-3 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                                #TX-{{ $tx->transaction_id }}
                                            </td>
                                            <td class="py-3 px-3">
                                                <div class="font-bold text-slate-800 line-clamp-1">
                                                    {{ $tx->agreement?->item_title ?? 'Produk Digital' }}
                                                </div>
                                                <div class="text-[10px] text-slate-400">
                                                    {{ $tx->source_type->label() }}
                                                </div>
                                            </td>
                                            <td class="py-3 px-3 text-slate-700">
                                                {{ $tx->agreement?->buyer?->username ?? '-' }}
                                            </td>
                                            <td class="py-3 px-3 text-slate-700">
                                                {{ $tx->agreement?->seller?->username ?? '-' }}
                                            </td>
                                            <td class="py-3 px-3 font-bold text-slate-900 whitespace-nowrap">
                                                Rp {{ number_format($tx->agreement?->buyer_total ?? 0, 0, ',', '.') }}
                                            </td>
                                            <td class="py-3 px-3">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $tx->status->badgeClass() }}" data-cy="tx-status-{{ $tx->transaction_id }}">
                                                    {{ $tx->status->label() }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                                <a href="{{ route('transactions.show', $tx) }}" class="glass-btn-secondary text-xs py-1 px-2.5">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="pt-3 border-t border-slate-100">
                            {{ $transactions->links() }}
                        </div>
                    @endif
                </div>
            @endif

            <!-- ========================================================= -->
            <!-- TAB 2: ANTREAN PENCAIRAN DANA (PAYOUT)                    -->
            <!-- ========================================================= -->
            @if ($currentTab === 'payout')
                <div class="p-4 sm:p-6 space-y-4" data-cy="section-payout-queue">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Antrean Pencairan Dana Penjual</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Transaksi yang telah dikonfirmasi pembeli atau diputuskan cair ke penjual. Potongan kewajiban KEEP dihitung otomatis.
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $payoutCandidates->count() > 0 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                            {{ $payoutCandidates->count() }} Menunggu Pencairan
                        </span>
                    </div>

                    @if ($payoutCandidates->isEmpty())
                        <div class="text-center py-10 text-slate-500">
                            <p class="text-sm font-semibold text-slate-700">Tidak ada antrean pencairan dana</p>
                            <p class="text-xs text-slate-400 mt-1">Seluruh pencairan dana penjual telah diproses.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                                        <th class="py-2.5 px-3">Transaksi</th>
                                        <th class="py-2.5 px-3">Penjual &amp; Rekening Tujuan</th>
                                        <th class="py-2.5 px-3">Hak Kotor Penjual</th>
                                        <th class="py-2.5 px-3">Potongan KEEP</th>
                                        <th class="py-2.5 px-3">Nominal Bersih</th>
                                        <th class="py-2.5 px-3">Status</th>
                                        <th class="py-2.5 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($payoutCandidates as $tx)
                                        @php
                                            $preview = $payoutPreviews[$tx->transaction_id] ?? [
                                                'gross_amount' => (float) ($tx->agreement?->seller_net ?? 0),
                                                'keep_deducted_amount' => 0.0,
                                                'net_amount' => (float) ($tx->agreement?->seller_net ?? 0),
                                                'total_open_keep_before' => 0.0,
                                                'remaining_keep_after' => 0.0,
                                                'has_valid_destination' => false,
                                                'destination' => null,
                                            ];
                                            $dest = $preview['destination'];
                                            $settlement = $tx->settlement;
                                            $latestAttempt = $settlement?->relationLoaded('attempts')
                                                ? $settlement->attempts->first()
                                                : null;
                                            $destTypeLabel = $dest ? AdminLabelFormatter::destinationType($dest['destination_type'] ?? null) : '-';
                                            $destSummary = $dest
                                                ? trim($destTypeLabel . (! empty($dest['destination_provider']) ? ' ' . $dest['destination_provider'] : '') . ' - ' . ($dest['destination_number'] ?? 'QRIS') . ' a.n. ' . ($dest['destination_holder'] ?? '-'))
                                                : 'Rekening belum dilengkapi';
                                        @endphp
                                        <tr class="hover:bg-slate-50/50 transition" data-cy="payout-row-{{ $tx->transaction_id }}">
                                            <td class="py-3 px-3">
                                                <a href="{{ route('transactions.show', $tx) }}" class="font-mono font-bold text-indigo-600 hover:underline">
                                                    #TX-{{ $tx->transaction_id }}
                                                </a>
                                                <div class="text-[11px] font-semibold text-slate-800 line-clamp-1">
                                                    {{ $tx->agreement?->item_title ?? 'Produk Digital' }}
                                                </div>
                                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                                    {{ $tx->complaint && strtoupper((string) $tx->complaint->decision) === 'PAYOUT' ? 'Putusan Komplain: Pencairan' : 'Dikonfirmasi Pembeli' }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3">
                                                <div class="font-bold text-slate-900">{{ $tx->agreement?->seller?->username ?? '-' }}</div>
                                                @if ($preview['has_valid_destination'] && $dest)
                                                    <div class="text-[11px] text-emerald-700 font-semibold" data-cy="payout-destination-valid-{{ $tx->transaction_id }}">
                                                        {{ $destTypeLabel }}{{ ! empty($dest['destination_provider']) ? ' • ' . $dest['destination_provider'] : '' }}
                                                    </div>
                                                    <div class="text-[10px] text-slate-500">
                                                        {{ $dest['destination_number'] ?? 'QRIS' }} a.n. {{ $dest['destination_holder'] }}
                                                    </div>
                                                @else
                                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200" data-cy="payout-destination-missing-{{ $tx->transaction_id }}">
                                                        Ditahan: Rekening Belum Lengkap
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 font-semibold text-slate-900 whitespace-nowrap" data-cy="payout-gross-{{ $tx->transaction_id }}">
                                                Rp {{ number_format($preview['gross_amount'], 0, ',', '.') }}
                                            </td>
                                            <td class="py-3 px-3 whitespace-nowrap" data-cy="payout-keep-{{ $tx->transaction_id }}">
                                                <div class="font-bold {{ $preview['keep_deducted_amount'] > 0 ? 'text-rose-600' : 'text-slate-600' }}">
                                                    - Rp {{ number_format($preview['keep_deducted_amount'], 0, ',', '.') }}
                                                </div>
                                                @if ($preview['remaining_keep_after'] > 0)
                                                    <div class="text-[10px] text-amber-700 font-semibold" data-cy="payout-keep-carryover-{{ $tx->transaction_id }}">
                                                        Sisa dilanjutkan: Rp {{ number_format($preview['remaining_keep_after'], 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 font-extrabold text-emerald-700 text-sm whitespace-nowrap" data-cy="payout-net-{{ $tx->transaction_id }}">
                                                Rp {{ number_format($preview['net_amount'], 0, ',', '.') }}
                                            </td>
                                            <td class="py-3 px-3">
                                                @if ($latestAttempt)
                                                    <span
                                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $latestAttempt->status === 'FAILED' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-amber-100 text-amber-800 border-amber-200' }}"
                                                        data-cy="payout-attempt-badge-{{ $tx->transaction_id }}"
                                                    >
                                                        Percobaan #{{ $latestAttempt->attempt_no }}: {{ AdminLabelFormatter::settlementAttemptStatus($latestAttempt->status) }}
                                                    </span>
                                                    <div class="text-[10px] text-slate-500 mt-0.5 line-clamp-2">
                                                        {{ $latestAttempt->failure_reason }}
                                                    </div>
                                                @elseif ($settlement)
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                        {{ AdminLabelFormatter::settlementStatus($settlement->status) }}
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                                        Menunggu Pencairan
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap space-x-1">
                                                @if ($preview['has_valid_destination'])
                                                    <form action="{{ route('admin.settlements.sync-destination', $tx) }}" method="POST" class="inline">
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition inline-flex items-center gap-1"
                                                            title="Sinkronkan rekening pencairan aktif terbaru milik penjual"
                                                            data-cy="btn-sync-destination-{{ $tx->transaction_id }}"
                                                        >
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                            </svg>
                                                            <span>Sinkronkan</span>
                                                        </button>
                                                    </form>
                                                @endif
                                                <button
                                                    type="button"
                                                    onclick="openPayoutModal(
                                                        {{ $tx->transaction_id }},
                                                        @js($tx->agreement?->seller?->username ?? ''),
                                                        {{ $preview['gross_amount'] }},
                                                        {{ $preview['keep_deducted_amount'] }},
                                                        {{ $preview['net_amount'] }},
                                                        {{ $preview['has_valid_destination'] ? 'true' : 'false' }},
                                                        @js($destSummary)
                                                    )"
                                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition"
                                                    data-cy="btn-open-payout-modal-{{ $tx->transaction_id }}"
                                                >
                                                    {{ $latestAttempt ? 'Ulangi Pencairan' : 'Catat Pencairan' }}
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

            <!-- ========================================================= -->
            <!-- TAB 3: ANTREAN PENGEMBALIAN DANA (REFUND)                 -->
            <!-- ========================================================= -->
            @if ($currentTab === 'refund')
                <div class="p-4 sm:p-6 space-y-4" data-cy="section-refund-queue">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Antrean Pengembalian Dana Pembeli</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Transaksi dengan putusan pengembalian dana dari komplain atau pembatalan pasca-bayar. Kewajiban KEEP penjual tidak memotong hak pengembalian pembeli.
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $refundCandidates->count() > 0 ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'bg-slate-100 text-slate-600' }}">
                            {{ $refundCandidates->count() }} Menunggu Pengembalian
                        </span>
                    </div>

                    @if ($refundCandidates->isEmpty())
                        <div class="text-center py-10 text-slate-500">
                            <p class="text-sm font-semibold text-slate-700">Tidak ada antrean pengembalian dana</p>
                            <p class="text-xs text-slate-400 mt-1">Seluruh pengembalian dana pembeli telah selesai diproses.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                                        <th class="py-2.5 px-3">Transaksi</th>
                                        <th class="py-2.5 px-3">Pembeli</th>
                                        <th class="py-2.5 px-3">Dasar Pengembalian</th>
                                        <th class="py-2.5 px-3">Beban KEEP Penjual</th>
                                        <th class="py-2.5 px-3">Nominal Pengembalian</th>
                                        <th class="py-2.5 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($refundCandidates as $tx)
                                        @php
                                            $rPreview = $refundPreviews[$tx->transaction_id] ?? [
                                                'source' => 'POST_PAYMENT_CANCELLATION',
                                                'gross_amount' => (float) ($tx->agreement?->buyer_total ?? 0),
                                                'refund_amount' => (float) ($tx->agreement?->buyer_total ?? 0),
                                                'responsible_party' => null,
                                                'seller_keep_amount' => 0.0,
                                            ];
                                        @endphp
                                        <tr class="hover:bg-slate-50/50 transition" data-cy="refund-row-{{ $tx->transaction_id }}">
                                            <td class="py-3 px-3">
                                                <a href="{{ route('transactions.show', $tx) }}" class="font-mono font-bold text-indigo-600 hover:underline">
                                                    #TX-{{ $tx->transaction_id }}
                                                </a>
                                                <div class="text-[11px] font-semibold text-slate-800 line-clamp-1">
                                                    {{ $tx->agreement?->item_title ?? 'Produk Digital' }}
                                                </div>
                                            </td>
                                            <td class="py-3 px-3 font-bold text-slate-900">
                                                {{ $tx->agreement?->buyer?->username ?? '-' }}
                                            </td>
                                            <td class="py-3 px-3">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200" data-cy="refund-source-{{ $tx->transaction_id }}">
                                                    {{ $rPreview['source'] === 'COMPLAINT_DECISION' ? 'Putusan Komplain' : 'Pembatalan Pasca-Bayar' }}
                                                </span>
                                                @if ($rPreview['responsible_party'])
                                                    <div class="text-[10px] text-slate-500 mt-0.5">
                                                        Pihak Bertanggung Jawab: <strong>{{ AdminLabelFormatter::responsibleParty($rPreview['responsible_party']) }}</strong>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 whitespace-nowrap">
                                                @if ($rPreview['seller_keep_amount'] > 0)
                                                    <span class="font-semibold text-rose-700">
                                                        Rp {{ number_format($rPreview['seller_keep_amount'], 0, ',', '.') }}
                                                    </span>
                                                    <span class="block text-[10px] text-slate-400">Dibebankan ke penjual</span>
                                                @else
                                                    <span class="text-slate-400">Rp 0</span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 font-extrabold text-indigo-700 text-sm whitespace-nowrap" data-cy="refund-amount-{{ $tx->transaction_id }}">
                                                Rp {{ number_format($rPreview['refund_amount'], 0, ',', '.') }}
                                            </td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    onclick="openRefundModal(
                                                        {{ $tx->transaction_id }},
                                                        @js($tx->agreement?->buyer?->username ?? ''),
                                                        {{ $rPreview['refund_amount'] }}
                                                    )"
                                                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition"
                                                    data-cy="btn-open-refund-modal-{{ $tx->transaction_id }}"
                                                >
                                                    Catat Pengembalian
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

            <!-- ========================================================= -->
            <!-- TAB 4: ANTREAN PENGAJUAN PEMBATALAN                       -->
            <!-- ========================================================= -->
            @if ($currentTab === 'cancellations')
                <div class="p-4 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Antrean Pengajuan Pembatalan</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Permintaan pembatalan transaksi yang telah dibayar sebelum penjual menyerahkan produk.
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $pendingCancellations->count() > 0 ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600' }}">
                            {{ $pendingCancellations->count() }} Menunggu Tinjauan
                        </span>
                    </div>

                    @if ($pendingCancellations->isEmpty())
                        <div class="text-center py-10 text-slate-500">
                            <p class="text-sm font-semibold text-slate-700">Tidak ada pengajuan pembatalan</p>
                            <p class="text-xs text-slate-400 mt-1">Belum ada permintaan pembatalan pasca-bayar yang perlu ditinjau.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                                        <th class="py-2.5 px-3">ID Pengajuan</th>
                                        <th class="py-2.5 px-3">Transaksi</th>
                                        <th class="py-2.5 px-3">Pemohon</th>
                                        <th class="py-2.5 px-3">Alasan Pengajuan</th>
                                        <th class="py-2.5 px-3">Waktu Pengajuan</th>
                                        <th class="py-2.5 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($pendingCancellations as $canc)
                                        <tr class="hover:bg-slate-50/50 transition">
                                            <td class="py-3 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                                #CAN-{{ $canc->cancellation_id }}
                                            </td>
                                            <td class="py-3 px-3">
                                                <a href="{{ route('transactions.show', $canc->transaction) }}" class="font-bold text-indigo-600 hover:underline">
                                                    #TX-{{ $canc->transaction_id }}
                                                </a>
                                                <div class="text-[10px] text-slate-500">
                                                    {{ $canc->transaction->agreement?->item_title ?? 'Produk Digital' }}
                                                </div>
                                            </td>
                                            <td class="py-3 px-3">
                                                <span class="font-semibold text-slate-800">{{ $canc->requestedBy?->username }}</span>
                                                <span class="block text-[10px] text-slate-400">
                                                    {{ $canc->requested_by === $canc->transaction->agreement?->buyer_id ? 'Pembeli' : 'Penjual' }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 max-w-xs">
                                                <p class="line-clamp-2 text-slate-700 italic">
                                                    "{{ $canc->reason }}"
                                                </p>
                                            </td>
                                            <td class="py-3 px-3 text-slate-500 whitespace-nowrap">
                                                {{ $canc->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                            </td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    onclick="openReviewModal({{ $canc->cancellation_id }}, {{ $canc->transaction_id }}, @js($canc->requestedBy?->username ?? ''), @js($canc->reason ?? ''))"
                                                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition"
                                                >
                                                    Tinjau Pengajuan
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

            <!-- ========================================================= -->
            <!-- TAB 5: KEWAJIBAN KEEP & RIWAYAT PENYELESAIAN              -->
            <!-- ========================================================= -->
            @if ($currentTab === 'keep')
                <div class="p-4 sm:p-6 space-y-8" data-cy="section-keep-obligations">
                    <!-- Sub-section 1: Daftar Kewajiban KEEP -->
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Daftar Kewajiban KEEP Penjual</h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Biaya pemeliharaan transaksi yang dibebankan kepada penjual akibat pembatalan atas tanggung jawab penjual.
                                </p>
                            </div>
                            <span class="text-xs font-semibold text-slate-600 bg-slate-100 px-3 py-1 rounded-full">
                                Sisa Belum Lunas: <strong class="text-rose-600">Rp {{ number_format($txSummary['open_keep_total'], 0, ',', '.') }}</strong>
                            </span>
                        </div>

                        @if ($keepObligations->isEmpty())
                            <div class="text-center py-8 text-slate-500">
                                <p class="text-xs font-semibold">Belum ada kewajiban KEEP yang tercatat.</p>
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                                            <th class="py-2.5 px-3">ID KEEP</th>
                                            <th class="py-2.5 px-3">Penjual</th>
                                            <th class="py-2.5 px-3">Transaksi Asal</th>
                                            <th class="py-2.5 px-3">Kanal &amp; Aturan Hitung</th>
                                            <th class="py-2.5 px-3">Nominal Tagihan</th>
                                            <th class="py-2.5 px-3">Sisa Tagihan</th>
                                            <th class="py-2.5 px-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($keepObligations as $keep)
                                            <tr class="hover:bg-slate-50/50 transition" data-cy="keep-row-{{ $keep->keep_obligation_id }}">
                                                <td class="py-3 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                                    #KEEP-{{ $keep->keep_obligation_id }}
                                                </td>
                                                <td class="py-3 px-3">
                                                    <a href="{{ route('sellers.keep-ledger', $keep->seller_id) }}" class="font-bold text-indigo-600 hover:underline">
                                                        {{ $keep->seller?->username }}
                                                    </a>
                                                    <span class="block text-[10px] text-slate-400">ID Pengguna: {{ $keep->seller_id }}</span>
                                                </td>
                                                <td class="py-3 px-3">
                                                    @if ($keep->cancellation?->transaction)
                                                        <a href="{{ route('transactions.show', $keep->cancellation->transaction) }}" class="font-bold text-indigo-600 hover:underline">
                                                            #TX-{{ $keep->cancellation->transaction_id }}
                                                        </a>
                                                    @else
                                                        <span class="text-slate-400">-</span>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-3">
                                                    <span class="font-semibold text-slate-800">{{ AdminLabelFormatter::paymentChannel($keep->payment_channel_snapshot) }}</span>
                                                    <span class="block text-[10px] text-slate-500">
                                                        {{ $keep->calculationRuleLabel() }}
                                                    </span>
                                                </td>
                                                <td class="py-3 px-3 font-bold text-slate-900 whitespace-nowrap">
                                                    Rp {{ number_format($keep->amount, 0, ',', '.') }}
                                                </td>
                                                <td class="py-3 px-3 font-extrabold whitespace-nowrap {{ $keep->remaining_amount > 0 ? 'text-rose-600' : 'text-emerald-600' }}" data-cy="keep-remaining-{{ $keep->keep_obligation_id }}">
                                                    Rp {{ number_format($keep->remaining_amount, 0, ',', '.') }}
                                                </td>
                                                <td class="py-3 px-3">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $keep->status === 'OPEN' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}" data-cy="keep-status-{{ $keep->keep_obligation_id }}">
                                                        {{ AdminLabelFormatter::keepStatus($keep->status) }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="pt-3 border-t border-slate-100">
                                {{ $keepObligations->links() }}
                            </div>
                        @endif
                    </div>

                    <!-- Sub-section 2: Riwayat Penyelesaian Dana Terbaru -->
                    <div class="space-y-4 pt-4 border-t border-slate-200/80">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Riwayat Penyelesaian Dana Terbaru</h3>
                                <p class="text-xs text-slate-500">15 pencatatan pencairan dan pengembalian dana terakhir.</p>
                            </div>
                        </div>

                        @if ($recentSettlements->isEmpty())
                            <div class="text-center py-6 text-slate-400 text-xs">
                                Belum ada riwayat penyelesaian dana.
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                                            <th class="py-2.5 px-3">ID</th>
                                            <th class="py-2.5 px-3">Transaksi</th>
                                            <th class="py-2.5 px-3">Jenis</th>
                                            <th class="py-2.5 px-3">Penerima</th>
                                            <th class="py-2.5 px-3">Nominal</th>
                                            <th class="py-2.5 px-3">Nomor Referensi</th>
                                            <th class="py-2.5 px-3">Status</th>
                                            <th class="py-2.5 px-3 text-right">Waktu</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($recentSettlements as $stl)
                                            <tr class="hover:bg-slate-50/50 transition">
                                                <td class="py-2.5 px-3 font-mono font-bold text-slate-900">#STL-{{ $stl->settlement_id }}</td>
                                                <td class="py-2.5 px-3">
                                                    <a href="{{ route('transactions.show', $stl->transaction_id) }}" class="font-bold text-indigo-600 hover:underline">
                                                        #TX-{{ $stl->transaction_id }}
                                                    </a>
                                                </td>
                                                <td class="py-2.5 px-3">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $stl->settlement_type === 'PAYOUT' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                                                        {{ AdminLabelFormatter::settlementType($stl->settlement_type) }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 text-slate-700">
                                                    {{ $stl->destination_holder ?: '-' }}
                                                </td>
                                                <td class="py-2.5 px-3 font-bold text-slate-900 whitespace-nowrap">
                                                    Rp {{ number_format((float) $stl->amount, 0, ',', '.') }}
                                                </td>
                                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600">
                                                    {{ $stl->reference_no ?: '-' }}
                                                </td>
                                                <td class="py-2.5 px-3">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $stl->status === 'COMPLETED' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                                                        {{ AdminLabelFormatter::settlementStatus($stl->status) }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 text-right text-slate-500 whitespace-nowrap">
                                                    {{ ($stl->completed_at ?? $stl->created_at)?->translatedFormat('d M Y, H:i') }} WIB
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
        </div>

    </div>
</div>

<!-- MODAL 1: CATAT PENCAIRAN DANA PENJUAL -->
<div id="modal-record-payout" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" onclick="closePayoutModal()" data-cy="modal-record-payout">
    <div class="glass-card w-full max-w-lg p-6 bg-white/95 border border-white/80 shadow-2xl rounded-2xl space-y-4 max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Pencatatan Pencairan Dana Penjual</h3>
                <p id="payout-modal-subtitle" class="text-xs text-slate-500"></p>
            </div>
            <button type="button" onclick="closePayoutModal()" class="p-1 text-slate-400 hover:text-slate-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1.5">
            <div class="flex justify-between gap-2">
                <span class="text-slate-500">Rekening Tujuan Penjual:</span>
                <span id="payout-modal-destination" class="font-semibold text-slate-800 text-right"></span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Hak Kotor Penjual:</span>
                <span id="payout-modal-gross" class="font-semibold text-slate-900"></span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Potongan Kewajiban KEEP:</span>
                <span id="payout-modal-keep" class="font-semibold text-rose-600"></span>
            </div>
            <div class="flex justify-between pt-1.5 border-t border-slate-200 font-bold">
                <span class="text-slate-900">Nominal Bersih Diterima Penjual:</span>
                <span id="payout-modal-net" class="text-emerald-700"></span>
            </div>
        </div>

        <form id="form-record-payout" method="POST" action="" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700">Status Eksekusi Pencairan</label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="flex items-center gap-1.5 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                        <input type="radio" name="execution_outcome" value="SUCCESS" checked onchange="togglePayoutOutcome('SUCCESS')" data-cy="radio-outcome-success">
                        <span class="text-xs font-bold text-emerald-700">Berhasil</span>
                    </label>
                    <label class="flex items-center gap-1.5 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                        <input type="radio" name="execution_outcome" value="FAILED" onchange="togglePayoutOutcome('FAILED')" data-cy="radio-outcome-failed">
                        <span class="text-xs font-bold text-rose-700">Gagal</span>
                    </label>
                    <label class="flex items-center gap-1.5 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                        <input type="radio" name="execution_outcome" value="UNKNOWN" onchange="togglePayoutOutcome('UNKNOWN')" data-cy="radio-outcome-unknown">
                        <span class="text-xs font-bold text-amber-700">Belum Pasti</span>
                    </label>
                </div>
            </div>

            <!-- Bagian Input Keberhasilan -->
            <div id="payout-success-fields" class="space-y-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Referensi Transfer <span class="text-rose-600">*</span></label>
                    <input
                        type="text"
                        name="reference_no"
                        id="payout-reference-no"
                        class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                        placeholder="Contoh: TRF-PAYOUT-20261214-001"
                        data-cy="input-payout-reference"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Penyelesaian (Opsional)</label>
                    <textarea
                        name="note"
                        rows="2"
                        class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                        placeholder="Catatan pencairan dana ke rekening penjual..."
                        data-cy="input-payout-note"
                    ></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Unggah Bukti Transfer (JPG/PNG/WEBP/PDF maks. 5MB)</label>
                    <input
                        type="file"
                        name="evidence_file"
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                        class="text-xs text-slate-600 w-full"
                        data-cy="input-payout-evidence"
                    >
                </div>
            </div>

            <!-- Bagian Input Kegagalan / Ketidakpastian -->
            <div id="payout-failure-fields" class="hidden space-y-3 p-3 rounded-xl bg-rose-50/50 border border-rose-200">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Kendala <span class="text-rose-600">*</span></label>
                    <select name="failure_category" class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200" data-cy="select-failure-category">
                        <option value="SYSTEM">Gangguan Sistem / Saluran Transfer</option>
                        <option value="SELLER_DESTINATION">Rekening Tujuan Penjual Ditolak / Tidak Valid</option>
                        <option value="GATEWAY_UNKNOWN">Status Mutasi Belum Terkonfirmasi</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Kendala <span class="text-rose-600">*</span></label>
                    <textarea
                        name="failure_reason"
                        rows="2"
                        class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                        placeholder="Jelaskan kendala pencairan dana..."
                        data-cy="input-failure-reason"
                    ></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tindak Lanjut Operasional</label>
                    <input
                        type="text"
                        name="follow_up_action"
                        class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                        placeholder="Contoh: Meminta penjual memperbarui rekening atau menjadwalkan transfer ulang..."
                        data-cy="input-follow-up-action"
                    >
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                    <input type="checkbox" name="announce_disruption" value="1" data-cy="checkbox-announce-disruption">
                    <span>Kirim juga pemberitahuan gangguan pencairan kepada pengguna terdampak</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closePayoutModal()" class="glass-btn-secondary text-xs py-2 px-4">
                    Batal
                </button>
                <button type="submit" class="glass-btn-primary text-xs py-2 px-5 font-bold" data-cy="btn-submit-payout">
                    Simpan Pencairan Dana
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: CATAT PENGEMBALIAN DANA PEMBELI -->
<div id="modal-record-refund" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeRefundModal()" data-cy="modal-record-refund">
    <div class="glass-card w-full max-w-lg p-6 bg-white/95 border border-white/80 shadow-2xl rounded-2xl space-y-4 max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Pencatatan Pengembalian Dana Pembeli</h3>
                <p id="refund-modal-subtitle" class="text-xs text-slate-500"></p>
            </div>
            <button type="button" onclick="closeRefundModal()" class="p-1 text-slate-400 hover:text-slate-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-3.5 rounded-xl bg-indigo-50/60 border border-indigo-200 text-xs flex justify-between items-center font-bold">
            <span class="text-slate-800">Nominal Pengembalian Pembeli:</span>
            <span id="refund-modal-amount" class="text-indigo-700 text-sm"></span>
        </div>

        <form id="form-record-refund" method="POST" action="" enctype="multipart/form-data" class="space-y-3">
            @csrf

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Metode Tujuan <span class="text-rose-600">*</span></label>
                    <select name="destination_type" class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200" data-cy="select-refund-type">
                        <option value="BANK">Transfer Bank</option>
                        <option value="EWALLET">Dompet Digital</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bank / Penyedia Dompet Digital</label>
                    <input
                        type="text"
                        name="destination_provider"
                        class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                        placeholder="BCA / Mandiri / GoPay / OVO"
                        data-cy="input-refund-provider"
                    >
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekening / Tujuan</label>
                    <input
                        type="text"
                        name="destination_number"
                        class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                        placeholder="1234567890"
                        data-cy="input-refund-number"
                    >
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemilik Tujuan <span class="text-rose-600">*</span></label>
                    <input
                        type="text"
                        name="destination_holder"
                        id="refund-destination-holder"
                        required
                        class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                        placeholder="Nama lengkap pemilik rekening"
                        data-cy="input-refund-holder"
                    >
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Referensi Transfer <span class="text-rose-600">*</span></label>
                <input
                    type="text"
                    name="reference_no"
                    required
                    class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                    placeholder="Contoh: TRF-REFUND-20261214-001"
                    data-cy="input-refund-reference"
                >
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Pengembalian (Opsional)</label>
                <textarea
                    name="note"
                    rows="2"
                    class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200"
                    placeholder="Catatan pengembalian dana kepada pembeli..."
                    data-cy="input-refund-note"
                ></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Unggah Bukti Transfer (JPG/PNG/WEBP/PDF maks. 5MB)</label>
                <input
                    type="file"
                    name="evidence_file"
                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                    class="text-xs text-slate-600 w-full"
                    data-cy="input-refund-evidence"
                >
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeRefundModal()" class="glass-btn-secondary text-xs py-2 px-4">
                    Batal
                </button>
                <button type="submit" class="glass-btn-primary text-xs py-2 px-5 font-bold" data-cy="btn-submit-refund">
                    Simpan Pengembalian Dana
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: PENGUMUMAN GANGGUAN SISTEM PENCAIRAN -->
<div id="modal-announce-disruption" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeDisruptionModal()" data-cy="modal-announce-disruption">
    <div class="glass-card w-full max-w-md p-6 bg-white/95 border border-white/80 shadow-2xl rounded-2xl space-y-4" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-base font-extrabold text-slate-900">Pengumuman Gangguan Pencairan Dana</h3>
            <button type="button" onclick="closeDisruptionModal()" class="p-1 text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('admin.settlements.announce-disruption') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Pesan Pengumuman <span class="text-rose-600">*</span></label>
                <textarea
                    name="message"
                    rows="3"
                    required
                    maxlength="250"
                    class="glass-input text-xs w-full p-3 rounded-xl border border-slate-200"
                    placeholder="Contoh: Saluran transfer bank sedang menjalani pemeliharaan terjadwal. Proses pencairan akan segera dilanjutkan setelah layanan normal."
                    data-cy="input-disruption-message"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeDisruptionModal()" class="glass-btn-secondary text-xs py-2 px-4">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs" data-cy="btn-submit-disruption">
                    Kirim Pengumuman
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 4: TINJAU PENGAJUAN PEMBATALAN -->
<div id="modal-review-cancellation" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeReviewModal()">
    <div class="glass-card w-full max-w-lg p-6 bg-white/95 border border-white/80 shadow-2xl rounded-2xl space-y-5" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Keputusan Peninjauan Pembatalan</h3>
                <p id="modal-review-subtitle" class="text-xs text-slate-500"></p>
            </div>
            <button type="button" onclick="closeReviewModal()" class="p-1 text-slate-400 hover:text-slate-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
            <span class="block text-[10px] uppercase font-bold text-slate-400">Alasan dari Pemohon (<span id="modal-review-requester"></span>):</span>
            <p id="modal-review-reason" class="mt-0.5 italic font-medium text-slate-800"></p>
        </div>

        <form id="form-review-cancellation" method="POST" action="" class="space-y-4">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700">Keputusan Peninjauan</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                        <input type="radio" name="decision" value="APPROVED" checked onchange="toggleResponsibleParty(true)">
                        <span class="text-xs font-bold text-slate-800">Setujui Pembatalan</span>
                    </label>
                    <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                        <input type="radio" name="decision" value="REJECTED" onchange="toggleResponsibleParty(false)">
                        <span class="text-xs font-bold text-slate-800">Tolak Pembatalan</span>
                    </label>
                </div>
            </div>

            <div id="section-responsible-party" class="space-y-1.5">
                <label for="responsible_party" class="block text-xs font-bold text-slate-700">
                    Pihak Bertanggung Jawab <span class="text-rose-600">*</span>
                </label>
                <select name="responsible_party" id="responsible_party" class="glass-input text-xs w-full p-2.5 rounded-xl border border-slate-200">
                    <option value="SELLER">Penjual — Berlakukan Kewajiban KEEP</option>
                    <option value="BUYER">Pembeli — Tanpa Kewajiban KEEP</option>
                    <option value="PLATFORM">Platform</option>
                    <option value="UNDETERMINED">Belum Dapat Ditentukan</option>
                </select>
            </div>

            <div class="space-y-1">
                <label for="decision_note" class="block text-xs font-bold text-slate-700">
                    Catatan Keputusan
                </label>
                <textarea
                    name="decision_note"
                    id="decision_note"
                    rows="3"
                    class="glass-input text-xs w-full p-3 rounded-xl border border-slate-200"
                    placeholder="Tuliskan catatan pertimbangan keputusan ini..."
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeReviewModal()" class="glass-btn-secondary text-xs py-2 px-4">
                    Batal
                </button>
                <button type="submit" class="glass-btn-primary text-xs py-2 px-5 font-bold">
                    Simpan Keputusan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 5: EKSPOR DATA TRANSAKSI (BERBASIS QUEUE) -->
<div id="modal-export-transactions" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeExportModal()" data-cy="modal-export-transactions">
    <div class="glass-card w-full max-w-4xl bg-white/95 border border-white/80 shadow-2xl rounded-2xl flex flex-col max-h-[90vh]" onclick="event.stopPropagation()">
        <!-- Header Modal -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200/80 shrink-0">
            <div>
                <h3 class="text-base sm:text-lg font-extrabold text-slate-900">Ekspor Data Transaksi</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih format berkas, cakupan transaksi, serta kolom informasi yang ingin diekstrak. Proses dijalankan melalui antrean latar belakang.
                </p>
            </div>
            <button type="button" onclick="closeExportModal()" class="p-1.5 text-slate-400 hover:text-slate-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Body Modal -->
        <form id="form-export-transactions" action="{{ route('admin.transactions.exports.store') }}" method="POST" onsubmit="submitTransactionExport(event)" class="flex flex-col overflow-hidden">
            @csrf
            <div class="p-6 overflow-y-auto space-y-6">
                <div id="export-form-error" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-semibold"></div>

                <!-- 1. Format Berkas -->
                <div class="space-y-2">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600">
                        1. Format Berkas Ekspor
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-indigo-300 bg-white cursor-pointer transition has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
                            <input type="radio" name="format" value="xlsx" checked class="mt-0.5 text-indigo-600 focus:ring-indigo-500" data-cy="radio-export-xlsx">
                            <div>
                                <div class="text-xs font-bold text-slate-900">Excel (.xlsx)</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Siap olah di Microsoft Excel &amp; Spreadsheet dengan header terformat, filter otomatis, dan nominal numerik asli.</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-indigo-300 bg-white cursor-pointer transition has-checked:border-indigo-500 has-checked:bg-indigo-50/40">
                            <input type="radio" name="format" value="csv" class="mt-0.5 text-indigo-600 focus:ring-indigo-500" data-cy="radio-export-csv">
                            <div>
                                <div class="text-xs font-bold text-slate-900">CSV (.csv)</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Berkas teks ringan UTF-8 (dengan BOM) untuk impor cepat ke sistem akuntansi, BI, atau Google Sheets.</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- 2. Cakupan Baris Transaksi -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600">
                            2. Cakupan Data Transaksi
                        </label>
                        <div class="flex items-center gap-3 text-xs">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer font-semibold text-slate-700">
                                <input type="radio" name="scope_mode" value="filtered" checked onchange="toggleExportScopeMode('filtered')" data-cy="radio-scope-filtered">
                                <span>Sesuai Filter</span>
                            </label>
                            <label id="export-scope-selected-wrapper" class="inline-flex items-center gap-1.5 cursor-pointer font-semibold text-slate-700">
                                <input type="radio" name="scope_mode" value="selected" onchange="toggleExportScopeMode('selected')" data-cy="radio-scope-selected">
                                <span>Transaksi Terpilih (<span id="modal-selected-tx-count">0</span>)</span>
                            </label>
                        </div>
                    </div>

                    <div id="export-selected-ids-container" class="hidden p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-xs space-y-2">
                        <div class="font-bold text-indigo-900">Mengekspor transaksi yang dicentang pada tabel:</div>
                        <div id="export-selected-ids-badges" class="flex flex-wrap gap-1.5"></div>
                        <div id="export-selected-ids-inputs"></div>
                    </div>

                    <div id="export-filter-fields" class="space-y-3 p-4 rounded-xl bg-slate-50/80 border border-slate-200/80">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                                <input type="date" name="date_from" class="glass-input text-xs w-full py-2 px-3 rounded-xl border border-slate-200 bg-white" data-cy="input-export-date-from">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Selesai</label>
                                <input type="date" name="date_to" class="glass-input text-xs w-full py-2 px-3 rounded-xl border border-slate-200 bg-white" data-cy="input-export-date-to">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Sumber Transaksi</label>
                                <select name="source_type" class="glass-input text-xs w-full py-2 px-3 rounded-xl border border-slate-200 bg-white" data-cy="select-export-source">
                                    <option value="">Semua Sumber</option>
                                    <option value="MARKETPLACE">Marketplace</option>
                                    <option value="FORUM">Forum Diskusi</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kata Kunci Pencarian (Opsional)</label>
                            <input
                                type="text"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Kosongkan untuk semua, atau masukkan ID / judul item / username..."
                                class="glass-input text-xs w-full py-2 px-3 rounded-xl border border-slate-200 bg-white"
                                data-cy="input-export-search"
                            >
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-[11px] font-bold text-slate-700">Filter Status Transaksi (Kosongkan untuk semua status)</label>
                                <button type="button" onclick="clearExportStatusFilters()" class="text-[11px] font-semibold text-indigo-600 hover:underline">
                                    Reset Status
                                </button>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
                                @foreach ($exportStatusOptions as $statusKey => $statusLabel)
                                    <label class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-indigo-300 cursor-pointer text-[11px] text-slate-700">
                                        <input
                                            type="checkbox"
                                            name="statuses[]"
                                            value="{{ $statusKey }}"
                                            {{ $statusFilter === $statusKey ? 'checked' : '' }}
                                            class="export-status-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            data-cy="checkbox-export-status-{{ strtolower($statusKey) }}"
                                        >
                                        <span class="truncate" title="{{ $statusLabel }}">{{ $statusLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Pilih Kolom yang Diekstrak -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600">
                                3. Pilih Kolom yang Ingin Diekstrak
                            </label>
                            <p id="export-column-counter" class="text-[11px] text-slate-500 mt-0.5"></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach ($exportPresets as $presetKey => $preset)
                                <button
                                    type="button"
                                    onclick="applyExportPreset('{{ $presetKey }}')"
                                    class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-semibold transition"
                                    data-cy="btn-export-preset-{{ $presetKey }}"
                                >
                                    {{ $preset['label'] }}
                                </button>
                            @endforeach
                            <button
                                type="button"
                                onclick="selectAllExportColumns(true)"
                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition"
                            >
                                Pilih Semua
                            </button>
                            <button
                                type="button"
                                onclick="selectAllExportColumns(false)"
                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition"
                            >
                                Kosongkan
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($exportColumnGroups as $groupKey => $group)
                            <div class="p-3.5 rounded-xl border border-slate-200/80 bg-white space-y-2.5" data-export-group="{{ $groupKey }}">
                                <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-100">
                                    <div>
                                        <div class="text-xs font-bold text-slate-900">{{ $group['label'] }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $group['description'] }}</div>
                                    </div>
                                    <button
                                        type="button"
                                        onclick="toggleExportColumnGroup('{{ $groupKey }}')"
                                        class="text-[11px] font-semibold text-indigo-600 hover:underline shrink-0"
                                    >
                                        Pilih Grup
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                    @foreach ($group['columns'] as $colKey => $colDef)
                                        <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer hover:text-slate-900 py-0.5">
                                            <input
                                                type="checkbox"
                                                name="columns[]"
                                                value="{{ $colKey }}"
                                                data-group="{{ $groupKey }}"
                                                {{ $colDef['default'] ? 'checked' : '' }}
                                                onchange="updateExportColumnCounter()"
                                                class="export-column-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                data-cy="checkbox-export-col-{{ $colKey }}"
                                            >
                                            <span class="truncate" title="{{ $colDef['label'] }}">{{ $colDef['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="px-6 py-4 border-t border-slate-200/80 bg-slate-50/70 rounded-b-2xl flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="text-[11px] text-slate-500 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Ekspor diproses melalui antrean (queue) agar halaman tetap responsif.</span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeExportModal()" class="glass-btn-secondary text-xs py-2 px-4">
                        Batal
                    </button>
                    <button type="submit" id="btn-submit-export" class="glass-btn-primary text-xs py-2 px-5 font-bold inline-flex items-center gap-2" data-cy="btn-submit-export">
                        <span>Mulai Ekspor</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    const EXPORT_PRESETS = @js($exportPresets);
    const EXPORT_STATUS_URL = @js(route('admin.transactions.exports.status'));
    const CSRF_TOKEN = @js(csrf_token());
    let exportPollingTimer = null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getSelectedTransactionIds() {
        return Array.from(document.querySelectorAll('.tx-row-checkbox:checked'))
            .map(cb => Number(cb.value))
            .filter(id => Number.isInteger(id) && id > 0);
    }

    function toggleSelectAllTransactions(checked) {
        document.querySelectorAll('.tx-row-checkbox').forEach(cb => {
            cb.checked = checked;
        });
        updateTransactionSelectionState();
    }

    function clearTransactionSelection() {
        const selectAll = document.getElementById('tx-select-all');
        if (selectAll) selectAll.checked = false;
        document.querySelectorAll('.tx-row-checkbox').forEach(cb => {
            cb.checked = false;
        });
        updateTransactionSelectionState();
    }

    function updateTransactionSelectionState() {
        const checkboxes = Array.from(document.querySelectorAll('.tx-row-checkbox'));
        const selected = checkboxes.filter(cb => cb.checked);
        const selectAll = document.getElementById('tx-select-all');
        const bar = document.getElementById('tx-selection-bar');
        const countEl = document.getElementById('tx-selected-count');

        if (selectAll && checkboxes.length > 0) {
            selectAll.checked = selected.length === checkboxes.length;
            selectAll.indeterminate = selected.length > 0 && selected.length < checkboxes.length;
        }

        if (countEl) {
            countEl.innerText = String(selected.length);
        }

        if (bar) {
            if (selected.length > 0) {
                bar.classList.remove('hidden');
            } else {
                bar.classList.add('hidden');
            }
        }
    }

    function openExportModal(preferredScope = 'filtered') {
        const modal = document.getElementById('modal-export-transactions');
        if (!modal) return;

        hideExportFormError();
        const selectedIds = getSelectedTransactionIds();
        const modalCount = document.getElementById('modal-selected-tx-count');
        if (modalCount) {
            modalCount.innerText = String(selectedIds.length);
        }

        const effectiveScope = (preferredScope === 'selected' && selectedIds.length > 0) ? 'selected' : 'filtered';
        const scopeRadio = modal.querySelector(`input[name="scope_mode"][value="${effectiveScope}"]`);
        if (scopeRadio) {
            scopeRadio.checked = true;
        }

        const selectedScopeRadio = modal.querySelector('input[name="scope_mode"][value="selected"]');
        if (selectedScopeRadio) {
            selectedScopeRadio.disabled = selectedIds.length === 0;
        }

        renderSelectedIdsInModal(selectedIds);
        toggleExportScopeMode(effectiveScope);
        updateExportColumnCounter();
        modal.classList.remove('hidden');
    }

    function closeExportModal() {
        document.getElementById('modal-export-transactions')?.classList.add('hidden');
    }

    function renderSelectedIdsInModal(selectedIds) {
        const badges = document.getElementById('export-selected-ids-badges');
        const inputs = document.getElementById('export-selected-ids-inputs');
        if (!badges || !inputs) return;

        badges.innerHTML = selectedIds
            .map(id => `<span class="px-2 py-0.5 rounded-md bg-white border border-indigo-200 font-mono font-bold text-indigo-700 text-[11px]">#TX-${id}</span>`)
            .join('');

        inputs.innerHTML = selectedIds
            .map(id => `<input type="hidden" name="selected_ids[]" value="${id}">`)
            .join('');
    }

    function toggleExportScopeMode(mode) {
        const selectedBox = document.getElementById('export-selected-ids-container');
        const filterBox = document.getElementById('export-filter-fields');
        const selectedIds = getSelectedTransactionIds();

        if (mode === 'selected' && selectedIds.length > 0) {
            selectedBox?.classList.remove('hidden');
            filterBox?.classList.add('hidden');
        } else {
            selectedBox?.classList.add('hidden');
            filterBox?.classList.remove('hidden');
        }
    }

    function clearExportStatusFilters() {
        document.querySelectorAll('.export-status-checkbox').forEach(cb => {
            cb.checked = false;
        });
    }

    function applyExportPreset(presetKey) {
        const preset = EXPORT_PRESETS[presetKey];
        if (!preset || !Array.isArray(preset.columns)) return;

        const lookup = new Set(preset.columns);
        document.querySelectorAll('.export-column-checkbox').forEach(cb => {
            cb.checked = lookup.has(cb.value);
        });
        updateExportColumnCounter();
    }

    function selectAllExportColumns(checked) {
        document.querySelectorAll('.export-column-checkbox').forEach(cb => {
            cb.checked = checked;
        });
        updateExportColumnCounter();
    }

    function toggleExportColumnGroup(groupKey) {
        const groupCheckboxes = Array.from(document.querySelectorAll(`.export-column-checkbox[data-group="${groupKey}"]`));
        if (groupCheckboxes.length === 0) return;

        const allChecked = groupCheckboxes.every(cb => cb.checked);
        groupCheckboxes.forEach(cb => {
            cb.checked = !allChecked;
        });
        updateExportColumnCounter();
    }

    function updateExportColumnCounter() {
        const all = document.querySelectorAll('.export-column-checkbox');
        const checked = document.querySelectorAll('.export-column-checkbox:checked');
        const counter = document.getElementById('export-column-counter');
        if (counter) {
            counter.innerText = `${checked.length} dari ${all.length} kolom dipilih`;
        }
    }

    function showExportFormError(message) {
        const el = document.getElementById('export-form-error');
        if (!el) return;
        el.innerText = message;
        el.classList.remove('hidden');
    }

    function hideExportFormError() {
        const el = document.getElementById('export-form-error');
        if (!el) return;
        el.innerText = '';
        el.classList.add('hidden');
    }

    function showExportToast(message, type = 'success') {
        const banner = document.getElementById('export-toast-banner');
        if (!banner) return;
        banner.innerText = message;
        banner.className = type === 'error'
            ? 'mb-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold border bg-rose-50 border-rose-200 text-rose-700'
            : 'mb-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold border bg-emerald-50 border-emerald-200 text-emerald-800';
    }

    function toggleExportHistoryBody() {
        const body = document.getElementById('export-history-body');
        const btn = document.getElementById('btn-toggle-export-history');
        if (!body || !btn) return;
        const hidden = body.classList.toggle('hidden');
        btn.innerText = hidden ? 'Tampilkan' : 'Sembunyikan';
    }

    async function submitTransactionExport(event) {
        event.preventDefault();
        hideExportFormError();

        const checkedColumns = document.querySelectorAll('.export-column-checkbox:checked');
        if (checkedColumns.length === 0) {
            showExportFormError('Pilih minimal satu kolom data yang ingin diekstrak.');
            return;
        }

        const form = event.target;
        const submitBtn = document.getElementById('btn-submit-export');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = 'Menjadwalkan...';
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: new FormData(form),
            });

            const payload = await response.json();

            if (!response.ok) {
                const firstError = payload?.errors
                    ? Object.values(payload.errors).flat()[0]
                    : (payload?.message || 'Gagal menjadwalkan ekspor data transaksi.');
                showExportFormError(String(firstError));
                return;
            }

            closeExportModal();
            document.getElementById('export-history-panel')?.classList.remove('hidden');
            document.getElementById('export-history-body')?.classList.remove('hidden');
            const toggleBtn = document.getElementById('btn-toggle-export-history');
            if (toggleBtn) toggleBtn.innerText = 'Sembunyikan';

            showExportToast(payload.message || 'Permintaan ekspor transaksi telah dijadwalkan.', 'success');
            await fetchExportStatus();
        } catch (error) {
            showExportFormError('Terjadi kendala jaringan saat mengajukan ekspor. Silakan coba kembali.');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Mulai Ekspor';
            }
        }
    }

    async function fetchExportStatus() {
        try {
            const response = await fetch(EXPORT_STATUS_URL, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) return;

            const data = await response.json();
            renderExportHistoryList(data.exports || [], Boolean(data.has_active), Number(data.active_count || 0));

            if (data.has_active) {
                startExportPolling();
            } else {
                stopExportPolling();
            }
        } catch (error) {
            stopExportPolling();
        }
    }

    function renderExportHistoryList(exportsList, hasActive, activeCount) {
        const panel = document.getElementById('export-history-panel');
        const listEl = document.getElementById('export-history-list');
        const indicator = document.getElementById('export-polling-indicator');
        const activeBadge = document.getElementById('export-active-badge');

        if (activeBadge) {
            activeBadge.innerText = String(activeCount);
            if (activeCount > 0) {
                activeBadge.classList.remove('hidden');
            } else {
                activeBadge.classList.add('hidden');
            }
        }

        if (indicator) {
            indicator.innerHTML = hasActive
                ? '<span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse inline-block"></span><span>Memproses antrean latar belakang secara otomatis...</span>'
                : '<span>Berkas ekspor disimpan privat dan siap diunduh kapan saja oleh administrator.</span>';
        }

        if (!panel || !listEl) return;

        if (exportsList.length === 0) {
            panel.classList.add('hidden');
            listEl.innerHTML = '';
            return;
        }

        panel.classList.remove('hidden');
        listEl.innerHTML = exportsList.map(item => {
            const formatBadge = item.format === 'xlsx'
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : 'bg-sky-50 text-sky-700 border-sky-200';

            let detailHtml = '';
            if (item.is_completed) {
                const rowsFmt = Number(item.total_rows || 0).toLocaleString('id-ID');
                detailHtml = `<span>${rowsFmt} baris &bull; ${escapeHtml(item.file_size_label)}</span>`;
            } else if (item.is_in_progress) {
                const progressText = item.total_rows !== null
                    ? `${Number(item.processed_rows || 0).toLocaleString('id-ID')} / ${Number(item.total_rows || 0).toLocaleString('id-ID')} baris (${item.progress_percentage}%)`
                    : 'Menunggu antrean worker...';
                detailHtml = `<span class="text-indigo-700 font-semibold">${escapeHtml(progressText)}</span>`;
            } else if (item.is_failed && item.error_message) {
                detailHtml = `<span class="text-rose-600 font-medium">${escapeHtml(item.error_message)}</span>`;
            }

            const progressBar = item.is_in_progress
                ? `<div class="w-full max-w-md h-1.5 bg-slate-200 rounded-full overflow-hidden mt-1"><div class="h-full bg-indigo-600 rounded-full transition-all duration-300" style="width: ${Number(item.progress_percentage || 0)}%"></div></div>`
                : '';

            const downloadBtn = item.download_url
                ? `<a href="${escapeHtml(item.download_url)}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1.5 transition shadow-xs" data-cy="btn-download-export-${item.export_id}"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg><span>Unduh</span></a>`
                : '';

            const deleteBtn = item.delete_url
                ? `<button type="button" onclick="deleteExportItem('${escapeHtml(item.delete_url)}')" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-600 font-semibold text-xs transition" data-cy="btn-delete-export-${item.export_id}">Hapus</button>`
                : '';

            return `
                <div class="p-3 rounded-xl bg-white/75 border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3" data-cy="export-item-${item.export_id}">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-slate-900">#EXP-${item.export_id}</span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border ${formatBadge}">${escapeHtml(item.format_label)}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${escapeHtml(item.status_badge_class)}" data-cy="export-status-${item.export_id}">${escapeHtml(item.status_label)}</span>
                            <span class="text-[11px] text-slate-500">${Number(item.columns_count || 0)} kolom &bull; ${escapeHtml(item.scope_summary)}</span>
                        </div>
                        <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-x-3 gap-y-0.5">
                            <span>Oleh: <strong class="text-slate-700">${escapeHtml(item.requester_username)}</strong></span>
                            <span>${escapeHtml(item.created_at_label)}</span>
                            ${detailHtml}
                        </div>
                        ${progressBar}
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        ${downloadBtn}
                        ${deleteBtn}
                    </div>
                </div>
            `;
        }).join('');
    }

    async function deleteExportItem(url) {
        try {
            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
            });
            const payload = await response.json();
            if (!response.ok) {
                showExportToast(payload?.message || 'Gagal menghapus riwayat ekspor.', 'error');
                return;
            }
            showExportToast(payload?.message || 'Riwayat ekspor dihapus.', 'success');
            await fetchExportStatus();
        } catch (error) {
            showExportToast('Terjadi kendala saat menghapus riwayat ekspor.', 'error');
        }
    }

    function startExportPolling() {
        if (exportPollingTimer !== null) return;
        exportPollingTimer = window.setInterval(fetchExportStatus, 2500);
    }

    function stopExportPolling() {
        if (exportPollingTimer !== null) {
            window.clearInterval(exportPollingTimer);
            exportPollingTimer = null;
        }
    }

    if ({{ $activeExportCount > 0 ? 'true' : 'false' }}) {
        startExportPolling();
    }

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function openDisruptionModal() {
        document.getElementById('modal-announce-disruption')?.classList.remove('hidden');
    }

    function closeDisruptionModal() {
        document.getElementById('modal-announce-disruption')?.classList.add('hidden');
    }

    function openPayoutModal(txId, sellerName, gross, keepDeducted, netAmount, hasDestination, destSummary) {
        const modal = document.getElementById('modal-record-payout');
        const form = document.getElementById('form-record-payout');
        if (!modal || !form) return;

        form.action = `/admin/transactions/${txId}/settlement/payout`;
        document.getElementById('payout-modal-subtitle').innerText = `Transaksi #TX-${txId} • Penjual: ${sellerName}`;
        document.getElementById('payout-modal-destination').innerText = destSummary;
        document.getElementById('payout-modal-gross').innerText = formatRupiah(gross);
        document.getElementById('payout-modal-keep').innerText = '- ' + formatRupiah(keepDeducted);
        document.getElementById('payout-modal-net').innerText = formatRupiah(netAmount);

        const defaultOutcome = form.querySelector('input[name="execution_outcome"][value="SUCCESS"]');
        if (defaultOutcome) defaultOutcome.checked = true;
        togglePayoutOutcome('SUCCESS');
        modal.classList.remove('hidden');
    }

    function closePayoutModal() {
        document.getElementById('modal-record-payout')?.classList.add('hidden');
    }

    function togglePayoutOutcome(outcome) {
        const successFields = document.getElementById('payout-success-fields');
        const failureFields = document.getElementById('payout-failure-fields');
        const refInput = document.getElementById('payout-reference-no');

        if (outcome === 'SUCCESS') {
            successFields?.classList.remove('hidden');
            failureFields?.classList.add('hidden');
            if (refInput) refInput.required = true;
        } else {
            successFields?.classList.add('hidden');
            failureFields?.classList.remove('hidden');
            if (refInput) refInput.required = false;
        }
    }

    function openRefundModal(txId, buyerName, refundAmount) {
        const modal = document.getElementById('modal-record-refund');
        const form = document.getElementById('form-record-refund');
        if (!modal || !form) return;

        form.action = `/admin/transactions/${txId}/settlement/refund`;
        document.getElementById('refund-modal-subtitle').innerText = `Transaksi #TX-${txId} • Pembeli: ${buyerName}`;
        document.getElementById('refund-modal-amount').innerText = formatRupiah(refundAmount);
        document.getElementById('refund-destination-holder').value = buyerName;

        modal.classList.remove('hidden');
    }

    function closeRefundModal() {
        document.getElementById('modal-record-refund')?.classList.add('hidden');
    }

    function openReviewModal(cancId, txId, requester, reason) {
        const modal = document.getElementById('modal-review-cancellation');
        const form = document.getElementById('form-review-cancellation');
        if (!modal || !form) return;

        form.action = `/admin/cancellations/${cancId}/review`;
        document.getElementById('modal-review-subtitle').innerText = `Pengajuan #CAN-${cancId} untuk Transaksi #TX-${txId}`;
        document.getElementById('modal-review-requester').innerText = requester;
        document.getElementById('modal-review-reason').innerText = `"${reason}"`;

        modal.classList.remove('hidden');
    }

    function closeReviewModal() {
        document.getElementById('modal-review-cancellation')?.classList.add('hidden');
    }

    function toggleResponsibleParty(isApproved) {
        const section = document.getElementById('section-responsible-party');
        const select = document.getElementById('responsible_party');
        if (!section || !select) return;

        if (isApproved) {
            section.classList.remove('hidden');
            select.required = true;
        } else {
            section.classList.add('hidden');
            select.required = false;
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeExportModal();
            closePayoutModal();
            closeRefundModal();
            closeDisruptionModal();
            closeReviewModal();
        }
    });
</script>
@endsection
