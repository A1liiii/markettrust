@extends('layouts.app')

@section('title', $listing->title . ' - Marketplace MarketTrust')

@section('content')
<div class="pt-4 pb-12 sm:pt-4 sm:pb-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Top Section: Breadcrumbs Navigation -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 overflow-x-auto pb-1" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Beranda</a>
            <span>&rsaquo;</span>
            <a href="{{ route('marketplace.index') }}" class="hover:text-indigo-600 transition">Marketplace</a>
            <span>&rsaquo;</span>
            <a href="{{ route('marketplace.index', ['category_id' => $listing->variant?->product?->category_id]) }}" class="hover:text-indigo-600 transition">
                {{ $listing->variant?->product?->category?->category_name ?? 'Kategori' }}
            </a>
            <span>&rsaquo;</span>
            <span class="text-slate-800 font-semibold truncate max-w-[200px]">{{ $listing->title }}</span>
        </nav>

        <!-- Preview Mode Alert Banner -->
        @if ($isPreview ?? false)
            <div class="glass-alert glass-alert-warning" data-cy="alert-preview-mode">
                <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <div class="text-sm font-medium">
                    <strong>Mode Pratinjau Seller:</strong> Listing ini berstatus <span class="uppercase font-bold underline">{{ $listing->status }}</span> dan tidak terlihat oleh publik.
                </div>
            </div>
        @endif

        <!-- Image Gallery Component (Top Hero) -->
        <div class="glass-card p-4 sm:p-6 overflow-hidden border border-white/80 shadow-sm" id="listing-gallery">
            @php
                $images = $listing->all_image_urls;
            @endphp

            <!-- Main Image View -->
            <div class="relative aspect-video max-h-[440px] w-full rounded-2xl bg-slate-900 overflow-hidden flex items-center justify-center border border-slate-100">
                <!-- Fallback Container (Always ready / revealed on error) -->
                <div id="gallery-placeholder-fallback" class="{{ !empty($images) ? 'hidden' : '' }} flex flex-col items-center justify-center text-slate-400 p-8 text-center pointer-events-none">
                    <svg class="w-16 h-16 mb-2 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span class="text-xs font-semibold text-slate-400">Tidak ada lampiran foto untuk listing ini</span>
                </div>

                @if (!empty($images))
                    <img
                        id="gallery-main-image"
                        src="{{ $images[0] }}"
                        alt="{{ $listing->title }}"
                        class="w-full h-full object-contain transition-all duration-300"
                        data-cy="gallery-main-image"
                        onerror="this.style.display='none'; document.getElementById('gallery-placeholder-fallback')?.classList.remove('hidden');"
                    >
                @endif

                <div class="absolute top-3 left-3 right-3 z-10 flex flex-wrap items-center gap-1.5 pointer-events-none" data-cy="hero-badges">
                    @if ($listing->variant?->product?->category?->category_name)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/95 text-indigo-700 text-xs font-bold shadow-md border border-indigo-200/80 backdrop-blur-sm" data-cy="hero-category-badge">
                            {{ $listing->variant->product->category->category_name }}
                        </span>
                    @endif
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/95 text-slate-800 text-xs font-semibold shadow-md border border-slate-200/80 backdrop-blur-sm" data-cy="hero-product-badge">
                        {{ $listing->variant?->product?->product_name ?? 'Produk Digital' }}
                    </span>
                </div>
            </div>

            <!-- Thumbnails Strip (if multiple images) -->
            @if (count($images) > 1)
                <div class="mt-4 flex gap-3 overflow-x-auto pb-2" id="gallery-thumbnails">
                    @foreach ($images as $index => $imgUrl)
                        <button
                            type="button"
                            class="gallery-thumb-btn w-20 h-14 rounded-xl overflow-hidden border-2 transition-all shrink-0 {{ $index === 0 ? 'border-indigo-600 scale-102 ring-2 ring-indigo-500/20' : 'border-transparent opacity-70 hover:opacity-100' }}"
                            data-full-src="{{ $imgUrl }}"
                            aria-label="Lihat gambar {{ $index + 1 }}"
                        >
                            <img src="{{ $imgUrl }}" alt="Thumbnail {{ $index + 1 }}" class="w-full h-full object-cover" onerror="this.closest('button')?.remove();">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Aligned Two-Column Section: Detail Card (Left 8 Cols) & Product Pricing/Seller (Right 4 Cols) Sejajar -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            <!-- Left Column: Product Specifications & Description Card (8 Cols) -->
            <div class="lg:col-span-8 space-y-6">
                <div class="glass-card p-6 sm:p-8 space-y-6 border border-white/80 shadow-sm" id="card-detail-produk">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-2.5">
                            @if ($listing->variant?->product?->category?->category_name)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200/80 text-[11px] font-bold uppercase tracking-wider" data-cy="detail-category-badge">
                                    {{ $listing->variant->product->category->category_name }}
                                </span>
                                <span class="text-slate-400" aria-hidden="true">&bull;</span>
                            @endif
                            <span class="text-xs font-semibold text-slate-700" data-cy="detail-product-label">
                                {{ $listing->variant?->product?->product_name }}
                            </span>
                        </div>
                        <h1 class="text-xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug" data-cy="listing-detail-title">
                            {{ $listing->title }}
                        </h1>
                    </div>

                    <!-- Key Spec Pills -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2 pb-4 border-y border-slate-100">
                        <div class="bg-white/60 p-3 rounded-xl border border-slate-100">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Varian Produk</span>
                            <span class="text-xs sm:text-sm font-bold text-slate-800 truncate block mt-0.5">
                                {{ $listing->variant?->variant_name ?? '-' }}
                            </span>
                        </div>
                        <div class="bg-white/60 p-3 rounded-xl border border-slate-100">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Metode Penyerahan</span>
                            <span class="text-xs sm:text-sm font-bold text-slate-800 truncate block mt-0.5">
                                {{ $listing->delivery_method }}
                            </span>
                        </div>
                        <div class="bg-white/60 p-3 rounded-xl border border-slate-100 col-span-2 sm:col-span-1">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Komitmen SLA Kirim</span>
                            <span class="text-xs sm:text-sm font-bold text-indigo-600 block mt-0.5 flex items-center gap-1">
                                ⚡ {{ $listing->estimated_delivery_formatted }}
                            </span>
                        </div>
                    </div>

                    <!-- Description Body -->
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 mb-3">
                            Deskripsi & Spesifikasi Penawaran
                        </h2>
                        <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-white/40 p-4 rounded-xl border border-slate-100/80" data-cy="listing-detail-description">
                            {{ $listing->description }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Card Produk (Harga/Aksi) & Card Informasi Penjual (4 Cols, Sejajar dengan Card Kiri) -->
            <div class="lg:col-span-4 space-y-4 lg:sticky lg:top-20 self-start" id="column-card-produk-penjual">

                <!-- Pricing & Action Card (Card Produk) -->
                <div class="glass-card p-5 border border-white/90 shadow-md space-y-4" id="card-produk-harga">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Harga Produk</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $listing->status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                {{ $listing->status === 'ACTIVE' ? 'Tersedia' : $listing->status }}
                            </span>
                        </div>
                        <div class="text-3xl font-black text-slate-900 tracking-tight" data-cy="listing-price-display">
                            Rp {{ number_format($listing->buyer_total, 0, ',', '.') }}
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Sudah termasuk perlindungan rekening bersama (rekber) MarketTrust.
                        </p>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-2.5 pt-3 border-t border-slate-100">
                        @if ($listing->status === 'ACTIVE')
                            @auth
                                @if (auth()->user()->user_id === $listing->seller_id)
                                    <div class="p-3 bg-amber-50/80 rounded-xl border border-amber-200 text-xs text-amber-800 font-medium">
                                        Anda adalah pemilik listing ini. Anda tidak dapat membeli produk sendiri.
                                    </div>
                                    <a href="{{ route('seller.listings.edit', $listing) }}" class="w-full glass-btn-primary py-3 text-center text-xs sm:text-sm font-semibold flex items-center justify-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        <span>Kelola & Edit Listing</span>
                                    </a>
                                @else
                                    <a
                                        href="{{ route('marketplace.checkout.review', $listing) }}"
                                        class="w-full glass-btn-primary py-3 text-center text-xs sm:text-sm font-bold flex items-center justify-center gap-2 shadow-md shadow-indigo-500/20"
                                        data-cy="btn-beli-sekarang"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                        </svg>
                                        <span>Beli Sekarang</span>
                                    </a>

                                    <a
                                        href="{{ route('conversations.from-listing', $listing) }}"
                                        id="btn-contact-seller"
                                        class="w-full glass-btn-secondary py-2.5 text-center text-xs sm:text-sm font-semibold flex items-center justify-center gap-2"
                                        data-cy="btn-hubungi-seller"
                                    >
                                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                        </svg>
                                        <span>Hubungi Penjual</span>
                                    </a>

                                    @if (! auth()->user()->isAdmin())
                                        @php
                                            $savedInWishlist = (bool) ($isWishlisted ?? false);
                                        @endphp
                                        <form action="{{ route('wishlist.toggle', $listing) }}" method="POST" id="wishlist-detail-form">
                                            @csrf
                                            <button
                                                type="submit"
                                                id="btn-wishlist-detail-toggle"
                                                data-saved="{{ $savedInWishlist ? 'true' : 'false' }}"
                                                aria-pressed="{{ $savedInWishlist ? 'true' : 'false' }}"
                                                class="w-full py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 border transition cursor-pointer {{ $savedInWishlist ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border-rose-200' : 'bg-white/80 hover:bg-white text-slate-700 hover:text-rose-600 border-slate-200/90' }}"
                                                data-cy="btn-wishlist-detail-toggle"
                                            >
                                                <svg class="w-4 h-4 {{ $savedInWishlist ? 'text-rose-500' : 'text-slate-400' }}" id="wishlist-detail-icon" fill="{{ $savedInWishlist ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                                </svg>
                                                <span id="wishlist-detail-label">{{ $savedInWishlist ? 'Tersimpan di Wishlist' : 'Simpan ke Wishlist' }}</span>
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            @else
                                <a
                                    href="{{ route('login') }}"
                                    class="w-full glass-btn-primary py-3 text-center text-xs sm:text-sm font-bold flex items-center justify-center gap-2 shadow-md shadow-indigo-500/20"
                                    data-cy="btn-login-to-buy"
                                >
                                    <span>Masuk untuk Membeli</span>
                                </a>
                                <a
                                    href="{{ route('login') }}"
                                    class="w-full glass-btn-secondary py-2.5 text-center text-xs sm:text-sm font-semibold flex items-center justify-center gap-2"
                                >
                                    <span>Masuk untuk Chat Penjual</span>
                                </a>
                                <a
                                    href="{{ route('login') }}"
                                    class="w-full py-2.5 px-4 rounded-xl bg-white/80 hover:bg-white text-slate-700 hover:text-rose-600 border border-slate-200/90 text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 transition"
                                    data-cy="btn-wishlist-login-detail"
                                >
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                    <span>Simpan ke Wishlist</span>
                                </a>
                            @endauth
                        @else
                            <div class="p-3 bg-rose-50 rounded-xl border border-rose-200 text-xs text-rose-700 font-medium">
                                Listing ini sedang ditutup atau tidak aktif. Transaksi baru tidak dapat dimulai.
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Seller Profile Card (Informasi Penjual) -->
                <div class="glass-card p-5 border border-white/80 shadow-sm space-y-3.5" id="card-informasi-penjual">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Informasi Penjual
                    </span>

                    <div class="flex items-center gap-3">
                        <x-user-avatar
                            :user="$listing->seller"
                            size="w-12 h-12"
                            text-size="text-base"
                            img-class="ring-2 ring-white/80 shadow-xs"
                            fallback-class="ring-2 ring-white/80 shadow-xs"
                        />
                        <div class="flex-1 min-w-0">
                            <h3 class="font-bold text-slate-900 text-sm truncate">
                                <a href="{{ route('profile.show', $listing->seller_id) }}" class="hover:text-indigo-600 transition" data-cy="link-seller-profile">
                                    @<span>{{ $listing->seller?->username }}</span>
                                </a>
                            </h3>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $listing->seller?->reputation_status === 'LEGIT' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $listing->seller?->reputation_status ?? 'UNREVIEWED' }}
                                </span>
                                <span class="text-[11px] font-semibold text-indigo-600">
                                    ★ {{ $listing->seller?->reputation_points ?? 0 }} Pts
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 grid grid-cols-2 gap-2 text-center">
                        <div class="bg-white/60 p-2.5 rounded-lg border border-slate-100">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Penjualan Sukses</span>
                            <span class="text-sm font-extrabold text-slate-800">
                                {{ $listing->seller?->seller_transactions_count ?? 0 }}
                            </span>
                        </div>
                        <div class="bg-white/60 p-2.5 rounded-lg border border-slate-100">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Listing Aktif</span>
                            <span class="text-sm font-extrabold text-slate-800">
                                {{ $listing->seller?->active_listings_count ?? 0 }}
                            </span>
                        </div>
                    </div>

                    <div class="text-[11px] text-slate-400 text-center">
                        Bergabung sejak {{ $listing->seller?->created_at?->translatedFormat('F Y') ?? '-' }}
                    </div>

                    <a href="{{ route('profile.show', $listing->seller_id) }}" class="block text-center text-xs font-semibold text-indigo-600 hover:text-indigo-700 hover:underline pt-2 border-t border-slate-100" data-cy="btn-view-seller-profile">
                        Lihat Profil & Riwayat Legitimasi &rarr;
                    </a>
                </div>

            </div>

        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const mainImg = document.getElementById('gallery-main-image');
    const thumbBtns = document.querySelectorAll('.gallery-thumb-btn');

    if (mainImg && thumbBtns.length > 0) {
        thumbBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                const newSrc = this.getAttribute('data-full-src');
                if (newSrc) {
                    mainImg.src = newSrc;
                    thumbBtns.forEach(b => {
                        b.classList.remove('border-indigo-600', 'scale-102', 'ring-2', 'ring-indigo-500/20');
                        b.classList.add('border-transparent', 'opacity-70');
                    });
                    this.classList.add('border-indigo-600', 'scale-102', 'ring-2', 'ring-indigo-500/20');
                    this.classList.remove('border-transparent', 'opacity-70');
                }
            });
        });
    }

    // Wishlist AJAX toggle pada halaman detail produk (MTG-10)
    const wishlistForm = document.getElementById('wishlist-detail-form');
    const wishlistBtn = document.getElementById('btn-wishlist-detail-toggle');
    const wishlistIcon = document.getElementById('wishlist-detail-icon');
    const wishlistLabel = document.getElementById('wishlist-detail-label');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (wishlistForm && wishlistBtn) {
        wishlistForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            if (wishlistBtn.dataset.loading === 'true') {
                return;
            }

            wishlistBtn.dataset.loading = 'true';

            try {
                const response = await fetch(wishlistForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    wishlistForm.submit();
                    return;
                }

                const data = await response.json();
                const isSaved = Boolean(data.saved);

                wishlistBtn.dataset.saved = isSaved ? 'true' : 'false';
                wishlistBtn.setAttribute('aria-pressed', isSaved ? 'true' : 'false');

                if (isSaved) {
                    wishlistBtn.classList.remove('bg-white/80', 'hover:bg-white', 'text-slate-700', 'hover:text-rose-600', 'border-slate-200/90');
                    wishlistBtn.classList.add('bg-rose-50', 'hover:bg-rose-100', 'text-rose-700', 'border-rose-200');
                    if (wishlistIcon) {
                        wishlistIcon.classList.remove('text-slate-400');
                        wishlistIcon.classList.add('text-rose-500');
                        wishlistIcon.setAttribute('fill', 'currentColor');
                    }
                    if (wishlistLabel) {
                        wishlistLabel.textContent = 'Tersimpan di Wishlist';
                    }
                } else {
                    wishlistBtn.classList.remove('bg-rose-50', 'hover:bg-rose-100', 'text-rose-700', 'border-rose-200');
                    wishlistBtn.classList.add('bg-white/80', 'hover:bg-white', 'text-slate-700', 'hover:text-rose-600', 'border-slate-200/90');
                    if (wishlistIcon) {
                        wishlistIcon.classList.remove('text-rose-500');
                        wishlistIcon.classList.add('text-slate-400');
                        wishlistIcon.setAttribute('fill', 'none');
                    }
                    if (wishlistLabel) {
                        wishlistLabel.textContent = 'Simpan ke Wishlist';
                    }
                }

                if (typeof window.syncNavbarWishlistBadge === 'function') {
                    window.syncNavbarWishlistBadge(data.wishlist_count ?? 0);
                }
            } catch (err) {
                wishlistForm.submit();
            } finally {
                wishlistBtn.dataset.loading = 'false';
            }
        });
    }
});
</script>
@endsection
