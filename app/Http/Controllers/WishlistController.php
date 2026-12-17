<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class WishlistController extends Controller
{
    public function __construct(
        protected WishlistService $wishlistService,
    ) {}

    /**
     * Tampilkan halaman daftar produk tersimpan (Wishlist) milik pengguna.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $rawStatus = (string) $request->query('status', 'all');
        $statusFilter = in_array($rawStatus, ['available', 'unavailable'], true) ? $rawStatus : 'all';

        $wishlists = $this->wishlistService->getUserWishlist(
            $user,
            $statusFilter === 'all' ? null : $statusFilter,
            12
        );

        $summary = $this->wishlistService->getUserWishlistSummary($user);

        return view('wishlist.index', [
            'wishlists' => $wishlists,
            'statusFilter' => $statusFilter,
            'summary' => $summary,
        ]);
    }

    /**
     * Tambah atau hapus produk pada daftar tersimpan (toggle).
     */
    public function toggle(Request $request, Listing $listing): JsonResponse|RedirectResponse
    {
        try {
            $result = $this->wishlistService->toggle($request->user(), $listing);

            if ($request->expectsJson()) {
                return response()->json($result);
            }

            return back()->with($result['saved'] ? 'success' : 'info', $result['message']);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('warning', $e->getMessage());
        }
    }

    /**
     * Hapus produk tertentu dari daftar tersimpan milik pengguna.
     */
    public function destroy(Request $request, Listing $listing): JsonResponse|RedirectResponse
    {
        $result = $this->wishlistService->remove($request->user(), $listing);

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return redirect()
            ->route('wishlist.index', array_filter(['status' => $request->query('status')]))
            ->with('info', $result['message']);
    }
}
