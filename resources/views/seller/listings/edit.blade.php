@extends('layouts.app')

@section('title', 'Edit Penawaran Listing - MarketTrust')

@section('content')
<div class="py-8 sm:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Breadcrumb & Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-600 mb-1">
                <a href="{{ route('seller.listings.index') }}" class="hover:underline">Panel Seller</a>
                <span>&bull;</span>
                <span>Edit Penawaran #{{ $listing->listing_id }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Perbarui Penawaran Listing
            </h1>
            <p class="text-sm text-slate-600 mt-1">
                Ubah informasi rincian item, penyesuaian harga pasar, atau alihkan status penawaran Anda.
            </p>
        </div>

        <!-- Form Card Container -->
        <div class="glass-panel p-6 sm:p-8 bg-white/95 border border-white/90 shadow-xl">
            <form id="edit-listing-form" action="{{ route('seller.listings.update', $listing->listing_id) }}" method="POST" enctype="multipart/form-data" class="space-y-8">
                @csrf
                @method('PUT')

                <!-- ========================================== -->
                <!-- BAGIAN 1: IDENTITAS & SPESIFIKASI PRODUK -->
                <!-- ========================================== -->
                <div class="space-y-5">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-200/80">
                        <span class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold border border-indigo-100">1</span>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Identitas & Spesifikasi Produk</h2>
                    </div>

                    <!-- 1.1 Pemilihan Varian Master -->
                    <div>
                        <label for="variant_id" class="glass-label flex items-center justify-between">
                            <span>Pilih Varian & Produk Master <span class="text-rose-500 font-bold">*</span></span>
                            <span class="text-[11px] text-slate-400 font-normal">Dari katalog master aktif</span>
                        </label>
                        <div class="relative">
                            <select id="variant_id" name="variant_id" required class="glass-input w-full text-xs sm:text-sm py-2.5 px-3.5 pr-10 appearance-none bg-white/90 border border-slate-200/90 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 font-medium @error('variant_id') border-rose-400 ring-rose-200 @enderror">
                                @foreach ($categories as $category)
                                    @foreach ($category->products as $product)
                                        @if ($product->variants->isNotEmpty())
                                            <optgroup label="{{ $product->product_name }} ({{ $category->category_name }})">
                                                @foreach ($product->variants as $variant)
                                                    <option value="{{ $variant->variant_id }}" {{ (string) old('variant_id', $listing->variant_id) === (string) $variant->variant_id ? 'selected' : '' }}>
                                                        {{ $variant->variant_name }} &bull; {{ $product->product_name }}
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    @endforeach
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Varian saat ini: <strong class="text-slate-800">{{ $listing->variant->variant_name ?? '-' }}</strong> ({{ $listing->variant->product->product_name ?? '-' }}).
                        </p>
                        @error('variant_id')
                            <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 1.2 Judul Penawaran -->
                    <div>
                        <label for="title" class="glass-label flex items-center justify-between">
                            <span>Judul Penawaran Listing <span class="text-rose-500 font-bold">*</span></span>
                            <span class="text-[11px] text-slate-400 font-normal">Maks. 150 karakter</span>
                        </label>
                        <input type="text" id="title" name="title" value="{{ old('title', $listing->title) }}" required maxlength="150"
                               class="glass-input w-full text-xs sm:text-sm py-2.5 px-3.5 rounded-xl @error('title') border-rose-400 ring-rose-200 @enderror">
                        <p class="text-[11px] text-slate-500 mt-1">Buat judul ringkas dan menarik yang memuat poin keunggulan utama item digital Anda.</p>
                        @error('title')
                            <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 1.3 Deskripsi Penawaran -->
                    <div>
                        <label for="description" class="glass-label flex items-center justify-between">
                            <span>Deskripsi Lengkap & Spesifikasi Item <span class="text-rose-500 font-bold">*</span></span>
                            <span class="text-[11px] text-slate-400 font-normal">Spesifikasi transparan</span>
                        </label>
                        <textarea id="description" name="description" rows="5" required
                                  class="glass-input w-full text-xs sm:text-sm p-3.5 rounded-xl @error('description') border-rose-400 ring-rose-200 @enderror">{{ old('description', $listing->description) }}</textarea>
                        <p class="text-[11px] text-slate-500 mt-1">Cantumkan semua informasi penting agar buyer mendapatkan gambaran akurat sebelum melakukan checkout.</p>
                        @error('description')
                            <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 1.4 Kelola Foto Item (Maks. 4 File) -->
                    <div>
                        <label class="glass-label flex items-center justify-between">
                            <span>Foto / Screenshot Item Terpasang</span>
                            <span class="text-[11px] text-slate-400 font-normal">Maks. 4 Gambar gabungan</span>
                        </label>

                        @if (!empty($listing->all_image_urls))
                            <div class="mb-3 p-3 bg-slate-50/80 rounded-xl border border-slate-200">
                                <span class="block text-[11px] font-semibold text-slate-600 mb-2">Centang gambar yang ingin dipertahankan:</span>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    @foreach ($listing->all_image_urls as $imgUrl)
                                        <label class="relative block rounded-lg overflow-hidden border-2 border-indigo-200 bg-white p-1 cursor-pointer group transition" data-keep-image-card>
                                            <img src="{{ $imgUrl }}" alt="Foto Listing" class="w-full h-20 object-cover rounded">
                                            <div class="mt-1 flex items-center justify-between px-1">
                                                <span class="text-[10px] text-slate-600 font-medium" data-keep-image-label>Pertahankan</span>
                                                <input type="checkbox" name="keep_images[]" value="{{ $imgUrl }}" checked class="rounded text-indigo-600 focus:ring-indigo-500">
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="images" class="text-xs font-semibold text-slate-700 block">
                                Unggah Gambar Baru Tambahan:
                            </label>
                            <span id="images-slot-summary" class="text-[11px] font-medium text-indigo-600" data-cy="images-slot-summary"></span>
                        </div>
                        <div class="p-3 rounded-xl border border-dashed border-indigo-200/90 bg-indigo-50/20 hover:bg-indigo-50/40 transition">
                            <input
                                type="file"
                                id="images"
                                name="images[]"
                                multiple
                                accept=".jpg,.jpeg,.png,.webp"
                                class="glass-input w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 transition cursor-pointer @error('images') border-rose-400 ring-rose-200 @enderror @error('images.*') border-rose-400 ring-rose-200 @enderror"
                                data-cy="input-listing-images"
                            >
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Format JPG, PNG, WEBP. Maksimal 3 MB per file. Total gabungan gambar lama dan baru maksimal 4 file.</p>

                        <!-- Feedback Validasi Preview Foto (MTG-11) -->
                        <div id="images-preview-feedback" class="hidden mt-2.5 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium" role="alert" data-cy="image-preview-feedback"></div>

                        <!-- Live Preview Thumbnail Multiple Foto Baru Sebelum Submit (MTG-11) -->
                        <div id="images-preview-container" class="hidden mt-3 p-3 rounded-xl bg-slate-50/90 border border-slate-200/90 space-y-2.5" data-cy="image-preview-container">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-slate-700 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>Pratinjau Foto Baru Terpilih (<span id="images-preview-count" data-cy="images-preview-count">0</span> baru &bull; Total <span id="images-total-count" data-cy="images-total-count">0</span>/4)</span>
                                </span>
                                <button
                                    type="button"
                                    id="btn-clear-all-preview-images"
                                    class="text-[11px] font-semibold text-rose-600 hover:text-rose-700 hover:underline transition cursor-pointer"
                                    data-cy="btn-clear-all-preview-images"
                                >
                                    Hapus Semua
                                </button>
                            </div>
                            <div id="images-preview-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-3" data-cy="images-preview-grid"></div>
                        </div>

                        @error('images')
                            <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                        @enderror
                        @error('images.*')
                            <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- ======================================================= -->
                <!-- BAGIAN 2: PENETAPAN HARGA BERSIH & PREVIEW FEE MARKETPLACE -->
                <!-- ======================================================= -->
                <div class="space-y-4 pt-4 border-t border-slate-200/80">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-200/80">
                        <span class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold border border-indigo-100">2</span>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Penetapan Harga & Fee Marketplace</h2>
                    </div>

                    <div>
                        <label for="price_display" class="glass-label flex items-center justify-between">
                            <span>Harga Penawaran Bersih Seller (Rp) <span class="text-rose-500 font-bold">*</span></span>
                            <span class="text-[11px] text-slate-500 font-medium">Minimal Rp 5.000</span>
                        </label>

                        <!-- Input Container dengan prefix Rp terpisah (TC-LS-04) -->
                        <div class="relative rounded-xl">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                <span class="text-xs font-bold text-slate-500">Rp</span>
                            </div>
                            <input type="text" id="price_display" inputmode="numeric" autocomplete="off"
                                   placeholder="150.000"
                                   class="glass-input w-full pl-11 pr-4 text-sm font-semibold text-slate-900 @error('price') border-rose-400 ring-rose-200 @enderror">
                            <input type="hidden" id="price" name="price" value="{{ old('price', (int) $listing->price) }}">
                        </div>

                        <p class="text-[11px] text-slate-500 mt-1">
                            Nominal yang akan Anda terima utuh setelah pembeli mengonfirmasi pesanan.
                        </p>
                        @error('price')
                            <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Live Breakdown Preview Card (TC-LS-05) -->
                    <div id="fee_preview_card" class="p-4 rounded-2xl bg-gradient-to-br from-indigo-50/70 to-slate-50/80 border border-indigo-100/90 shadow-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-indigo-600 animate-pulse"></span>
                                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Simulasi Rincian Pembayaran Transaksi</h3>
                            </div>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 font-semibold self-start sm:self-auto">
                                Biaya Layanan Ditanggung Pembeli
                            </span>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="bg-white/90 p-3 rounded-xl border border-indigo-100/60 shadow-xs">
                                <span class="block text-[10px] text-slate-500 uppercase font-bold tracking-wider">1. Harga Penawaran</span>
                                <span id="preview_base_price" class="text-sm font-black text-slate-900 mt-1 block">Rp 0</span>
                                <span class="text-[10px] text-slate-400">Harga dasar item</span>
                            </div>

                            <div class="bg-white/90 p-3 rounded-xl border border-indigo-100/60 shadow-xs">
                                <span class="block text-[10px] text-indigo-600 uppercase font-bold tracking-wider">2. Fee MarketTrust</span>
                                <span id="preview_fee_amount" class="text-sm font-black text-indigo-600 mt-1 block">+ Rp 0</span>
                                <span class="text-[10px] text-slate-400">Layanan rekber platform</span>
                            </div>

                            <div class="bg-emerald-50/90 p-3 rounded-xl border border-emerald-200/70 shadow-xs">
                                <span class="block text-[10px] text-emerald-800 uppercase font-bold tracking-wider">3. Total Bayar Buyer</span>
                                <span id="preview_buyer_total" class="text-sm font-black text-emerald-700 mt-1 block">Rp 0</span>
                                <span class="text-[10px] text-emerald-600/90 font-medium">Ditagihkan saat checkout</span>
                            </div>

                            <div class="bg-indigo-600 text-white p-3 rounded-xl shadow-sm">
                                <span class="block text-[10px] text-indigo-100 uppercase font-bold tracking-wider">4. Hak Bersih Seller</span>
                                <span id="preview_seller_net" class="text-sm font-black text-white mt-1 block">Rp 0</span>
                                <span class="text-[10px] text-indigo-200 font-medium">Diterima utuh oleh Anda</span>
                            </div>
                        </div>

                        <div id="fee_status_hint" class="text-[11px] text-slate-600 mt-3 pt-2.5 border-t border-indigo-100/80 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Aturan Platform: Fee layanan dihitung otomatis dari sistem dan dibebankan kepada pembeli. Penjual menerima hak bersih sesuai harga dasar.</span>
                        </div>
                    </div>
                </div>

                <!-- ======================================================= -->
                <!-- BAGIAN 3: METODE & ESTIMASI WAKTU PENYERAHAN DIGITAL -->
                <!-- ======================================================= -->
                <div class="space-y-5 pt-4 border-t border-slate-200/80">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-200/80">
                        <span class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold border border-indigo-100">3</span>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Penyerahan & Estimasi Durasi Rekber</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Metode Penyerahan -->
                        <div>
                            <label for="delivery_method" class="glass-label">
                                Metode Penyerahan Digital <span class="text-rose-500 font-bold">*</span>
                            </label>
                            <input type="text" id="delivery_method" name="delivery_method"
                                   value="{{ old('delivery_method', $listing->delivery_method) }}"
                                   required maxlength="100"
                                   class="glass-input w-full text-sm @error('delivery_method') border-rose-400 ring-rose-200 @enderror">

                            <!-- Quick Suggestion Chips -->
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                <button type="button" onclick="setDeliveryMethod('Kredensial Akun via Catatan Terenkripsi')"
                                        class="text-[10px] py-1 px-2.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 transition border border-slate-200/60">
                                    + Kredensial Akun
                                </button>
                                <button type="button" onclick="setDeliveryMethod('Lisensi Key / Serial Token')"
                                        class="text-[10px] py-1 px-2.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 transition border border-slate-200/60">
                                    + Lisensi Key
                                </button>
                                <button type="button" onclick="setDeliveryMethod('Transfer In-Game / Party Gift')"
                                        class="text-[10px] py-1 px-2.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 transition border border-slate-200/60">
                                    + Transfer In-Game
                                </button>
                            </div>
                            @error('delivery_method')
                                <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Estimasi Durasi -->
                        <div>
                            <label class="glass-label">
                                Batas Maksimal Penyerahan <span class="text-rose-500 font-bold">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <input type="number" id="estimated_delivery_value" name="estimated_delivery_value"
                                           value="{{ old('estimated_delivery_value', $listing->estimated_delivery_value) }}"
                                           required min="1" max="999"
                                           class="glass-input w-full text-sm font-semibold @error('estimated_delivery_value') border-rose-400 ring-rose-200 @enderror">
                                </div>
                                <div>
                                    <select id="estimated_delivery_unit" name="estimated_delivery_unit" required class="glass-input w-full text-sm @error('estimated_delivery_unit') border-rose-400 ring-rose-200 @enderror">
                                        <option value="MINUTE" {{ old('estimated_delivery_unit', $listing->estimated_delivery_unit) === 'MINUTE' ? 'selected' : '' }}>Menit (MINUTE)</option>
                                        <option value="HOUR" {{ old('estimated_delivery_unit', $listing->estimated_delivery_unit) === 'HOUR' ? 'selected' : '' }}>Jam (HOUR)</option>
                                        <option value="DAY" {{ old('estimated_delivery_unit', $listing->estimated_delivery_unit) === 'DAY' ? 'selected' : '' }}>Hari (DAY)</option>
                                    </select>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">Batas waktu maksimal bagi Anda untuk menyerahkan item digital setelah pembeli membayar.</p>
                            @error('estimated_delivery_value')
                                <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                            @enderror
                            @error('estimated_delivery_unit')
                                <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- BAGIAN 4: STATUS PENAWARAN LISTING -->
                <!-- ========================================== -->
                <div class="space-y-4 pt-4 border-t border-slate-200/80">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-200/80">
                        <span class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold border border-indigo-100">4</span>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Status Publikasi Listing</h2>
                    </div>

                    <div>
                        <label class="glass-label">Pilih Status Penayangan <span class="text-rose-500 font-bold">*</span></label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-1.5">
                            <label class="group flex flex-col p-3.5 rounded-xl border border-slate-200/90 bg-white/80 hover:bg-white hover:border-indigo-300 hover:shadow-xs cursor-pointer transition">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <input type="radio" name="status" value="ACTIVE" {{ old('status', $listing->status) === 'ACTIVE' ? 'checked' : '' }}
                                               class="text-indigo-600 focus:ring-indigo-500 rounded-full">
                                        <span class="text-xs font-bold text-slate-900 group-hover:text-indigo-600 transition">AKTIF</span>
                                    </div>
                                    <span class="glass-badge glass-badge-success text-[9px] py-0.2 px-1.5">Live</span>
                                </div>
                                <span class="text-[11px] text-slate-500 mt-1">Dapat dicari & dibeli langsung.</span>
                            </label>

                            <label class="group flex flex-col p-3.5 rounded-xl border border-slate-200/90 bg-white/80 hover:bg-white hover:border-indigo-300 hover:shadow-xs cursor-pointer transition">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <input type="radio" name="status" value="DRAFT" {{ old('status', $listing->status) === 'DRAFT' ? 'checked' : '' }}
                                               class="text-indigo-600 focus:ring-indigo-500 rounded-full">
                                        <span class="text-xs font-bold text-slate-900 group-hover:text-indigo-600 transition">DRAF</span>
                                    </div>
                                    <span class="glass-badge glass-badge-neutral text-[9px] py-0.2 px-1.5">Privat</span>
                                </div>
                                <span class="text-[11px] text-slate-500 mt-1">Disimpan privat untuk diedit nanti.</span>
                            </label>

                            <label class="group flex flex-col p-3.5 rounded-xl border border-slate-200/90 bg-white/80 hover:bg-white hover:border-indigo-300 hover:shadow-xs cursor-pointer transition">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <input type="radio" name="status" value="CLOSED" {{ old('status', $listing->status) === 'CLOSED' ? 'checked' : '' }}
                                               class="text-indigo-600 focus:ring-indigo-500 rounded-full">
                                        <span class="text-xs font-bold text-slate-900 group-hover:text-indigo-600 transition">DITUTUP</span>
                                    </div>
                                    <span class="glass-badge glass-badge-warning text-[9px] py-0.2 px-1.5">Tutup</span>
                                </div>
                                <span class="text-[11px] text-slate-500 mt-1">Nonaktif dan tidak tampil di pasar.</span>
                            </label>
                        </div>
                        @error('status')
                            <p class="text-rose-600 text-xs mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-200">
                    <a href="{{ route('seller.listings.index') }}" class="glass-btn-secondary text-xs sm:text-sm py-2 px-4">
                        Batal
                    </a>
                    <button type="submit" class="glass-btn-primary text-xs sm:text-sm py-2 px-6 shadow-md shadow-indigo-500/25">
                        Perbarui Penawaran Listing
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function setDeliveryMethod(val) {
        const input = document.getElementById('delivery_method');
        if (input) {
            input.value = val;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const priceDisplay = document.getElementById('price_display');
        const priceHidden = document.getElementById('price');
        const previewBasePrice = document.getElementById('preview_base_price');
        const previewFeeAmount = document.getElementById('preview_fee_amount');
        const previewBuyerTotal = document.getElementById('preview_buyer_total');
        const previewSellerNet = document.getElementById('preview_seller_net');
        const feeStatusHint = document.getElementById('fee_status_hint');
        const form = document.getElementById('edit-listing-form');

        const feePreviewUrl = "{{ route('fee.preview') }}";
        const csrfToken = "{{ csrf_token() }}";

        let debounceTimer = null;

        function formatNumber(num) {
            if (!num && num !== 0) return '0';
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function syncPreview(basePrice, feeAmount, buyerTotal, sellerNet, message = null) {
            if (previewBasePrice) previewBasePrice.textContent = 'Rp ' + formatNumber(basePrice);
            if (previewFeeAmount) previewFeeAmount.textContent = '+ Rp ' + formatNumber(feeAmount);
            if (previewBuyerTotal) previewBuyerTotal.textContent = 'Rp ' + formatNumber(buyerTotal);
            if (previewSellerNet) previewSellerNet.textContent = 'Rp ' + formatNumber(sellerNet);

            if (feeStatusHint && message) {
                feeStatusHint.innerHTML = `<span class="text-amber-600 font-semibold">${message}</span>`;
            }
        }

        async function fetchFeePreview(rawPrice) {
            if (rawPrice < 5000) {
                syncPreview(rawPrice, 0, rawPrice, rawPrice, 'Harga di bawah batas minimum Rp 5.000 untuk transaksi marketplace.');
                return;
            }

            try {
                const response = await fetch(feePreviewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        base_price: rawPrice,
                        source: 'MARKETPLACE'
                    })
                });

                if (!response.ok) {
                    const errData = await response.json().catch(() => ({}));
                    const errMsg = errData.message || 'Nominal tidak valid untuk perhitungan fee.';
                    syncPreview(rawPrice, 0, rawPrice, rawPrice, errMsg);
                    return;
                }

                const result = await response.json();
                if (result.status === 'success' && result.data) {
                    const d = result.data;
                    syncPreview(d.base_price, d.fee_amount, d.buyer_total, d.seller_net, null);
                }
            } catch (err) {
                console.warn('Gagal memuat preview fee:', err);
            }
        }

        // Caret-preserving Rupiah input handler (TC-LS-04)
        function handlePriceInput() {
            const originalVal = priceDisplay.value;
            const originalCursor = priceDisplay.selectionStart || 0;

            const digitsBeforeCursor = originalVal.slice(0, originalCursor).replace(/\D/g, '').length;
            const rawDigits = originalVal.replace(/\D/g, '');

            priceHidden.value = rawDigits;

            if (!rawDigits) {
                priceDisplay.value = '';
                syncPreview(0, 0, 0, 0);
                return;
            }

            const formatted = formatNumber(rawDigits);
            priceDisplay.value = formatted;

            let newCursor = 0;
            let counted = 0;
            for (let i = 0; i < formatted.length; i++) {
                if (/\d/.test(formatted[i])) {
                    counted++;
                }
                if (counted === digitsBeforeCursor) {
                    newCursor = i + 1;
                    break;
                }
            }
            if (digitsBeforeCursor === 0) newCursor = 0;

            priceDisplay.setSelectionRange(newCursor, newCursor);

            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                fetchFeePreview(parseInt(rawDigits, 10));
            }, 300);
        }

        priceDisplay.addEventListener('input', handlePriceInput);

        const initialVal = priceHidden.value || "{{ old('price', (int) $listing->price) }}";
        if (initialVal) {
            const cleanInit = initialVal.toString().replace(/\D/g, '');
            if (cleanInit) {
                priceHidden.value = cleanInit;
                priceDisplay.value = formatNumber(cleanInit);
                fetchFeePreview(parseInt(cleanInit, 10));
            }
        }

        if (form) {
            form.addEventListener('submit', function () {
                if (priceDisplay.value) {
                    priceHidden.value = priceDisplay.value.replace(/\D/g, '');
                }
            });
        }

        // ========================================================
        // MTG-11: Live Preview & Hapus Multiple Foto Baru (Edit Listing)
        // ========================================================
        const imageInput = document.getElementById('images');
        const previewContainer = document.getElementById('images-preview-container');
        const previewGrid = document.getElementById('images-preview-grid');
        const previewCount = document.getElementById('images-preview-count');
        const totalCountEl = document.getElementById('images-total-count');
        const slotSummary = document.getElementById('images-slot-summary');
        const previewFeedback = document.getElementById('images-preview-feedback');
        const clearAllBtn = document.getElementById('btn-clear-all-preview-images');
        const keepCheckboxes = Array.from(document.querySelectorAll('input[name="keep_images[]"]'));

        if (imageInput && previewContainer && previewGrid) {
            const MAX_TOTAL_IMAGES = 4;
            const MAX_FILE_SIZE = 3 * 1024 * 1024;
            const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
            const ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp'];

            let selectedFiles = [];
            let objectUrls = [];

            function formatFileSize(bytes) {
                if (bytes >= 1024 * 1024) {
                    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
                }
                return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            }

            function getFileKey(file) {
                return `${file.name}::${file.size}::${file.lastModified}`;
            }

            function isValidImageFile(file) {
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                const typeOk = file.type ? ALLOWED_TYPES.includes(file.type.toLowerCase()) : false;
                return typeOk || ALLOWED_EXTS.includes(ext);
            }

            function getKeptImagesCount() {
                return keepCheckboxes.filter((cb) => cb.checked).length;
            }

            function getRemainingSlotsForNew() {
                return Math.max(0, MAX_TOTAL_IMAGES - getKeptImagesCount());
            }

            function showFeedback(messages) {
                if (!previewFeedback) return;
                if (!messages || messages.length === 0) {
                    previewFeedback.classList.add('hidden');
                    previewFeedback.textContent = '';
                    return;
                }
                previewFeedback.textContent = messages.join(' ');
                previewFeedback.classList.remove('hidden');
            }

            function revokeObjectUrls() {
                objectUrls.forEach((url) => URL.revokeObjectURL(url));
                objectUrls = [];
            }

            function syncInputFiles() {
                if (typeof DataTransfer !== 'undefined') {
                    const dataTransfer = new DataTransfer();
                    selectedFiles.forEach((file) => dataTransfer.items.add(file));
                    imageInput.files = dataTransfer.files;
                }
            }

            function updateKeepCardVisuals() {
                keepCheckboxes.forEach((cb) => {
                    const card = cb.closest('[data-keep-image-card]');
                    const label = card ? card.querySelector('[data-keep-image-label]') : null;
                    if (!card) return;

                    if (cb.checked) {
                        card.classList.remove('border-rose-200', 'bg-rose-50/40', 'opacity-60');
                        card.classList.add('border-indigo-200', 'bg-white');
                        if (label) {
                            label.textContent = 'Pertahankan';
                            label.classList.remove('text-rose-600');
                            label.classList.add('text-slate-600');
                        }
                    } else {
                        card.classList.remove('border-indigo-200', 'bg-white');
                        card.classList.add('border-rose-200', 'bg-rose-50/40', 'opacity-60');
                        if (label) {
                            label.textContent = 'Akan dihapus';
                            label.classList.remove('text-slate-600');
                            label.classList.add('text-rose-600');
                        }
                    }
                });
            }

            function updateSlotSummary() {
                const kept = getKeptImagesCount();
                const remaining = Math.max(0, MAX_TOTAL_IMAGES - kept - selectedFiles.length);
                const total = kept + selectedFiles.length;

                if (slotSummary) {
                    slotSummary.textContent = remaining > 0
                        ? `Tersisa ${remaining} slot foto tambahan`
                        : (total > MAX_TOTAL_IMAGES ? `Melebihi batas (${total}/4 foto)` : 'Slot foto penuh (4/4)');
                }
                if (previewCount) {
                    previewCount.textContent = String(selectedFiles.length);
                }
                if (totalCountEl) {
                    totalCountEl.textContent = String(total);
                }
            }

            function renderImagePreviews() {
                revokeObjectUrls();
                previewGrid.innerHTML = '';
                updateSlotSummary();

                if (selectedFiles.length === 0) {
                    previewContainer.classList.add('hidden');
                    return;
                }

                previewContainer.classList.remove('hidden');

                selectedFiles.forEach((file, index) => {
                    const objectUrl = URL.createObjectURL(file);
                    objectUrls.push(objectUrl);

                    const card = document.createElement('div');
                    card.className = 'relative rounded-xl overflow-hidden border border-indigo-200/80 bg-white shadow-xs flex flex-col';
                    card.setAttribute('data-cy', 'preview-image-card');

                    const thumbWrap = document.createElement('div');
                    thumbWrap.className = 'relative h-24 w-full bg-slate-100 overflow-hidden';

                    const img = document.createElement('img');
                    img.src = objectUrl;
                    img.alt = file.name;
                    img.className = 'w-full h-full object-cover';
                    thumbWrap.appendChild(img);

                    const badge = document.createElement('span');
                    badge.className = 'absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-md bg-indigo-600/90 text-white text-[10px] font-bold backdrop-blur-xs';
                    badge.textContent = 'Baru #' + (index + 1);
                    thumbWrap.appendChild(badge);

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-rose-600/95 hover:bg-rose-700 text-white flex items-center justify-center shadow-sm transition active:scale-95 cursor-pointer';
                    removeBtn.setAttribute('data-cy', 'btn-remove-preview-image');
                    removeBtn.setAttribute('aria-label', 'Hapus foto baru ' + file.name);
                    removeBtn.title = 'Hapus foto ini sebelum diunggah';
                    removeBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>';
                    removeBtn.addEventListener('click', function () {
                        selectedFiles.splice(index, 1);
                        syncInputFiles();
                        if ((getKeptImagesCount() + selectedFiles.length) <= MAX_TOTAL_IMAGES) {
                            showFeedback([]);
                        }
                        renderImagePreviews();
                    });
                    thumbWrap.appendChild(removeBtn);

                    const metaBar = document.createElement('div');
                    metaBar.className = 'px-2 py-1.5 bg-white border-t border-slate-100 flex items-center justify-between gap-1.5';

                    const nameEl = document.createElement('span');
                    nameEl.className = 'text-[10px] font-medium text-slate-700 truncate';
                    nameEl.title = file.name;
                    nameEl.textContent = file.name;

                    const sizeEl = document.createElement('span');
                    sizeEl.className = 'text-[10px] font-semibold text-slate-400 shrink-0';
                    sizeEl.textContent = formatFileSize(file.size);

                    metaBar.appendChild(nameEl);
                    metaBar.appendChild(sizeEl);

                    card.appendChild(thumbWrap);
                    card.appendChild(metaBar);
                    previewGrid.appendChild(card);
                });
            }

            imageInput.addEventListener('change', function () {
                const incomingFiles = Array.from(imageInput.files || []);
                if (incomingFiles.length === 0) {
                    return;
                }

                const maxNewAllowed = getRemainingSlotsForNew();
                const existingKeys = new Set(selectedFiles.map(getFileKey));
                const warnings = [];
                let exceededLimit = false;

                incomingFiles.forEach((file) => {
                    if (!isValidImageFile(file)) {
                        warnings.push(`File "${file.name}" dilewati karena format harus JPG, PNG, atau WEBP.`);
                        return;
                    }
                    if (file.size > MAX_FILE_SIZE) {
                        warnings.push(`File "${file.name}" melebihi batas maksimal 3 MB dan dilewati.`);
                        return;
                    }
                    if (existingKeys.has(getFileKey(file))) {
                        return;
                    }
                    if (selectedFiles.length >= maxNewAllowed) {
                        exceededLimit = true;
                        return;
                    }

                    selectedFiles.push(file);
                    existingKeys.add(getFileKey(file));
                });

                if (exceededLimit) {
                    const kept = getKeptImagesCount();
                    if (maxNewAllowed === 0) {
                        warnings.push(`Slot foto sudah penuh (${kept} foto lama dipertahankan). Hapus centang pada foto lama jika ingin mengunggah foto baru.`);
                    } else {
                        warnings.push(`Total gabungan foto lama (${kept}) dan foto baru maksimal ${MAX_TOTAL_IMAGES} file. Hanya ${maxNewAllowed} foto baru yang dapat dipilih.`);
                    }
                }

                syncInputFiles();
                showFeedback(warnings);
                renderImagePreviews();
            });

            keepCheckboxes.forEach((cb) => {
                cb.addEventListener('change', function () {
                    updateKeepCardVisuals();
                    const total = getKeptImagesCount() + selectedFiles.length;
                    if (total > MAX_TOTAL_IMAGES) {
                        showFeedback([`Total gabungan foto (${total}) melebihi batas maksimal ${MAX_TOTAL_IMAGES} gambar. Hapus salah satu foto baru di pratinjau atau hapus centang foto lama.`]);
                    } else {
                        showFeedback([]);
                    }
                    updateSlotSummary();
                });
            });

            if (clearAllBtn) {
                clearAllBtn.addEventListener('click', function () {
                    selectedFiles = [];
                    syncInputFiles();
                    showFeedback([]);
                    renderImagePreviews();
                });
            }

            updateKeepCardVisuals();
            updateSlotSummary();
            window.addEventListener('beforeunload', revokeObjectUrls);
        }
    });
</script>
@endsection
