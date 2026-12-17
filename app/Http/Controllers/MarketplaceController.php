<?php

namespace App\Http\Controllers;

use App\Contracts\Services\MarketplaceServiceInterface;
use App\Http\Requests\Marketplace\MarketplaceSearchRequest;
use App\Models\Listing;
use App\Models\ProductVariant;
use App\Services\CatalogCacheService;
use App\Services\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function __construct(
        protected MarketplaceServiceInterface $marketplaceService,
        protected CatalogCacheService $catalogCache,
        protected WishlistService $wishlistService,
    ) {}

    /**
     * Kembalikan daftar varian produk aktif dalam format JSON ter-cache untuk lazy-load UI.
     */
    public function activeVariantsJson(): JsonResponse
    {
        return response()->json([
            'variants' => $this->catalogCache->activeVariantsPayload(),
        ]);
    }

    /**
     * Tampilkan katalog pencarian dan filter listing aktif di Marketplace (3 baris x 4 kolom = 12 item).
     */
    public function index(MarketplaceSearchRequest $request): View
    {
        $validated = $request->validated();
        $listings = $this->marketplaceService->searchListings($validated, 12);

        $categories = $this->catalogCache->activeCategoryTree();

        $hasActiveFilters = ! empty($validated['q'])
            || ! empty($validated['category_id'])
            || ! empty($validated['product_id'])
            || ! empty($validated['variant_id']);

        $totalActiveListings = $hasActiveFilters
            ? Listing::query()->active()->count()
            : $listings->total();

        $wishlistedListingIds = [];
        if ($request->user() !== null && ! $request->user()->isAdmin()) {
            $listingIds = array_map(
                static fn (Listing $item): int => (int) $item->listing_id,
                $listings->items()
            );
            $wishlistedListingIds = $this->wishlistService->getWishlistedListingIdMap($request->user(), $listingIds);
        }

        return view('marketplace.index', [
            'listings' => $listings,
            'categories' => $categories,
            'filters' => $validated,
            'totalActiveListings' => $totalActiveListings,
            'wishlistedListingIds' => $wishlistedListingIds,
        ]);
    }

    /**
     * Tampilkan halaman detail listing publik.
     */
    public function show(Request $request, Listing $listing): View
    {
        // Otorisasi: listing nonaktif hanya boleh dilihat oleh seller pemilik (preview)
        if ($listing->status !== 'ACTIVE') {
            if (! $request->user() || ! $request->user()->can('preview', $listing)) {
                abort(404, 'Listing tidak ditemukan atau sedang tidak aktif.');
            }
        }

        $listing->load(['seller', 'variant.product.category']);

        $period = (string) $request->query('period', '30d');
        $marketStats = $this->marketplaceService->getProductMarketStats($listing->variant_id, $period);

        $isWishlisted = false;
        if ($request->user() !== null && (int) $request->user()->user_id !== (int) $listing->seller_id) {
            $isWishlisted = $this->wishlistService->isWishlisted($request->user(), $listing);
        }

        return view('marketplace.show', [
            'listing' => $listing,
            'marketStats' => $marketStats,
            'isPreview' => $listing->status !== 'ACTIVE',
            'isWishlisted' => $isWishlisted,
        ]);
    }

    /**
     * Tampilkan halaman utama Informasi Pasar Produk (Public Market Statistics).
     */
    public function marketStats(Request $request): View
    {
        $categories = $this->catalogCache->activeCategoryTree();

        $selectedVariantId = $request->query('variant_id') ? (int) $request->query('variant_id') : null;

        if (! $selectedVariantId) {
            $firstVariant = $this->catalogCache->activeVariantsWithProduct()->first();
            $selectedVariantId = $firstVariant?->variant_id;
        }

        $selectedVariant = $selectedVariantId
            ? $this->catalogCache->activeVariantsWithProduct()->firstWhere('variant_id', $selectedVariantId)
                ?? ProductVariant::with('product.category')->find($selectedVariantId)
            : null;

        $period = (string) $request->query('period', '30d');
        $marketStats = $selectedVariantId
            ? $this->marketplaceService->getProductMarketStats($selectedVariantId, $period)
            : [
                'demand' => 0,
                'supply' => 0,
                'active_listings_count' => 0,
                'wts_count' => 0,
                'avg_price' => null,
                'sample_count' => 0,
                'has_price_data' => false,
                'period' => $period,
                'period_label' => '30 Hari Terakhir',
                'period_days' => 30,
            ];

        return view('marketplace.market-stats', [
            'categories' => $categories,
            'selectedVariant' => $selectedVariant,
            'selectedVariantId' => $selectedVariantId,
            'period' => $period,
            'marketStats' => $marketStats,
        ]);
    }
}
