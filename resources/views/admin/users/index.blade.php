@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')

@section('content')
@php
    use App\Support\AdminLabelFormatter;
@endphp
<div class="py-8 sm:py-10" data-cy="admin-users-page">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-600 mb-1">
                    <a href="{{ route('admin.dashboard') }}" class="hover:underline">Panel Administrasi</a>
                    <span>&bull;</span>
                    <span>Sistem &amp; Keamanan</span>
                    <span>&bull;</span>
                    <span class="text-slate-500">Pengguna</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight" data-cy="admin-users-title">
                    Manajemen Pengguna
                </h1>
                <p class="text-sm text-slate-600 mt-1 max-w-2xl">
                    Kelola direktori pengguna terdaftar, pantau status dan reputasi akun, serta tinjau antrean laporan moderasi.
                </p>
            </div>
        </div>

        <!-- 4 Kartu KPI Ringkasan (Klikabel) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.users.index', ['tab' => 'users']) }}"
               class="glass-card p-4 sm:p-5 border transition group flex items-center justify-between {{ $currentTab === 'users' && $accountStatusFilter === '' ? 'border-indigo-300 ring-1 ring-indigo-200/70' : 'border-white/80 hover:border-indigo-200' }}">
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pengguna</span>
                    <span class="text-2xl font-black text-slate-900 mt-0.5 block">{{ number_format($stats['total_users']) }}</span>
                    <span class="text-[10px] text-slate-500 font-medium">Pengguna terdaftar</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </div>
            </a>

            <a href="{{ route('admin.users.index', ['tab' => 'users', 'account_status' => 'ACTIVE']) }}"
               class="glass-card p-4 sm:p-5 border transition group flex items-center justify-between {{ $currentTab === 'users' && $accountStatusFilter === 'ACTIVE' ? 'border-emerald-300 ring-1 ring-emerald-200/70' : 'border-white/80 hover:border-emerald-200' }}">
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Akun Aktif</span>
                    <span class="text-2xl font-black text-emerald-600 mt-0.5 block">{{ number_format($stats['active_users']) }}</span>
                    <span class="text-[10px] text-emerald-700 font-medium">Beroperasi normal</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </a>

            <a href="{{ route('admin.users.index', ['tab' => 'users', 'account_status' => 'SUSPENDED']) }}"
               class="glass-card p-4 sm:p-5 border transition group flex items-center justify-between {{ $currentTab === 'users' && $accountStatusFilter === 'SUSPENDED' ? 'border-rose-300 ring-1 ring-rose-200/70' : 'border-white/80 hover:border-rose-200' }}">
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Ditangguhkan</span>
                    <span class="text-2xl font-black text-rose-600 mt-0.5 block">{{ number_format($stats['suspended_users']) }}</span>
                    <span class="text-[10px] text-rose-700 font-medium">Akses akun dibatasi</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                    </svg>
                </div>
            </a>

            <a href="{{ route('admin.users.index', ['tab' => 'reports', 'status' => 'OPEN']) }}"
               class="glass-card p-4 sm:p-5 border transition group flex items-center justify-between {{ $currentTab === 'reports' ? 'border-amber-300 ring-1 ring-amber-200/70' : 'border-white/80 hover:border-amber-200' }}">
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Laporan Menunggu</span>
                    <span class="text-2xl font-black text-amber-600 mt-0.5 block">{{ number_format($stats['pending_reports']) }}</span>
                    <span class="text-[10px] text-amber-700 font-medium">Perlu tindak lanjut</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
            </a>
        </div>

        <!-- Panel Utama Berbasis 2 Tab -->
        <div class="glass-panel overflow-hidden border border-white/80 shadow-md">
            <!-- Navigasi Tab -->
            <div class="border-b border-slate-200/70 bg-white/50 px-4 sm:px-6 pt-3">
                <nav class="flex space-x-2 sm:space-x-6 -mb-px overflow-x-auto" aria-label="Tab Manajemen Pengguna">
                    <a href="{{ route('admin.users.index', ['tab' => 'users']) }}"
                       class="py-2.5 px-2.5 text-xs sm:text-sm font-semibold border-b-2 transition flex items-center gap-2 shrink-0 {{ $currentTab === 'users' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}"
                       data-cy="tab-admin-users">
                        <span>Daftar Pengguna</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full {{ $currentTab === 'users' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $stats['total_users'] }}
                        </span>
                    </a>

                    <a href="{{ route('admin.users.index', ['tab' => 'reports']) }}"
                       class="py-2.5 px-2.5 text-xs sm:text-sm font-semibold border-b-2 transition flex items-center gap-2 shrink-0 {{ $currentTab === 'reports' ? 'border-amber-600 text-amber-700 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}"
                       data-cy="tab-admin-reports">
                        <span>Laporan Akun</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full {{ $stats['pending_reports'] > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $stats['pending_reports'] }}
                        </span>
                    </a>
                </nav>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 1: DAFTAR PENGGUNA                                    -->
            <!-- ========================================================= -->
            @if ($currentTab === 'users')
                <div class="p-4 sm:p-6 space-y-5">
                    <!-- Filter & Search Toolbar -->
                    <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                        <input type="hidden" name="tab" value="users">
                        <div class="flex flex-wrap items-center gap-2">
                            <select name="account_status" class="glass-input text-xs py-2 px-3 rounded-xl min-w-[140px]" data-cy="filter-user-status">
                                <option value="">Semua Status</option>
                                <option value="ACTIVE" {{ $accountStatusFilter === 'ACTIVE' ? 'selected' : '' }}>Aktif</option>
                                <option value="SUSPENDED" {{ $accountStatusFilter === 'SUSPENDED' ? 'selected' : '' }}>Ditangguhkan</option>
                            </select>

                            <select name="account_type" class="glass-input text-xs py-2 px-3 rounded-xl min-w-[140px]" data-cy="filter-user-role">
                                <option value="">Semua Peran</option>
                                <option value="USER" {{ $accountTypeFilter === 'USER' ? 'selected' : '' }}>Pengguna</option>
                                <option value="ADMIN" {{ $accountTypeFilter === 'ADMIN' ? 'selected' : '' }}>Administrator</option>
                            </select>

                            <div class="relative w-full sm:w-64">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </div>
                                <input
                                    type="text"
                                    name="user_search"
                                    value="{{ $userSearch }}"
                                    placeholder="Cari username, email, atau ID..."
                                    class="glass-input text-xs py-2 pl-9 pr-3 w-full rounded-xl"
                                    data-cy="input-user-search"
                                >
                            </div>

                            <button type="submit" class="glass-btn-primary text-xs py-2 px-4">
                                Terapkan
                            </button>

                            @if ($accountStatusFilter !== '' || $accountTypeFilter !== '' || $userSearch !== '')
                                <a href="{{ route('admin.users.index', ['tab' => 'users']) }}" class="glass-btn-secondary text-xs py-2 px-3">
                                    Reset
                                </a>
                            @endif
                        </div>

                        <div class="text-xs text-slate-500">
                            Menampilkan <strong class="text-slate-800">{{ $users->total() }}</strong> pengguna
                        </div>
                    </form>

                    <!-- Tabel Daftar Pengguna -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-700" data-cy="table-admin-users">
                            <thead class="text-[10px] uppercase font-bold text-slate-400 bg-slate-50/80 border-y border-slate-100">
                                <tr>
                                    <th class="py-3 px-3">Pengguna</th>
                                    <th class="py-3 px-3">Peran</th>
                                    <th class="py-3 px-3">Status Akun</th>
                                    <th class="py-3 px-3">Reputasi</th>
                                    <th class="py-3 px-3">Aktivitas</th>
                                    <th class="py-3 px-3">Terdaftar</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($users as $listedUser)
                                    @php
                                        $repStatus = $listedUser->latestReputationStatusEvent?->new_status ?? 'UNREVIEWED';
                                        $repPoints = (int) ($listedUser->reputation_points_sum ?? 0);
                                        $authBadge = $listedUser->google_id ? 'Google' : 'Email';
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 transition" data-cy="user-row-{{ $listedUser->user_id }}">
                                        <td class="py-3 px-3">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <x-user-avatar
                                                    :user="$listedUser"
                                                    size="w-8 h-8"
                                                    text-size="text-xs"
                                                    fallback="U"
                                                />
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="font-bold text-slate-900 truncate">{{ '@' . $listedUser->username }}</span>
                                                        <span class="text-[9px] font-semibold px-1.5 py-0.2 rounded bg-slate-100 text-slate-500 border border-slate-200/70 shrink-0">
                                                            {{ $authBadge }}
                                                        </span>
                                                    </div>
                                                    <div class="text-[11px] text-slate-500 truncate">{{ $listedUser->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $listedUser->isAdmin() ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-slate-50 text-slate-600 border-slate-200' }}">
                                                {{ AdminLabelFormatter::accountType($listedUser->account_type) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $listedUser->account_status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}" data-cy="user-status-{{ $listedUser->user_id }}">
                                                {{ AdminLabelFormatter::accountStatus($listedUser->account_status) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <div class="font-semibold {{ $repStatus === 'LEGIT' ? 'text-emerald-700' : ($repStatus === 'PROBLEMATIC' ? 'text-rose-700' : 'text-slate-500') }}">
                                                {{ AdminLabelFormatter::reputationStatus($repStatus) }}
                                            </div>
                                            <div class="text-[10px] text-slate-400">{{ $repPoints }} Poin</div>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap text-[11px] text-slate-600">
                                            <div><strong>{{ $listedUser->listings_count }}</strong> listing</div>
                                            <div class="text-[10px] {{ $listedUser->account_reports_received_count > 0 ? 'text-amber-700 font-semibold' : 'text-slate-400' }}">
                                                {{ $listedUser->account_reports_received_count }} laporan diterima
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-[11px] text-slate-500 whitespace-nowrap">
                                            {{ $listedUser->created_at?->translatedFormat('d M Y') ?? '-' }}
                                        </td>
                                        <td class="py-3 px-3 text-right whitespace-nowrap space-x-1">
                                            <a href="{{ route('profile.show', $listedUser->user_id) }}" target="_blank" class="glass-btn-secondary text-xs py-1 px-2.5" title="Buka halaman profil publik">
                                                Profil
                                            </a>
                                            <button
                                                type="button"
                                                onclick="openAdminUserDetailModal({{ $listedUser->user_id }})"
                                                class="glass-btn-primary text-xs py-1 px-3 font-bold"
                                                data-cy="btn-detail-user-{{ $listedUser->user_id }}"
                                            >
                                                Detail
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-12 text-center text-slate-400">
                                            <div class="font-bold text-slate-700">Tidak ada pengguna yang sesuai kriteria</div>
                                            <div class="text-xs text-slate-400 mt-0.5">Coba ubah filter status, peran, atau kata kunci pencarian.</div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($users->hasPages())
                        <div class="pt-4 border-t border-slate-100">
                            {{ $users->links() }}
                        </div>
                    @endif
                </div>
            @endif

            <!-- ========================================================= -->
            <!-- TAB 2: LAPORAN AKUN                                       -->
            <!-- ========================================================= -->
            @if ($currentTab === 'reports')
                <div class="p-4 sm:p-6 space-y-5">
                    <!-- Filter & Search Toolbar -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                        <!-- Filter Tabs -->
                        <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                            <a href="{{ route('admin.users.index', ['tab' => 'reports']) }}" class="px-3 py-1.5 rounded-lg transition {{ $currentStatus === '' ? 'bg-indigo-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100' }}">
                                Semua Laporan
                            </a>
                            <a href="{{ route('admin.users.index', ['tab' => 'reports', 'status' => 'OPEN']) }}" class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 {{ $currentStatus === 'OPEN' ? 'bg-amber-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100' }}">
                                <span>Menunggu</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'OPEN' ? 'bg-amber-700 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $stats['open_reports'] }}</span>
                            </a>
                            <a href="{{ route('admin.users.index', ['tab' => 'reports', 'status' => 'REVIEWING']) }}" class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 {{ $currentStatus === 'REVIEWING' ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100' }}">
                                <span>Ditinjau</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'REVIEWING' ? 'bg-blue-700 text-white' : 'bg-blue-100 text-blue-800' }}">{{ $stats['reviewing_reports'] }}</span>
                            </a>
                            <a href="{{ route('admin.users.index', ['tab' => 'reports', 'status' => 'RESOLVED']) }}" class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 {{ $currentStatus === 'RESOLVED' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100' }}">
                                <span>Diputuskan</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'RESOLVED' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-800' }}">{{ $stats['resolved_reports'] }}</span>
                            </a>
                            <a href="{{ route('admin.users.index', ['tab' => 'reports', 'status' => 'DISMISSED']) }}" class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 {{ $currentStatus === 'DISMISSED' ? 'bg-slate-700 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100' }}">
                                <span>Ditolak</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'DISMISSED' ? 'bg-slate-800 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $stats['dismissed_reports'] }}</span>
                            </a>
                        </div>

                        <!-- Search Input Form -->
                        <form action="{{ route('admin.users.index') }}" method="GET" class="flex items-center gap-2">
                            <input type="hidden" name="tab" value="reports">
                            @if ($currentStatus !== '')
                                <input type="hidden" name="status" value="{{ $currentStatus }}">
                            @endif
                            <div class="relative">
                                <input
                                    type="text"
                                    name="search"
                                    value="{{ $search }}"
                                    placeholder="Cari pengguna atau alasan..."
                                    class="text-xs rounded-xl border border-slate-200 pl-8 pr-3 py-1.5 text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition w-56 sm:w-64"
                                >
                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <button type="submit" class="glass-btn-secondary text-xs py-1.5 px-3">
                                Cari
                            </button>
                            @if ($search !== '')
                                <a href="{{ route('admin.users.index', array_filter(['tab' => 'reports', 'status' => $currentStatus])) }}" class="text-xs text-slate-400 hover:text-slate-600">
                                    Reset
                                </a>
                            @endif
                        </form>
                    </div>

                    <!-- Tabel Data Laporan -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-700" data-cy="table-account-reports">
                            <thead class="text-[10px] uppercase font-bold text-slate-400 bg-slate-50/80 border-y border-slate-100">
                                <tr>
                                    <th class="py-3 px-3">ID Laporan</th>
                                    <th class="py-3 px-3">Pelapor</th>
                                    <th class="py-3 px-3">Terlapor &amp; Status Akun</th>
                                    <th class="py-3 px-3">Transaksi / Sumber</th>
                                    <th class="py-3 px-3">Ringkasan Alasan</th>
                                    <th class="py-3 px-3">Bukti</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3">Tanggal Masuk</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($reports as $report)
                                    @php
                                        $reportedRepStatus = $report->reportedUser?->latestReputationStatusEvent?->new_status ?? 'UNREVIEWED';
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 transition" data-cy="report-row-{{ $report->report_id }}">
                                        <td class="py-3 px-3 font-mono font-bold text-indigo-700 whitespace-nowrap">
                                            #MT-REP-{{ str_pad($report->report_id, 4, '0', STR_PAD_LEFT) }}
                                        </td>
                                        <td class="py-3 px-3">
                                            @if ($report->reporter)
                                                <div class="font-bold text-slate-900">{{ '@' . $report->reporter->username }}</div>
                                                <div class="text-[10px] text-slate-400">{{ $report->reporter->email }}</div>
                                            @else
                                                <span class="text-slate-400 italic">Sistem Platform</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="flex items-center gap-2">
                                                @if ($report->reportedUser)
                                                    <x-user-avatar
                                                        :user="$report->reportedUser"
                                                        size="w-7 h-7"
                                                        text-size="text-[10px]"
                                                        fallback="U"
                                                    />
                                                @endif
                                                <div>
                                                    <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                                        <span>{{ '@' . $report->reportedUser?->username }}</span>
                                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ $report->reportedUser?->account_status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                            {{ AdminLabelFormatter::accountStatus($report->reportedUser?->account_status) }}
                                                        </span>
                                                    </div>
                                                    <div class="text-[10px] text-slate-500 mt-0.5">
                                                        Reputasi: <strong class="{{ $reportedRepStatus === 'LEGIT' ? 'text-emerald-700' : ($reportedRepStatus === 'PROBLEMATIC' ? 'text-rose-700' : 'text-slate-500') }}">{{ AdminLabelFormatter::reputationStatus($reportedRepStatus) }}</strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3">
                                            @if ($report->transaction_id)
                                                <a href="{{ route('transactions.show', $report->transaction_id) }}" target="_blank" class="text-indigo-600 hover:underline font-semibold flex items-center gap-1">
                                                    <span>#TX-{{ $report->transaction_id }}</span>
                                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                                <span class="block text-[10px] text-slate-400">{{ AdminLabelFormatter::reportSource($report->source) }}</span>
                                            @else
                                                <span class="text-slate-600 font-medium">Profil Langsung</span>
                                                <span class="block text-[10px] text-slate-400">{{ AdminLabelFormatter::reportSource($report->source) }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 max-w-xs">
                                            <p class="truncate text-slate-700" title="{{ $report->reason }}">
                                                {{ $report->reason }}
                                            </p>
                                            @if ($report->review_note)
                                                <p class="text-[10px] text-indigo-700 mt-0.5 italic truncate" title="Catatan Admin: {{ $report->review_note }}">
                                                    Admin: {{ $report->review_note }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3">
                                            @if ($report->evidenceFiles->isNotEmpty())
                                                <div class="flex items-center gap-1">
                                                    @foreach ($report->evidenceFiles as $evidence)
                                                        <a
                                                            href="{{ route('reports.accounts.evidence', ['report' => $report, 'evidence' => $evidence, 'inline' => true]) }}"
                                                            target="_blank"
                                                            class="inline-flex items-center gap-1 px-2 py-1 rounded bg-slate-100 hover:bg-indigo-50 text-[10px] font-semibold text-indigo-700 transition"
                                                            title="{{ $evidence->file_name }}"
                                                        >
                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                                            <span>Bukti</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-slate-400 text-[10px] italic">Tanpa berkas</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $report->statusBadgeClass() }}" data-cy="badge-report-status">
                                                {{ $report->statusLabel() }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-[11px] text-slate-500 whitespace-nowrap">
                                            {{ $report->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="py-3 px-3 text-right whitespace-nowrap">
                                            <button
                                                type="button"
                                                onclick="openAdminCaseModal({{ $report->report_id }})"
                                                class="glass-btn-primary text-xs py-1.5 px-3 font-bold"
                                                data-cy="btn-review-case-{{ $report->report_id }}"
                                            >
                                                Tinjau Kasus
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="py-12 text-center text-slate-400">
                                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                </svg>
                                            </div>
                                            <div class="font-bold text-slate-700">Tidak ada laporan akun</div>
                                            <div class="text-xs text-slate-400 mt-0.5">Seluruh laporan pengguna telah selesai ditangani atau belum ada laporan baru.</div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($reports->hasPages())
                        <div class="pt-4 border-t border-slate-100">
                            {{ $reports->links() }}
                        </div>
                    @endif
                </div>
            @endif
        </div>

    </div>
</div>

<!-- MODAL 1: DETAIL & KONTROL PENGGUNA -->
<div id="admin-user-detail-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="user-detail-modal-title" role="dialog" aria-modal="true" data-cy="admin-user-detail-modal">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeAdminUserDetailModal()"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div class="relative transform overflow-hidden rounded-2xl bg-white/95 backdrop-blur-xl border border-white/80 p-6 sm:p-8 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-3xl space-y-6">
            <!-- Modal Header -->
            <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                <div>
                    <span class="block text-[10px] uppercase font-bold text-indigo-600 tracking-wider">Direktori &amp; Kontrol Akun</span>
                    <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 mt-0.5" id="user-detail-modal-title">
                        Detail Pengguna
                    </h3>
                </div>
                <button type="button" onclick="closeAdminUserDetailModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg transition" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Dynamic Content -->
            <div id="user-detail-modal-content" class="space-y-6 text-xs text-slate-700">
                <div class="py-12 text-center text-slate-400 font-semibold animate-pulse">
                    Memuat detail akun dan rekam jejak pengguna...
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 2: PEMERIKSAAN LAPORAN AKUN -->
<div id="admin-case-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="case-modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeAdminCaseModal()"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div class="relative transform overflow-hidden rounded-2xl bg-white/95 backdrop-blur-xl border border-white/80 p-6 sm:p-8 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-3xl space-y-6">

            <!-- Modal Header -->
            <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                <div>
                    <span class="block text-[10px] uppercase font-bold text-indigo-600 tracking-wider">Peninjauan &amp; Keputusan Moderasi</span>
                    <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 mt-0.5" id="case-modal-title">
                        Pemeriksaan Laporan Akun
                    </h3>
                </div>
                <button type="button" onclick="closeAdminCaseModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg transition" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Dynamic Content Area Filled By JS -->
            <div id="case-modal-content" class="space-y-6 text-xs text-slate-700">
                <div class="py-12 text-center text-slate-400 font-semibold animate-pulse">
                    Memuat rincian laporan dan rekam jejak pengguna...
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    const FORMAL_LABELS = {
        accountType: {
            ADMIN: 'Administrator',
            USER: 'Pengguna',
        },
        accountStatus: {
            ACTIVE: 'Aktif',
            SUSPENDED: 'Ditangguhkan',
        },
        reputationStatus: {
            LEGIT: 'Terpercaya',
            PROBLEMATIC: 'Bermasalah',
            UNREVIEWED: 'Belum Dinilai',
        },
        cancellationStage: {
            BEFORE_PAYMENT: 'Sebelum Pembayaran',
            AFTER_PAYMENT_BEFORE_DELIVERY: 'Setelah Pembayaran (Sebelum Pengiriman)',
        },
        cancellationStatus: {
            REQUESTED: 'Menunggu Tinjauan',
            APPROVED: 'Disetujui',
            REJECTED: 'Ditolak',
        },
        responsibleParty: {
            SELLER: 'Penjual',
            BUYER: 'Pembeli',
            PLATFORM: 'Platform',
            UNDETERMINED: 'Belum Ditentukan',
        },
        keepStatus: {
            OPEN: 'Belum Lunas',
            SETTLED: 'Lunas',
        },
        reputationEvent: {
            TRANSACTION_COMPLETED: 'Transaksi Selesai',
            TX_COMPLETED: 'Transaksi Selesai',
            ADMIN_MODERATION: 'Keputusan Moderasi Admin',
            TRANSACTION_CANCELLATION: 'Pembatalan Transaksi',
            COMPLAINT_RESOLVED: 'Penyelesaian Komplain',
            KEEP_OBLIGATION_UNMET: 'Kewajiban KEEP Belum Dipenuhi',
        },
    };

    function formatLabel(group, raw, fallback = '-') {
        if (!raw) return fallback;
        const key = String(raw).toUpperCase().trim();
        if (FORMAL_LABELS[group] && FORMAL_LABELS[group][key]) {
            return FORMAL_LABELS[group][key];
        }
        return String(raw).replace(/[_\-]+/g, ' ').toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
    }

    function escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function buildRecordListsHtml(cancellations, keepObligations, reputationEvents) {
        let cancellationsHtml = '<div class="text-slate-400 text-xs italic">Tidak ada riwayat pembatalan transaksi.</div>';
        if (cancellations.length > 0) {
            cancellationsHtml = `
                <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden bg-white/60">
                    ${cancellations.map(c => `
                        <div class="p-2.5 flex items-center justify-between gap-2 text-[11px]">
                            <div>
                                <span class="font-bold text-slate-800">#TX-${c.transaction_id}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-600">${escapeHtml(formatLabel('cancellationStage', c.stage))}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-500">Pihak: <strong>${escapeHtml(formatLabel('responsibleParty', c.responsible_party, 'Belum Ditentukan'))}</strong></span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-bold shrink-0 ${c.status === 'APPROVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                                ${escapeHtml(formatLabel('cancellationStatus', c.status))}
                            </span>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        let keepHtml = '<div class="text-slate-400 text-xs italic">Tidak ada catatan kewajiban KEEP.</div>';
        if (keepObligations.length > 0) {
            keepHtml = `
                <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden bg-white/60">
                    ${keepObligations.map(k => `
                        <div class="p-2.5 flex items-center justify-between gap-2 text-[11px]">
                            <div>
                                <span class="font-bold text-slate-800">KEEP #${k.keep_obligation_id}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-600">Total: Rp ${new Intl.NumberFormat('id-ID').format(k.amount)}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-500">Sisa: <strong class="text-rose-600">Rp ${new Intl.NumberFormat('id-ID').format(k.remaining_amount)}</strong></span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-bold shrink-0 ${k.status === 'SETTLED' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">
                                ${escapeHtml(formatLabel('keepStatus', k.status))}
                            </span>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        let reputationHtml = '<div class="text-slate-400 text-xs italic">Belum ada riwayat peristiwa reputasi.</div>';
        if (reputationEvents.length > 0) {
            reputationHtml = `
                <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden bg-white/60">
                    ${reputationEvents.map(re => `
                        <div class="p-2.5 flex items-center justify-between gap-2 text-[11px]">
                            <div>
                                <span class="font-bold text-slate-800">${escapeHtml(formatLabel('reputationEvent', re.event_type))}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-600">${escapeHtml(re.reason)}</span>
                            </div>
                            <div class="font-bold shrink-0 ${re.points_delta > 0 ? 'text-emerald-600' : (re.points_delta < 0 ? 'text-rose-600' : 'text-slate-500')}">
                                ${re.points_delta > 0 ? '+' : ''}${re.points_delta} Poin
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        return { cancellationsHtml, keepHtml, reputationHtml };
    }

    // =========================================================================
    // MODAL 1: DETAIL & KONTROL PENGGUNA
    // =========================================================================
    async function openAdminUserDetailModal(userId) {
        const modal = document.getElementById('admin-user-detail-modal');
        const content = document.getElementById('user-detail-modal-content');
        if (!modal || !content) return;

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        content.innerHTML = '<div class="py-12 text-center text-slate-400 font-semibold animate-pulse">Memuat detail akun dan rekam jejak pengguna...</div>';

        try {
            const response = await fetch(`/admin/users/${userId}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Gagal memuat detail pengguna.');
            }

            const data = await response.json();
            renderUserDetailModal(data);
        } catch (err) {
            content.innerHTML = `<div class="p-4 rounded-xl bg-rose-50 text-rose-800 border border-rose-200">Gagal mengambil detail pengguna: ${escapeHtml(err.message)}</div>`;
        }
    }

    function closeAdminUserDetailModal() {
        const modal = document.getElementById('admin-user-detail-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    function renderUserDetailModal(data) {
        const content = document.getElementById('user-detail-modal-content');
        if (!content) return;

        const csrfToken = '{{ csrf_token() }}';
        const user = data.user;
        const recentReports = data.recent_reports || [];
        const { cancellationsHtml, keepHtml, reputationHtml } = buildRecordListsHtml(
            data.cancellations || [],
            data.keep_obligations || [],
            data.reputation_events || []
        );

        const avatarHtml = window.MarketTrustAvatar
            ? window.MarketTrustAvatar.renderHtml(user.username, user.avatar_url, { size: 'w-12 h-12', textSize: 'text-base', fallback: 'U' })
            : `<div class="w-12 h-12 rounded-full text-white flex items-center justify-center font-bold text-base shrink-0" style="${escapeHtml(user.avatar_style)}">${escapeHtml(user.avatar_initial)}</div>`;

        const isSuspended = user.account_status === 'SUSPENDED';
        const targetStatus = isSuspended ? 'ACTIVE' : 'SUSPENDED';

        let statusControlHtml = `
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                Status akun <strong>Administrator</strong> dilindungi dan tidak dapat ditangguhkan melalui panel ini.
            </div>
        `;

        if (user.can_manage_status) {
            statusControlHtml = `
                <form action="${escapeHtml(user.status_update_url)}" method="POST" class="p-4 rounded-xl ${isSuspended ? 'bg-emerald-50/60 border border-emerald-200' : 'bg-rose-50/60 border border-rose-200'} space-y-3" data-cy="form-update-user-status">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="PATCH">
                    <input type="hidden" name="account_status" value="${targetStatus}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <strong class="text-xs ${isSuspended ? 'text-emerald-950' : 'text-rose-950'} font-bold block">
                                ${isSuspended ? 'Aktifkan Kembali Akun' : 'Tangguhkan Akun Pengguna'}
                            </strong>
                            <span class="text-[11px] text-slate-600">
                                ${isSuspended
                                    ? 'Pulihkan akses login dan transaksi untuk akun ini. Perubahan akan tercatat pada Audit Log.'
                                    : 'Batasi akses akun ini karena pelanggaran ketentuan. Perubahan akan tercatat pada Audit Log.'}
                            </span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] uppercase font-bold text-slate-500 mb-1">Alasan / Catatan Resmi <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="note"
                            required
                            minlength="5"
                            maxlength="500"
                            placeholder="${isSuspended ? 'Contoh: Peninjauan selesai dan kewajiban pengguna telah dipenuhi...' : 'Contoh: Terbukti melakukan pelanggaran ketentuan transaksi...'}"
                            class="w-full text-xs rounded-lg border ${isSuspended ? 'border-emerald-200 focus:border-emerald-500' : 'border-rose-200 focus:border-rose-500'} px-3 py-2 bg-white"
                            data-cy="input-user-status-note"
                        >
                    </div>
                    <div class="flex justify-end">
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl text-white font-bold text-xs shadow-xs transition ${isSuspended ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'}"
                            data-cy="btn-submit-user-status"
                        >
                            ${isSuspended ? 'Aktifkan Kembali Akun' : 'Tangguhkan Akun'}
                        </button>
                    </div>
                </form>
            `;
        }

        let reportsHtml = '<div class="text-slate-400 text-xs italic">Belum pernah dilaporkan.</div>';
        if (recentReports.length > 0) {
            reportsHtml = `
                <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden bg-white/60">
                    ${recentReports.map(r => `
                        <div class="p-2.5 flex items-center justify-between gap-2 text-[11px]">
                            <div class="min-w-0">
                                <span class="font-bold text-indigo-700">#MT-REP-${String(r.report_id).padStart(4, '0')}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-700">${escapeHtml(r.reason)}</span>
                                <div class="text-[10px] text-slate-400 mt-0.5">Pelapor: ${r.reporter_username ? '@' + escapeHtml(r.reporter_username) : 'Sistem'} &bull; ${escapeHtml(r.created_at)}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-bold bg-slate-100 text-slate-700 shrink-0">${escapeHtml(r.status_label)}</span>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        content.innerHTML = `
            <!-- Profil Utama -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    ${avatarHtml}
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-extrabold text-sm text-slate-900">@${escapeHtml(user.username)}</span>
                            <span class="px-2 py-0.2 rounded-full text-[10px] font-bold ${user.account_status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${escapeHtml(formatLabel('accountStatus', user.account_status))}</span>
                            <span class="px-2 py-0.2 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">${escapeHtml(formatLabel('accountType', user.account_type))}</span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">${escapeHtml(user.email)}</div>
                        <div class="text-[11px] text-slate-500 mt-1">
                            Masuk via <strong>${escapeHtml(user.auth_method)}</strong> &bull; Reputasi: <strong>${escapeHtml(formatLabel('reputationStatus', user.reputation_status, 'Belum Dinilai'))}</strong> (${user.reputation_points} Poin) &bull; Bergabung ${escapeHtml(user.created_at)}
                        </div>
                    </div>
                </div>
                <a href="${escapeHtml(user.profile_url)}" target="_blank" class="glass-btn-secondary text-xs py-1.5 px-3 shrink-0 self-start sm:self-center">
                    Buka Profil &rarr;
                </a>
            </div>

            <!-- 3 Metrik Ringkas -->
            <div class="grid grid-cols-3 gap-3">
                <div class="p-3 rounded-xl bg-white border border-slate-200/80 text-center">
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Transaksi Selesai</span>
                    <span class="text-lg font-black text-emerald-600 mt-0.5 block">${user.completed_transactions_count}</span>
                </div>
                <div class="p-3 rounded-xl bg-white border border-slate-200/80 text-center">
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Transaksi Aktif</span>
                    <span class="text-lg font-black text-indigo-600 mt-0.5 block">${user.active_transactions_count}</span>
                </div>
                <div class="p-3 rounded-xl bg-white border border-slate-200/80 text-center">
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Listing Aktif</span>
                    <span class="text-lg font-black text-slate-800 mt-0.5 block">${user.active_listings_count}</span>
                </div>
            </div>

            <!-- Kontrol Status Akun -->
            <div class="space-y-2">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-900">Kontrol Status Akun</span>
                ${statusControlHtml}
            </div>

            <!-- Rekam Jejak -->
            <div class="space-y-3 pt-2 border-t border-slate-100">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-900">Rekam Jejak Pengguna</span>
                <div class="space-y-1">
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Laporan Akun Terbaru</span>
                    ${reportsHtml}
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                    <div class="space-y-1">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Riwayat Pembatalan</span>
                        ${cancellationsHtml}
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Kewajiban KEEP</span>
                        ${keepHtml}
                    </div>
                </div>
                <div class="space-y-1 pt-1">
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Riwayat Reputasi</span>
                    ${reputationHtml}
                </div>
            </div>
        `;
    }

    // =========================================================================
    // MODAL 2: PEMERIKSAAN LAPORAN AKUN
    // =========================================================================
    async function openAdminCaseModal(reportId) {
        const modal = document.getElementById('admin-case-modal');
        const content = document.getElementById('case-modal-content');

        if (!modal || !content) return;

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        content.innerHTML = '<div class="py-12 text-center text-slate-400 font-semibold animate-pulse">Memuat rincian laporan dan rekam jejak pengguna...</div>';

        try {
            const response = await fetch(`/admin/users/reports/${reportId}`, {
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Gagal memuat rincian laporan.');
            }

            const data = await response.json();
            renderCaseModal(data.report, data.context);
        } catch (err) {
            content.innerHTML = `<div class="p-4 rounded-xl bg-rose-50 text-rose-800 border border-rose-200">Gagal mengambil data laporan: ${escapeHtml(err.message)}</div>`;
        }
    }

    function closeAdminCaseModal() {
        const modal = document.getElementById('admin-case-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    function renderCaseModal(report, context) {
        const content = document.getElementById('case-modal-content');
        if (!content) return;

        const csrfToken = '{{ csrf_token() }}';
        const user = context.user;
        const { cancellationsHtml, keepHtml, reputationHtml } = buildRecordListsHtml(
            context.cancellations || [],
            context.keep_obligations || [],
            context.reputation_events || []
        );

        let evidenceHtml = '<span class="text-slate-400 italic">Tidak ada berkas bukti pendukung.</span>';
        if (report.evidence_files && report.evidence_files.length > 0) {
            evidenceHtml = report.evidence_files.map(ev => `
                <a href="/reports/accounts/${report.report_id}/evidence/${ev.evidence_id}?inline=true" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 text-xs font-bold transition">
                    <span>${escapeHtml(ev.file_name)}</span>
                </a>
            `).join(' ');
        }

        content.innerHTML = `
            <!-- Ringkasan Perkara -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Pihak Pelapor</span>
                    <div class="font-bold text-sm text-slate-900">${report.reporter ? '@' + escapeHtml(report.reporter.username) : 'Sistem Platform'}</div>
                    <div class="text-xs text-slate-500">${report.reporter ? escapeHtml(report.reporter.email) : '-'}</div>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Pihak Terlapor</span>
                    <div class="font-bold text-sm text-slate-900 flex items-center gap-1.5">
                        <span>@${escapeHtml(user.username)}</span>
                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold ${user.account_status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${escapeHtml(formatLabel('accountStatus', user.account_status))}</span>
                    </div>
                    <div class="text-xs text-slate-500">${escapeHtml(user.email)} &bull; Reputasi: <strong>${escapeHtml(formatLabel('reputationStatus', user.reputation_status, 'Belum Dinilai'))}</strong> (${user.reputation_points || 0} Poin)</div>
                </div>
            </div>

            <!-- Isi Laporan & Bukti -->
            <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-2">
                <span class="block text-[10px] uppercase font-bold text-slate-400">Keterangan Alasan Pelaporan</span>
                <div class="text-xs sm:text-sm text-slate-800 whitespace-pre-line leading-relaxed">${escapeHtml(report.reason)}</div>
                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold text-slate-500">Berkas Bukti:</span>
                    ${evidenceHtml}
                </div>
            </div>

            <!-- Rekam Jejak Terlapor -->
            <div class="space-y-3">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-900">Rekam Jejak Pengguna Terlapor</span>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Riwayat Pembatalan</span>
                        ${cancellationsHtml}
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Kewajiban KEEP</span>
                        ${keepHtml}
                    </div>
                </div>
                <div class="space-y-1 pt-2">
                    <span class="block text-[10px] uppercase font-bold text-slate-400">Riwayat Reputasi</span>
                    ${reputationHtml}
                </div>
            </div>

            <!-- Tindakan Keputusan Admin -->
            <div class="pt-4 border-t border-slate-200 space-y-4">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-900">Keputusan Moderasi</span>

                <!-- Mode 1: Ditinjau -->
                <form action="/admin/users/reports/${report.report_id}/review" method="POST" class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-200/80 space-y-2">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-xs text-blue-900">1. Minta Bukti Tambahan / Tindak Lanjut Peninjauan</strong>
                        <button type="submit" class="px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition shrink-0" data-cy="btn-action-reviewing">
                            Tandai Ditinjau
                        </button>
                    </div>
                    <input type="text" name="review_note" required placeholder="Catatan permintaan bukti tambahan atau hal yang perlu diperiksa..." class="w-full text-xs rounded-lg border border-blue-200 px-3 py-1.5 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 bg-white">
                </form>

                <!-- Mode 2: Ditolak -->
                <form action="/admin/users/reports/${report.report_id}/dismiss" method="POST" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-xs text-slate-800">2. Tolak Laporan (Tidak Terbukti / Tanpa Sanksi)</strong>
                        <button type="submit" class="px-3 py-1 rounded-lg bg-slate-700 hover:bg-slate-800 text-white font-bold text-xs shadow-xs transition shrink-0" data-cy="btn-action-dismiss">
                            Tolak Laporan
                        </button>
                    </div>
                    <input type="text" name="review_note" required placeholder="Alasan penolakan laporan (bukti tidak mencukupi / transaksi sah)..." class="w-full text-xs rounded-lg border border-slate-200 px-3 py-1.5 focus:border-slate-500 focus:ring-1 focus:ring-slate-500 bg-white">
                </form>

                <!-- Mode 3: Diputuskan -->
                <form action="/admin/users/reports/${report.report_id}/resolve" method="POST" class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-200/80 space-y-3">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <strong class="block text-xs text-emerald-950 font-bold">3. Tetapkan Keputusan &amp; Sanksi Akun</strong>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[10px] uppercase font-bold text-slate-500 mb-1">Status Akun</label>
                            <select name="account_status" class="w-full text-xs rounded-lg border border-emerald-200 px-2 py-1.5 bg-white text-slate-800">
                                <option value="ACTIVE" ${user.account_status === 'ACTIVE' ? 'selected' : ''}>Tetap Aktif</option>
                                <option value="SUSPENDED" ${user.account_status === 'SUSPENDED' ? 'selected' : ''}>Tangguhkan Akun</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] uppercase font-bold text-slate-500 mb-1">Status Reputasi</label>
                            <select name="new_reputation_status" class="w-full text-xs rounded-lg border border-emerald-200 px-2 py-1.5 bg-white text-slate-800">
                                <option value="">Tidak Mengubah Status</option>
                                <option value="PROBLEMATIC">Tandai Bermasalah</option>
                                <option value="LEGIT">Tandai Terpercaya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] uppercase font-bold text-slate-500 mb-1">Penyesuaian Poin</label>
                            <input type="number" name="points_delta" value="0" step="1" class="w-full text-xs rounded-lg border border-emerald-200 px-2 py-1.5 bg-white text-slate-800" placeholder="Contoh: -10">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] uppercase font-bold text-slate-500 mb-1">Catatan Keputusan Resmi <span class="text-rose-500">*</span></label>
                        <input type="text" name="review_note" required placeholder="Jelaskan dasar pertimbangan bukti dan sanksi yang ditetapkan..." class="w-full text-xs rounded-lg border border-emerald-200 px-3 py-1.5 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-white">
                    </div>
                    <div class="flex justify-end pt-1">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-600 text-white font-bold text-xs shadow-md shadow-emerald-500/20 active:scale-95 transition" data-cy="btn-action-resolve">
                            Terapkan Keputusan Moderasi
                        </button>
                    </div>
                </form>
            </div>
        `;
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAdminUserDetailModal();
            closeAdminCaseModal();
        }
    });
</script>
@endsection
