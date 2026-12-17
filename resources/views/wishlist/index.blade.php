@extends('layouts.app')

@section('title', 'Produk Tersimpan (Wishlist) - MarketTrust')

@section('content')
<div class="py-6 sm:py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-white/60">
            <div>
                <div class="inline-flex items-center gap-2 mb-1.5">
                    <span class="glass-badge glass-badge-primary text-[11px] py-0.5">
                        <svg class="w-3.5 h-3.5 text-rose-500" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                        Daftar Simpan Pribadi
                    </span>
                    <span class="text-xs font-semibold text-slate-500" id="wishlist-total-label" data-cy="wishlist-total-count">
                        {{ $summary['total'] }} Produk Tersimpan
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                    Produk Tersimpan <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-violet-600">(Wishlist)</span>
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 max-w-2xl leading-relaxed mt-0.5">
                    Simpan penawaran digital pilihan Anda untuk dibandingkan atau dibeli kembali kapan saja melalui rekening bersama MarketTrust.
                </p>
            </div>

            <div class="shrink-0 w-full sm:w-auto">
                <a href="{{ route('marketplace.index') }}" class="glass-btn-secondary w-full sm:w-auto py-2.5 sm:py-2 px-4 text-xs sm:text-sm font-semibold flex items-center justify-center gap-1.5 shadow-xs" data-cy="btn-back-marketplace">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Jelajahi Marketplace</span>
                </a>
            </div>
        </div>

        <!-- Filter Status Tabs -->
        <div class="flex flex-wrap items-center gap-2" data-cy="wishlist-status-tabs">
            <a href="{{ route('wishlist.index') }}"
               class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition border {{ $statusFilter === 'all' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white/80 text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-600' }}"
               data-cy="wishlist-tab-all">
                Semua ({{ $summary['total'] }})
            </a>
            <a href="{{ route('wishlist.index', ['status' => 'available']) }}"
               class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition border {{ $statusFilter === 'available' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white/80 text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-600' }}"
               data-cy="wishlist-tab-available">
                Tersedia ({{ $summary['available'] }})
            </a>
            <a href="{{ route('wishlist.index', ['status' => 'unavailable']) }}"
               class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition border {{ $statusFilter === 'unavailable' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white/80 text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-600' }}"
               data-cy="wishlist-tab-unavailable">
                Tidak Tersedia ({{ $summary['unavailable'] }})
            </a>
        </div>

        <!-- Wishlist Grid -->
        @if ($wishlists->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" id="wishlist-grid" data-cy="wishlist-grid">
                @foreach ($wishlists as $wishlistItem)
                    @php
                        $listing = $wishlistItem->listing;
                        $isAvailable = $listing && $listing->status === 'ACTIVE';
                    @endphp
                    @if ($listing)
                        <div class="glass-card flex flex-col justify-between overflow-hidden border border-white/85 shadow-sm transition-all duration-200 {{ $isAvailable ? 'hover:border-indigo-300' : 'opacity-85' }}"
                             data-wishlist-card="{{ $listing->listing_id }}"
                             data-cy="wishlist-card-{{ $listing->listing_id }}">
                            <!-- Cover & Badges -->
                            <div class="relative aspect-[16/10] bg-gradient-to-tr from-slate-100 via-slate-50 to-indigo-50/40 border-b border-slate-100 flex items-center justify-center overflow-hidden">
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 p-4 text-center pointer-events-none">
                                    <div class="w-10 h-10 rounded-xl bg-indigo-50/80 border border-indigo-100 flex items-center justify-center mb-1 text-indigo-500">
                                        <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-600 uppercase tracking-wider truncate max-w-[150px]">
                                        {{ $listing->variant?->product?->product_name ?? 'Digital Item' }}
                                    </span>
                                </div>

                                @if ($listing->cover_image_url)
                                    <img
                                        src="{{ $listing->cover_image_url }}"
                                        alt="{{ $listing->title }}"
                                        class="relative z-0 w-full h-full object-cover {{ $isAvailable ? '' : 'grayscale' }}"
                                        loading="lazy"
                                        onerror="this.style.display='none';"
                                    >
                                @endif

                                <div class="absolute top-2 left-2 right-12 z-10 flex flex-wrap gap-1 pointer-events-none">
                                    <span class="px-2 py-0.5 rounded-md bg-white/95 backdrop-blur-sm text-[11px] font-bold text-indigo-700 shadow-sm border border-indigo-200/80">
                                        {{ $listing->variant?->product?->category?->category_name ?? 'Item' }}
                                    </span>
                                    @unless ($isAvailable)
                                        <span class="px-2 py-0.5 rounded-md bg-rose-600/95 text-[10px] font-bold text-white shadow-sm" data-cy="wishlist-unavailable-badge-{{ $listing->listing_id }}">
                                            Tidak Tersedia
                                        </span>
                                    @endunless
                                </div>

                                <div class="absolute bottom-2 right-2 z-10">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-900/80 backdrop-blur-sm text-[10px] font-medium text-white shadow-2xs flex items-center gap-1">
                                        <svg class="w-2.5 h-2.5 text-amber-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                        </svg>
                                        {{ $listing->estimated_delivery_formatted }}
                                    </span>
                                </div>
                            </div>

                            <!-- Card Body -->
                            <div class="p-3.5 flex-1 flex flex-col justify-between space-y-2.5">
                                <div>
                                    <div class="text-[11px] font-medium text-slate-600 mb-0.5 flex items-center gap-1">
                                        <span class="truncate max-w-[120px]">{{ $listing->variant?->product?->product_name }}</span>
                                        <span class="text-slate-400" aria-hidden="true">&bull;</span>
                                        <span class="text-indigo-700 font-semibold truncate max-w-[100px]">{{ $listing->variant?->variant_name }}</span>
                                    </div>
                                    <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-2">
                                        @if ($isAvailable)
                                            <a href="{{ route('marketplace.show', $listing) }}" class="hover:text-indigo-600 transition">
                                                {{ $listing->title }}
                                            </a>
                                        @else
                                            {{ $listing->title }}
                                        @endif
                                    </h3>
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        Disimpan {{ $wishlistItem->created_at?->diffForHumans() }}
                                    </p>
                                </div>

                                <div class="pt-2.5 border-t border-slate-100 flex items-end justify-between gap-2">
                                    <div>
                                        <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Harga</span>
                                        <span class="text-base font-extrabold text-slate-900">
                                            Rp {{ number_format($listing->buyer_total, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-[11px] font-semibold text-slate-700 truncate max-w-[100px]">
                                            @<span>{{ $listing->seller?->username }}</span>
                                        </div>
                                        <div class="text-[10px] text-emerald-600 font-medium">
                                            ✓ {{ $listing->seller?->seller_transactions_count ?? 0 }} Terjual
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card Actions -->
                            <div class="px-3.5 pb-3.5 pt-0.5 flex items-center gap-2">
                                @if ($isAvailable)
                                    <a href="{{ route('marketplace.show', $listing) }}"
                                       class="flex-1 glass-btn-primary py-1.5 px-3 text-xs font-semibold flex items-center justify-center gap-1.5"
                                       data-cy="btn-wishlist-view-{{ $listing->listing_id }}">
                                        <span>Lihat Rincian</span>
                                    </a>
                                @else
                                    <span class="flex-1 py-1.5 px-3 rounded-xl bg-slate-100 text-slate-500 text-xs font-semibold text-center border border-slate-200 cursor-not-allowed">
                                        Listing Ditutup
                                    </span>
                                @endif

                                <form action="{{ route('wishlist.destroy', $listing) }}"
                                      method="POST"
                                      class="wishlist-remove-form shrink-0"
                                      data-listing-id="{{ $listing->listing_id }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="py-1.5 px-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/80 text-xs font-semibold flex items-center justify-center gap-1 transition cursor-pointer"
                                            title="Hapus dari daftar tersimpan"
                                            aria-label="Hapus {{ $listing->title }} dari wishlist"
                                            data-cy="btn-wishlist-remove-{{ $listing->listing_id }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            @if ($wishlists->hasPages())
                <div class="pt-4">
                    {{ $wishlists->links() }}
                </div>
            @endif
        @else
            <div class="glass-card p-10 text-center max-w-xl mx-auto border border-white/80" id="wishlist-empty-state" data-cy="wishlist-empty-state">
                <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-3 border border-rose-100 shadow-2xs">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">
                    @if ($statusFilter === 'available')
                        Belum Ada Produk Tersimpan yang Tersedia
                    @elseif ($statusFilter === 'unavailable')
                        Tidak Ada Produk Tersimpan yang Nonaktif
                    @else
                        Daftar Produk Tersimpan Masih Kosong
                    @endif
                </h3>
                <p class="text-xs sm:text-sm text-slate-500 mb-5 leading-relaxed">
                    Tekan ikon hati pada produk di Marketplace untuk menyimpannya agar mudah ditemukan kembali saat Anda siap bertransaksi.
                </p>
                <a href="{{ route('marketplace.index') }}" class="glass-btn-primary px-5 py-2.5 text-xs sm:text-sm font-semibold inline-flex items-center gap-1.5" data-cy="btn-explore-marketplace">
                    <span>Jelajahi Marketplace</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>
        @endif

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const forms = document.querySelectorAll('.wishlist-remove-form');

    forms.forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            const listingId = form.getAttribute('data-listing-id');
            if (submitBtn) {
                submitBtn.disabled = true;
            }

            try {
                const response = await fetch(form.action, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    form.submit();
                    return;
                }

                const data = await response.json();
                const card = document.querySelector(`[data-wishlist-card="${listingId}"]`);
                if (card) {
                    card.remove();
                }

                if (typeof window.syncNavbarWishlistBadge === 'function') {
                    window.syncNavbarWishlistBadge(data.wishlist_count ?? 0);
                }

                const totalLabel = document.getElementById('wishlist-total-label');
                if (totalLabel && typeof data.wishlist_count === 'number') {
                    totalLabel.textContent = `${data.wishlist_count} Produk Tersimpan`;
                }

                const grid = document.getElementById('wishlist-grid');
                if (grid && grid.children.length === 0) {
                    window.location.reload();
                }
            } catch (err) {
                form.submit();
            }
        });
    });
});
</script>
@endsection
