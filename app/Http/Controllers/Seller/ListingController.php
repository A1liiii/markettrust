<?php

namespace App\Http\Controllers\Seller;

use App\Contracts\Services\MarketplaceServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\StoreListingRequest;
use App\Http\Requests\Seller\UpdateListingRequest;
use App\Models\Listing;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\CatalogCacheService;
use App\Services\SupabaseStorageService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(
        protected SupabaseStorageService $storageService,
        protected CatalogCacheService $catalogCache,
    ) {}

    /**
     * Tampilkan daftar listing milik seller yang sedang login.
     */
    public function index(Request $request): View
    {
        $sellerId = $request->user()->user_id;

        // Metrik Ringkasan Khusus Seller ini (1 query GROUP BY)
        $statusCounts = Listing::query()
            ->where('seller_id', $sellerId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $activeListings = (int) ($statusCounts['ACTIVE'] ?? 0);
        $draftListings = (int) ($statusCounts['DRAFT'] ?? 0);
        $closedListings = (int) ($statusCounts['CLOSED'] ?? 0);
        $totalListings = $activeListings + $draftListings + $closedListings;

        // Query listing dengan filter
        $query = Listing::with(['variant.product.category'])
            ->where('seller_id', $sellerId)
            ->latest('listing_id');

        $statusFilter = $request->query('status');
        if (in_array($statusFilter, ['ACTIVE', 'DRAFT', 'CLOSED'], true)) {
            $query->where('status', $statusFilter);
        }

        $search = $request->query('q');
        $query->searchKeyword($search);

        $listings = $query->paginate(12)->withQueryString();

        return view('seller.listings.index', [
            'listings' => $listings,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'totalListings' => $totalListings,
            'activeListings' => $activeListings,
            'draftListings' => $draftListings,
            'closedListings' => $closedListings,
        ]);
    }

    /**
     * Tampilkan formulir untuk membuat listing baru.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Listing::class);

        $categories = $this->catalogCache->activeCategoryTree();

        $submissionToken = (string) Str::uuid();

        return view('seller.listings.create', [
            'categories' => $categories,
            'submissionToken' => $submissionToken,
        ]);
    }

    /**
     * Simpan penawaran listing baru ke database dengan proteksi submit ganda (idempotency).
     */
    public function store(StoreListingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $sellerId = $request->user()->user_id;
        $data['seller_id'] = $sellerId;

        $token = $request->input('submission_token');
        $tokenCacheKey = $token ? "listing_token_processed_{$sellerId}_{$token}" : null;

        // 1. Idempotency Token Guard: Mencegah form instance yang sama diproses ganda
        if ($tokenCacheKey !== null && Cache::has($tokenCacheKey)) {
            return redirect()->route('seller.listings.index')
                ->with('success', 'Penawaran listing baru berhasil dipublikasikan.');
        }

        // 2. Atomic Lock Per Seller & Payload Hash: Mencegah request ganda serentak
        $payloadSignature = md5((string) json_encode([
            $data['variant_id'] ?? null,
            $data['title'] ?? null,
            $data['description'] ?? null,
            round((float) ($data['price'] ?? 0), 2),
            $data['delivery_method'] ?? null,
            $data['estimated_delivery_value'] ?? null,
            $data['estimated_delivery_unit'] ?? null,
            $data['status'] ?? null,
        ]));
        $lockKey = "seller_listing_store_{$sellerId}_{$payloadSignature}";

        $lock = Cache::lock($lockKey, 30);
        $newUploadedUrls = [];
        $lockAcquired = false;

        try {
            $lock->block(10);
            $lockAcquired = true;

            if ($tokenCacheKey !== null && Cache::has($tokenCacheKey)) {
                return redirect()->route('seller.listings.index')
                    ->with('success', 'Penawaran listing baru berhasil dipublikasikan.');
            }

            // 3. Database Deduplication Guard (60 detik) sebelum upload file agar tidak ada unggahan ganda
            if ($this->findRecentDuplicateListing($sellerId, $data) !== null) {
                if ($tokenCacheKey !== null) {
                    Cache::put($tokenCacheKey, true, now()->addMinutes(30));
                }

                return redirect()->route('seller.listings.index')
                    ->with('success', 'Penawaran listing baru berhasil dipublikasikan.');
            }

            // Unggah gambar jika ada
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    if ($file instanceof UploadedFile && count($newUploadedUrls) < 4) {
                        $newUploadedUrls[] = $this->storageService->uploadFile($file);
                    }
                }
            }

            // Hapus field non-database sebelum penyimpanan
            unset($data['submission_token'], $data['images']);
            $data['image_urls'] = ! empty($newUploadedUrls) ? array_values($newUploadedUrls) : null;

            // 4. Serialisasi tingkat database per seller + re-check deduplikasi untuk keamanan multi-instance
            $isDuplicate = DB::transaction(function () use ($sellerId, $data): bool {
                User::query()
                    ->where('user_id', $sellerId)
                    ->lockForUpdate()
                    ->first();

                if ($this->findRecentDuplicateListing($sellerId, $data) !== null) {
                    return true;
                }

                Listing::create($data);

                return false;
            });

            if ($isDuplicate) {
                foreach ($newUploadedUrls as $url) {
                    $this->storageService->deleteFile($url);
                }
            } else {
                $this->catalogCache->forgetUserHasListings($sellerId);
            }

            if ($tokenCacheKey !== null) {
                Cache::put($tokenCacheKey, true, now()->addMinutes(30));
            }
        } catch (LockTimeoutException) {
            return redirect()->route('seller.listings.index')
                ->with('warning', 'Permintaan Anda sedang diproses. Mohon periksa daftar listing Anda.');
        } catch (\Throwable $e) {
            // Rollback gambar yang sudah terunggah jika gagal simpan
            foreach ($newUploadedUrls as $url) {
                $this->storageService->deleteFile($url);
            }

            return back()->withInput()->withErrors([
                'images' => 'Gagal memproses atau mengunggah lampiran foto: '.$e->getMessage().'. Silakan periksa file dan coba kembali.',
            ]);
        } finally {
            if ($lockAcquired) {
                optional($lock)->release();
            }
        }

        return redirect()->route('seller.listings.index')
            ->with('success', 'Penawaran listing baru berhasil dipublikasikan.');
    }

    /**
     * Cari listing identik milik seller yang baru saja dibuat dalam jendela 60 detik
     * untuk mencegah duplikasi akibat spam submit atau multi-instance cache miss.
     *
     * @param  array<string, mixed>  $data
     */
    protected function findRecentDuplicateListing(int $sellerId, array $data): ?Listing
    {
        return Listing::query()
            ->where('seller_id', $sellerId)
            ->where('variant_id', (int) $data['variant_id'])
            ->where('title', (string) $data['title'])
            ->where('description', (string) $data['description'])
            ->where('price', round((float) $data['price'], 2))
            ->where('delivery_method', (string) $data['delivery_method'])
            ->where('estimated_delivery_value', (int) $data['estimated_delivery_value'])
            ->where('estimated_delivery_unit', (string) $data['estimated_delivery_unit'])
            ->where('status', (string) $data['status'])
            ->where('created_at', '>=', now()->subSeconds(60))
            ->latest('listing_id')
            ->first();
    }

    /**
     * Tampilkan formulir untuk mengedit listing milik seller.
     */
    public function edit(Request $request, Listing $listing): View
    {
        Gate::authorize('update', $listing);

        $categories = ProductCategory::with(['products' => function ($pq) {
            $pq->where('is_active', true)->with(['variants' => function ($vq) {
                $vq->orderBy('variant_name');
            }])->orderBy('product_name');
        }])
            ->where('is_active', true)
            ->orderBy('category_name')
            ->get();

        $listing->load(['variant.product.category']);

        return view('seller.listings.edit', [
            'listing' => $listing,
            'categories' => $categories,
        ]);
    }

    /**
     * Perbarui data penawaran listing milik seller.
     */
    public function update(UpdateListingRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $data = $request->validated();
        $existingImages = $listing->all_image_urls;

        // 1. Gambar lama yang secara eksplisit dipertahankan
        $keepImages = $request->input('keep_images', []);
        $finalImages = [];
        if (is_array($keepImages)) {
            foreach ($keepImages as $url) {
                if (in_array($url, $existingImages, true)) {
                    $finalImages[] = $url;
                }
            }
        }

        // 2. Unggah gambar baru
        $newUploadedUrls = [];
        if ($request->hasFile('images')) {
            try {
                foreach ($request->file('images') as $file) {
                    if ($file instanceof UploadedFile && (count($finalImages) + count($newUploadedUrls)) < 4) {
                        $newUploadedUrls[] = $this->storageService->uploadFile($file);
                    }
                }
            } catch (\Throwable $e) {
                // Rollback gambar baru yang baru terunggah jika error
                foreach ($newUploadedUrls as $url) {
                    $this->storageService->deleteFile($url);
                }

                return back()->withInput()->withErrors([
                    'images' => 'Gagal mengunggah foto tambahan: '.$e->getMessage().'. Silakan coba kembali.',
                ]);
            }
        }

        // 3. Hapus gambar yang dibuang dari storage setelah upload baru sukses
        $discardedImages = array_diff($existingImages, $finalImages);
        foreach ($discardedImages as $discardedUrl) {
            $this->storageService->deleteFile($discardedUrl);
        }

        $allImages = array_merge($finalImages, $newUploadedUrls);

        unset($data['images'], $data['keep_images']);
        $data['image_urls'] = ! empty($allImages) ? array_values($allImages) : null;

        $listing->update($data);

        return redirect()->route('seller.listings.index')
            ->with('success', "Penawaran listing '{$listing->title}' berhasil diperbarui.");
    }

    /**
     * Tampilkan pratinjau listing privat milik seller.
     */
    public function preview(Request $request, Listing $listing): View
    {
        Gate::authorize('preview', $listing);

        $listing->load(['seller', 'variant.product.category']);

        $period = (string) $request->query('period', '30d');
        $marketStats = app(MarketplaceServiceInterface::class)
            ->getProductMarketStats($listing->variant_id, $period);

        return view('marketplace.show', [
            'listing' => $listing,
            'marketStats' => $marketStats,
            'isPreview' => true,
        ]);
    }

    /**
     * Alihkan status listing antara AKTIF dan DITUTUP.
     */
    public function toggleStatus(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $newStatus = $listing->status === 'ACTIVE' ? 'CLOSED' : 'ACTIVE';
        $listing->update(['status' => $newStatus]);

        $label = $newStatus === 'ACTIVE' ? 'diaktifkan kembali' : 'ditutup';

        return redirect()->route('seller.listings.index')
            ->with('success', "Listing '{$listing->title}' berhasil {$label}.");
    }
}
