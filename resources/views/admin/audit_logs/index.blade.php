@extends('layouts.admin')

@section('title', 'Audit Log')

@section('content')
@php
    use App\Models\AuditLog;
@endphp
<div class="py-8 sm:py-10" data-cy="admin-audit-logs-page">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Header & Breadcrumb -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-600 mb-1">
                    <a href="{{ route('admin.dashboard') }}" class="hover:underline">Panel Administrasi</a>
                    <span>&bull;</span>
                    <span>Sistem &amp; Keamanan</span>
                    <span>&bull;</span>
                    <span class="text-slate-500">Audit Log</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight" data-cy="audit-logs-title">
                    Audit Log Aktivitas
                </h1>
                <p class="text-sm text-slate-600 mt-1 max-w-3xl">
                    Catatan resmi seluruh keputusan administratif, transaksi keuangan, moderasi akun, pengelolaan katalog, serta aktivitas otomatis untuk keperluan pengawasan internal.
                </p>
            </div>

            <div class="shrink-0 flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200/80 text-xs font-bold text-emerald-800 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Pencatatan Aktif</span>
                </span>
            </div>
        </div>

        <!-- 4 Metrik Statistik Aktual -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="glass-card p-4 rounded-2xl border border-white/80 shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-500/15 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Total Catatan</span>
                    <span class="text-xl font-black text-slate-900" data-cy="stat-total-logs">{{ number_format($auditStats['total_all'] ?? $auditLogs->total(), 0, ',', '.') }}</span>
                    <span class="block text-[10px] text-slate-500">Seluruh aktivitas tersimpan</span>
                </div>
            </div>

            <div class="glass-card p-4 rounded-2xl border border-white/80 shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-sky-500/15 text-sky-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Aktivitas Hari Ini</span>
                    <span class="text-xl font-black text-sky-700">{{ number_format($auditStats['today_count'] ?? 0, 0, ',', '.') }}</span>
                    <span class="block text-[10px] text-slate-500">Tercatat hari ini</span>
                </div>
            </div>

            <div class="glass-card p-4 rounded-2xl border border-white/80 shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Keuangan &amp; Transaksi</span>
                    <span class="text-xl font-black text-emerald-700">{{ number_format($auditStats['financial_count'] ?? 0, 0, ',', '.') }}</span>
                    <span class="block text-[10px] text-slate-500">Pencairan, refund &amp; batal</span>
                </div>
            </div>

            <div class="glass-card p-4 rounded-2xl border border-white/80 shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Moderasi &amp; Katalog</span>
                    <span class="text-xl font-black text-amber-700">{{ number_format($auditStats['moderation_and_catalog_count'] ?? 0, 0, ',', '.') }}</span>
                    <span class="block text-[10px] text-slate-500">Akun &amp; inventaris</span>
                </div>
            </div>
        </div>

        <!-- Filter & Search Card -->
        <div class="glass-panel p-5 rounded-2xl border border-white/90 shadow-sm">
            <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="space-y-4" data-cy="audit-filter-form">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <!-- Search Input -->
                    <div class="lg:col-span-2 space-y-1">
                        <label for="search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            Pencarian Aktivitas / Pelaksana
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <input
                                type="text"
                                name="search"
                                id="search"
                                value="{{ $currentSearch }}"
                                placeholder="Cari aktivitas, kategori objek, ID, atau nama pelaksana..."
                                class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-white/90 border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 transition placeholder:text-slate-400"
                                data-cy="audit-search-input"
                            >
                        </div>
                    </div>

                    <!-- Filter Action Dropdown -->
                    <div class="space-y-1">
                        <label for="action" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            Jenis Aktivitas
                        </label>
                        <select
                            name="action"
                            id="action"
                            class="w-full px-3 py-2 text-xs rounded-xl bg-white/90 border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 transition"
                            data-cy="audit-action-filter"
                        >
                            <option value="">Semua Aktivitas</option>
                            @foreach ($availableActions as $actionCode)
                                <option value="{{ $actionCode }}" {{ $currentAction === $actionCode ? 'selected' : '' }}>
                                    {{ AuditLog::labelForAction($actionCode) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filter Entity Type Dropdown -->
                    <div class="space-y-1">
                        <label for="entity_type" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            Kategori Objek
                        </label>
                        <select
                            name="entity_type"
                            id="entity_type"
                            class="w-full px-3 py-2 text-xs rounded-xl bg-white/90 border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 transition"
                            data-cy="audit-entity-filter"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach ($availableEntityTypes as $entityCode)
                                <option value="{{ $entityCode }}" {{ $currentEntityType === $entityCode ? 'selected' : '' }}>
                                    {{ AuditLog::labelForEntityType($entityCode) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-end gap-2">
                        <button
                            type="submit"
                            class="glass-btn-primary w-full py-2 px-3 text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm shadow-indigo-500/20 active:scale-95 transition"
                            data-cy="btn-submit-filter"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            <span>Terapkan</span>
                        </button>

                        @if ($currentSearch || $currentAction || $currentEntityType || $currentDateFrom || $currentDateTo)
                            <a
                                href="{{ route('admin.audit-logs.index') }}"
                                class="glass-btn-secondary py-2 px-3 text-xs font-semibold shrink-0 text-slate-600 hover:text-slate-900 transition"
                                title="Reset Filter"
                                data-cy="btn-reset-filter"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Date Range Filters -->
                <div class="pt-2 border-t border-slate-200/60 flex flex-wrap items-center gap-4 text-xs text-slate-600">
                    <span class="font-bold text-[10px] uppercase tracking-wider text-slate-400">Rentang Tanggal:</span>
                    <div class="flex items-center gap-2">
                        <label for="date_from" class="text-[11px] text-slate-500">Dari:</label>
                        <input
                            type="date"
                            name="date_from"
                            id="date_from"
                            value="{{ $currentDateFrom }}"
                            class="px-2.5 py-1 text-xs rounded-lg bg-white/90 border border-slate-200 focus:border-indigo-400"
                        >
                    </div>
                    <div class="flex items-center gap-2">
                        <label for="date_to" class="text-[11px] text-slate-500">Sampai:</label>
                        <input
                            type="date"
                            name="date_to"
                            id="date_to"
                            value="{{ $currentDateTo }}"
                            class="px-2.5 py-1 text-xs rounded-lg bg-white/90 border border-slate-200 focus:border-indigo-400"
                        >
                    </div>
                </div>
            </form>
        </div>

        <!-- Audit Log Table Card -->
        <div class="glass-panel overflow-hidden rounded-2xl border border-white/90 shadow-md">
            <div class="p-5 border-b border-slate-200/60 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h2 class="text-base font-bold text-slate-900">
                        Riwayat Aktivitas Tercatat
                    </h2>
                </div>
                <span class="text-xs text-slate-500 font-medium">
                    Menampilkan {{ $auditLogs->firstItem() ?? 0 }}–{{ $auditLogs->lastItem() ?? 0 }} dari {{ $auditLogs->total() }} entri
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[10px] uppercase font-bold tracking-wider text-slate-500">
                            <th class="py-3 px-4">Waktu (WIB)</th>
                            <th class="py-3 px-4">Pelaksana</th>
                            <th class="py-3 px-4">Aktivitas</th>
                            <th class="py-3 px-4">Objek Terkait</th>
                            <th class="py-3 px-4">Ringkasan Aktivitas</th>
                            <th class="py-3 px-4 text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" data-cy="audit-table-body">
                        @forelse ($auditLogs as $log)
                            @php
                                $formattedChanges = $log->formattedChanges();
                                $summaryText = $log->humanSummary();
                                $modalPayload = [
                                    'action_label' => $log->actionLabel(),
                                    'entity_ref' => $log->entityReferenceLabel(),
                                    'actor_name' => $log->actor ? '@' . $log->actor->username : 'Sistem Otomatis',
                                    'actor_role' => $log->actorRoleLabel(),
                                    'timestamp' => ($log->created_at?->translatedFormat('d F Y, H:i:s') ?? '-') . ' WIB',
                                    'summary' => $summaryText,
                                    'changes' => $formattedChanges,
                                ];
                            @endphp
                            <tr class="hover:bg-indigo-50/20 transition-colors" data-cy="audit-log-row-{{ $log->log_id }}">
                                <!-- Waktu -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-900">
                                        {{ $log->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ $log->created_at?->diffForHumans() }}
                                    </div>
                                </td>

                                <!-- Pelaksana -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if ($log->actor)
                                        <div class="flex items-center gap-2">
                                            <x-user-avatar
                                                :user="$log->actor"
                                                size="w-7 h-7"
                                                text-size="text-[10px]"
                                                font-weight="font-bold"
                                                fallback="A"
                                            />
                                            <div>
                                                <div class="font-bold text-slate-800">
                                                    {{ '@' . $log->actor->username }}
                                                </div>
                                                <span class="inline-block text-[10px] text-slate-500 font-medium">
                                                    {{ $log->actorRoleLabel() }}
                                                </span>
                                            </div>
                                        </div>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <div class="w-7 h-7 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <div class="font-bold text-purple-800">Sistem Otomatis</div>
                                                <span class="block text-[10px] text-slate-400">Otomasi Terjadwal</span>
                                            </div>
                                        </div>
                                    @endif
                                </td>

                                <!-- Aktivitas -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $log->actionBadgeClass() }}" data-cy="badge-action">
                                        {{ $log->actionLabel() }}
                                    </span>
                                </td>

                                <!-- Objek Terkait -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">
                                        {{ $log->entityTypeLabel() }}
                                    </div>
                                    @if ((int) $log->entity_id > 0)
                                        <div class="text-[10px] text-slate-500">
                                            Nomor #{{ $log->entity_id }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Ringkasan Aktivitas (Formal Naratif) -->
                                <td class="py-3.5 px-4 max-w-xs sm:max-w-md">
                                    <p class="text-xs text-slate-700 leading-relaxed line-clamp-2" title="{{ $summaryText }}">
                                        {{ $summaryText }}
                                    </p>
                                </td>

                                <!-- Tombol Modal Detail -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        onclick='inspectAuditLog(@json($modalPayload))'
                                        class="glass-btn-secondary px-3 py-1.5 text-[11px] font-bold text-indigo-700 hover:text-indigo-900 transition inline-flex items-center gap-1.5 cursor-pointer"
                                        data-cy="btn-inspect-payload-{{ $log->log_id }}"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-500">
                                    <div class="flex flex-col items-center justify-center space-y-3">
                                        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </div>
                                        <p class="text-sm font-semibold text-slate-700">Tidak ada catatan aktivitas ditemukan</p>
                                        <p class="text-xs text-slate-400 max-w-sm">
                                            Belum ada riwayat aktivitas yang sesuai dengan kriteria filter atau pencarian Anda.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            @if ($auditLogs->hasPages())
                <div class="p-4 border-t border-slate-200/60 bg-white/50" data-cy="audit-pagination">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>

    </div>
</div>

<!-- Modal Detail Catatan Aktivitas (Formal, Tanpa JSON Mentah) -->
<div
    id="audit-inspect-modal"
    class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm transition-opacity duration-200"
    onclick="closeAuditInspectModal()"
    data-cy="audit-inspect-modal"
>
    <div
        class="p-6 max-w-2xl w-full bg-white shadow-2xl rounded-2xl border border-slate-100 relative text-left space-y-5 max-h-[90vh] flex flex-col"
        onclick="event.stopPropagation()"
    >
        <!-- Modal Header -->
        <div class="flex items-start justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold tracking-wider text-indigo-600">Detail Catatan Aktivitas</span>
                    <h3 class="text-base font-extrabold text-slate-900" id="modal-audit-action">Detail Aktivitas</h3>
                    <p class="text-xs text-slate-500" id="modal-audit-entity"></p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeAuditInspectModal()"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                aria-label="Tutup"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Ringkasan & Informasi Pelaksana -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs bg-slate-50 p-3.5 rounded-xl border border-slate-100">
            <div>
                <span class="block text-[10px] uppercase font-bold text-slate-400">Pelaksana</span>
                <span id="modal-audit-actor" class="font-bold text-slate-800 block mt-0.5"></span>
            </div>
            <div>
                <span class="block text-[10px] uppercase font-bold text-slate-400">Peran</span>
                <span id="modal-audit-role" class="font-semibold text-slate-700 block mt-0.5"></span>
            </div>
            <div>
                <span class="block text-[10px] uppercase font-bold text-slate-400">Waktu Tercatat</span>
                <span id="modal-audit-timestamp" class="font-semibold text-slate-700 block mt-0.5"></span>
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-indigo-50/50 border border-indigo-100 text-xs text-slate-700 leading-relaxed">
            <span class="block text-[10px] uppercase font-bold text-indigo-700 mb-1">Ringkasan</span>
            <p id="modal-audit-summary" class="font-medium text-slate-800"></p>
        </div>

        <!-- Tabel Perbandingan Perubahan Formal -->
        <div class="flex-1 overflow-y-auto pr-1">
            <span class="block text-[10px] uppercase font-bold tracking-wider text-slate-400 mb-2">Rincian Perubahan Data</span>
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-bold text-slate-500">
                            <th class="py-2.5 px-3.5 w-1/3">Atribut</th>
                            <th class="py-2.5 px-3.5 w-1/3">Sebelum</th>
                            <th class="py-2.5 px-3.5 w-1/3">Sesudah</th>
                        </tr>
                    </thead>
                    <tbody id="modal-audit-changes-body" class="divide-y divide-slate-100 bg-white">
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footer -->
        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button
                type="button"
                onclick="closeAuditInspectModal()"
                class="px-4 py-2 text-xs font-bold rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer"
            >
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function escapeAuditHtml(value) {
        return String(value ?? '—')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function inspectAuditLog(payload) {
        if (!payload) return;

        document.getElementById('modal-audit-action').textContent = payload.action_label || 'Detail Aktivitas';
        document.getElementById('modal-audit-entity').textContent = payload.entity_ref || '';
        document.getElementById('modal-audit-actor').textContent = payload.actor_name || '-';
        document.getElementById('modal-audit-role').textContent = payload.actor_role || '-';
        document.getElementById('modal-audit-timestamp').textContent = payload.timestamp || '-';
        document.getElementById('modal-audit-summary').textContent = payload.summary || '-';

        const tbody = document.getElementById('modal-audit-changes-body');
        if (tbody) {
            const changes = Array.isArray(payload.changes) ? payload.changes : [];
            if (changes.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" class="py-6 text-center text-slate-400 italic">Tidak ada rincian perubahan atribut pada catatan ini.</td></tr>';
            } else {
                tbody.innerHTML = changes.map(row => `
                    <tr class="hover:bg-slate-50/60">
                        <td class="py-2.5 px-3.5 font-semibold text-slate-800 align-top">${escapeAuditHtml(row.field)}</td>
                        <td class="py-2.5 px-3.5 text-slate-500 align-top break-words">${escapeAuditHtml(row.before)}</td>
                        <td class="py-2.5 px-3.5 font-semibold text-slate-900 align-top break-words">${escapeAuditHtml(row.after)}</td>
                    </tr>
                `).join('');
            }
        }

        const modal = document.getElementById('audit-inspect-modal');
        if (modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
    }

    function closeAuditInspectModal() {
        const modal = document.getElementById('audit-inspect-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAuditInspectModal();
        }
    });
</script>
@endsection
