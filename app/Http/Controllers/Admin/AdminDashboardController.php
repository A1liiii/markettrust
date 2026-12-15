<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\AccountReport;
use App\Models\Complaint;
use App\Models\Listing;
use App\Models\Transaction;
use App\Models\TransactionStatusHistory;
use App\Services\CatalogCacheService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Tampilkan halaman Overview & Analitik Dashboard Admin lengkap.
     */
    public function index(Request $request): View|JsonResponse
    {
        $period = $this->normalizePeriod((string) $request->query('period', '30d'));

        if ($request->wantsJson()) {
            return response()->json($this->getAnalyticsData($period));
        }

        // 1. Ringkasan KPI & Finansial Teragregasi (Cache 30 detik, hanya ~7 query agregasi)
        $summary = Cache::remember(CatalogCacheService::KEY_DASHBOARD_SUMMARY, 30, fn (): array => $this->buildSummaryMetrics());

        // 2. Antrean Tindakan Admin (Selalu real-time, LIMIT kecil)
        $urgentPaymentDeadlines = Transaction::where('status', TransactionStatus::WAITING_PAYMENT->value)
            ->whereNotNull('payment_due_at')
            ->with(['agreement.buyer', 'agreement.seller', 'listing'])
            ->orderBy('payment_due_at')
            ->take(4)
            ->get();

        $urgentDeliveryDeadlines = Transaction::where('status', TransactionStatus::PAID->value)
            ->whereNotNull('delivery_due_at')
            ->with(['agreement.buyer', 'agreement.seller', 'listing'])
            ->orderBy('delivery_due_at')
            ->take(4)
            ->get();

        $urgentConfirmationDeadlines = Transaction::where('status', TransactionStatus::DELIVERED->value)
            ->whereNotNull('confirmation_due_at')
            ->with(['agreement.buyer', 'agreement.seller', 'listing'])
            ->orderBy('confirmation_due_at')
            ->take(4)
            ->get();

        $waitingPayoutActionList = Transaction::where('status', TransactionStatus::CONFIRMED->value)
            ->with(['agreement.buyer', 'agreement.seller', 'settlement'])
            ->latest('updated_at')
            ->take(5)
            ->get();

        $activeComplaints = Complaint::whereIn('status', ['OPEN', 'REVIEWING'])
            ->with(['transaction.agreement.buyer', 'transaction.agreement.seller', 'raisedBy'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $pendingAccountReports = AccountReport::whereIn('status', ['OPEN', 'REVIEWING'])
            ->with(['reportedUser', 'reporter', 'transaction'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $totalActionQueueCount = $urgentPaymentDeadlines->count()
            + $urgentDeliveryDeadlines->count()
            + $urgentConfirmationDeadlines->count()
            + $waitingPayoutActionList->count()
            + $activeComplaints->count()
            + $pendingAccountReports->count();

        // 3. Data Stream Aktivitas Terkini
        $recentStatusHistories = TransactionStatusHistory::with(['transaction.agreement.buyer', 'transaction.agreement.seller', 'changedBy'])
            ->latest('changed_at')
            ->take(8)
            ->get();

        $recentTransactions = Transaction::with(['agreement.buyer', 'agreement.seller', 'listing'])
            ->latest('transaction_id')
            ->take(6)
            ->get();

        $recentListings = Listing::with(['seller', 'variant.product'])
            ->latest('listing_id')
            ->take(5)
            ->get();

        return view('admin.dashboard', array_merge($summary, [
            // Antrean Tindakan Admin
            'urgentPaymentDeadlines' => $urgentPaymentDeadlines,
            'urgentDeliveryDeadlines' => $urgentDeliveryDeadlines,
            'urgentConfirmationDeadlines' => $urgentConfirmationDeadlines,
            'waitingPayoutActionList' => $waitingPayoutActionList,
            'activeComplaints' => $activeComplaints,
            'pendingAccountReports' => $pendingAccountReports,
            'totalActionQueueCount' => $totalActionQueueCount,

            // Stream Aktivitas & Listing
            'recentStatusHistories' => $recentStatusHistories,
            'recentTransactions' => $recentTransactions,
            'recentListings' => $recentListings,

            // 5 Chart Analitik dimuat lazy-load via GET /admin/analytics agar halaman awal tampil instan
            'analyticsData' => null,
            'currentPeriod' => $period,
        ]));
    }

    /**
     * Endpoint API JSON untuk data 5 chart analitik dengan filter periode dinamis.
     */
    public function analytics(Request $request): JsonResponse
    {
        $period = $this->normalizePeriod((string) $request->query('period', '30d'));

        return response()->json($this->getAnalyticsData($period));
    }

    /**
     * Bangun seluruh metrik KPI, finansial, dan inventaris menggunakan 7 query agregasi terkompresi.
     *
     * @return array<string, int|float>
     */
    private function buildSummaryMetrics(): array
    {
        // 1. Komposisi status transaksi (1 query GROUP BY menggantikan 10 query COUNT)
        $txStatusCounts = DB::table('transactions')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $waitingPaymentTransactions = (int) ($txStatusCounts['WAITING_PAYMENT'] ?? 0) + (int) ($txStatusCounts['PENDING_PAYMENT'] ?? 0);
        $waitingDeliveryTransactions = (int) ($txStatusCounts['PAID'] ?? 0);
        $waitingConfirmationTransactions = (int) ($txStatusCounts['DELIVERED'] ?? 0);
        $waitingPayoutTransactions = (int) ($txStatusCounts['CONFIRMED'] ?? 0);
        $completedTransactions = (int) ($txStatusCounts['COMPLETED'] ?? 0);
        $disputedTransactions = (int) ($txStatusCounts['DISPUTED'] ?? 0);
        $cancelledTransactions = (int) ($txStatusCounts['CANCELLED'] ?? 0) + (int) ($txStatusCounts['REFUNDED'] ?? 0);

        $activeEscrowTransactions = $waitingDeliveryTransactions + $waitingConfirmationTransactions + $waitingPayoutTransactions;
        $inEscrowTransactions = $activeEscrowTransactions > 0
            ? $activeEscrowTransactions
            : (int) ($txStatusCounts['IN_ESCROW'] ?? 0);

        $totalTransactions = (int) $txStatusCounts->sum();
        $pendingPaymentTransactions = $waitingPaymentTransactions;

        // 2. Agregasi finansial Agreement + Transaction (1 query JOIN + CASE WHEN menggantikan 8 query SUM)
        $financialRow = DB::table('agreements')
            ->leftJoin('transactions', 'transactions.agreement_id', '=', 'agreements.agreement_id')
            ->selectRaw("
                COALESCE(SUM(agreements.buyer_total), 0) as total_gross_volume,
                COALESCE(SUM(agreements.fee_amount), 0) as total_fee_all,
                COALESCE(SUM(CASE WHEN transactions.status IN ('PAID', 'DELIVERED', 'DISPUTED', 'IN_ESCROW') THEN agreements.buyer_total ELSE 0 END), 0) as escrow_held_amount,
                COALESCE(SUM(CASE WHEN transactions.status IN ('IN_ESCROW', 'PAYMENT_VERIFIED', 'DELIVERY_SUBMITTED', 'PAID', 'DELIVERED') THEN agreements.buyer_total ELSE 0 END), 0) as active_escrow_volume_fallback,
                COALESCE(SUM(CASE WHEN transactions.status = 'CONFIRMED' THEN agreements.seller_net ELSE 0 END), 0) as waiting_payout_amount,
                COALESCE(SUM(CASE WHEN transactions.status = 'COMPLETED' THEN agreements.seller_net ELSE 0 END), 0) as completed_seller_net,
                COALESCE(SUM(CASE WHEN transactions.status = 'COMPLETED' THEN agreements.fee_amount ELSE 0 END), 0) as completed_fee_revenue,
                COALESCE(SUM(CASE WHEN transactions.status = 'REFUNDED' THEN agreements.buyer_total ELSE 0 END), 0) as refunded_buyer_total
            ")
            ->first();

        // 3. Agregasi Settlement (1 query GROUP BY menggantikan 4 query)
        $settlementAggs = DB::table('settlements')
            ->selectRaw('settlement_type, status, COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('settlement_type', 'status')
            ->get();

        $failedPayoutsTransactions = 0;
        $completedPayoutAmount = 0.0;
        $refundProcessedAmount = 0.0;

        foreach ($settlementAggs as $row) {
            if ($row->status === 'FAILED') {
                $failedPayoutsTransactions += (int) $row->total_count;
            }
            if ($row->settlement_type === 'PAYOUT' && $row->status === 'COMPLETED') {
                $completedPayoutAmount += (float) $row->total_amount;
            }
            if ($row->settlement_type === 'REFUND' && $row->status === 'COMPLETED') {
                $refundProcessedAmount += (float) $row->total_amount;
            }
        }

        $totalGrossVolume = (float) ($financialRow->total_gross_volume ?? 0);
        $escrowHeldAmount = (float) ($financialRow->escrow_held_amount ?? 0);
        $waitingPayoutAmount = (float) ($financialRow->waiting_payout_amount ?? 0);

        if ($completedPayoutAmount <= 0) {
            $completedPayoutAmount = (float) ($financialRow->completed_seller_net ?? 0);
        }

        $completedFeeRevenue = (float) ($financialRow->completed_fee_revenue ?? 0);
        $totalFeeRevenue = $completedFeeRevenue > 0
            ? $completedFeeRevenue
            : (float) ($financialRow->total_fee_all ?? 0);

        if ($refundProcessedAmount <= 0) {
            $refundProcessedAmount = (float) ($financialRow->refunded_buyer_total ?? 0);
        }

        $activeEscrowVolume = $escrowHeldAmount > 0
            ? $escrowHeldAmount
            : (float) ($financialRow->active_escrow_volume_fallback ?? 0);

        $successRate = $totalTransactions > 0
            ? round(($completedTransactions / $totalTransactions) * 100, 1)
            : 100.0;

        // 4. Metrik Pengguna (1 query GROUP BY menggantikan 3 query)
        $userStatusCounts = DB::table('users')
            ->selectRaw('account_status, COUNT(*) as total')
            ->groupBy('account_status')
            ->pluck('total', 'account_status');

        $totalUsers = (int) $userStatusCounts->sum();
        $activeUsers = (int) ($userStatusCounts['ACTIVE'] ?? 0);
        $suspendedUsers = (int) ($userStatusCounts['SUSPENDED'] ?? 0);

        // 5. Metrik Listing & Total Penjual Aktif (1 query agregasi menggantikan 3 query)
        $listingRow = DB::table('listings')
            ->selectRaw("COUNT(*) as total_listings, SUM(CASE WHEN status = 'ACTIVE' THEN 1 ELSE 0 END) as active_listings, COUNT(DISTINCT seller_id) as total_sellers")
            ->first();

        $totalListings = (int) ($listingRow->total_listings ?? 0);
        $activeListings = (int) ($listingRow->active_listings ?? 0);
        $totalSellers = (int) ($listingRow->total_sellers ?? 0);

        // 6. Metrik Komplain (1 query GROUP BY menggantikan 2 query)
        $complaintCounts = DB::table('complaints')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalComplaints = (int) $complaintCounts->sum();
        $openComplaints = (int) ($complaintCounts['OPEN'] ?? 0);

        // 7. Metrik Katalog & Forum (1 query skalar tunggal menggantikan 4 query)
        $masterRow = DB::selectOne('
            SELECT
                (SELECT COUNT(*) FROM product_categories) as total_categories,
                (SELECT COUNT(*) FROM products) as total_products,
                (SELECT COUNT(*) FROM product_variants) as total_variants,
                (SELECT COUNT(*) FROM forum_posts) as total_forum_posts
        ');

        return [
            'activeEscrowTransactions' => $activeEscrowTransactions,
            'waitingPaymentTransactions' => $waitingPaymentTransactions,
            'waitingDeliveryTransactions' => $waitingDeliveryTransactions,
            'waitingConfirmationTransactions' => $waitingConfirmationTransactions,
            'waitingPayoutTransactions' => $waitingPayoutTransactions,
            'completedTransactions' => $completedTransactions,
            'disputedTransactions' => $disputedTransactions,
            'cancelledTransactions' => $cancelledTransactions,
            'failedPayoutsTransactions' => $failedPayoutsTransactions,
            'totalTransactions' => $totalTransactions,
            'inEscrowTransactions' => $inEscrowTransactions,
            'pendingPaymentTransactions' => $pendingPaymentTransactions,

            'totalGrossVolume' => $totalGrossVolume,
            'escrowHeldAmount' => $escrowHeldAmount,
            'waitingPayoutAmount' => $waitingPayoutAmount,
            'completedPayoutAmount' => $completedPayoutAmount,
            'totalFeeRevenue' => $totalFeeRevenue,
            'refundProcessedAmount' => $refundProcessedAmount,
            'activeEscrowVolume' => $activeEscrowVolume,
            'successRate' => $successRate,

            'totalCategories' => (int) ($masterRow->total_categories ?? 0),
            'totalProducts' => (int) ($masterRow->total_products ?? 0),
            'totalVariants' => (int) ($masterRow->total_variants ?? 0),
            'totalListings' => $totalListings,
            'activeListings' => $activeListings,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'suspendedUsers' => $suspendedUsers,
            'totalSellers' => $totalSellers,
            'totalForumPosts' => (int) ($masterRow->total_forum_posts ?? 0),
            'totalComplaints' => $totalComplaints,
            'openComplaints' => $openComplaints,
        ];
    }

    /**
     * Hitung agregasi data untuk 5 Chart Analitik hanya dalam 3 query SQL + cache 60 detik.
     *
     * @return array<string, mixed>
     */
    private function getAnalyticsData(string $period): array
    {
        return Cache::remember("mt:admin:dashboard:analytics:{$period}:v1", 60, function () use ($period): array {
            $days = match ($period) {
                '7d' => 7,
                '90d' => 90,
                'all' => 365,
                default => 30,
            };

            $startDate = Carbon::today()->subDays($days - 1)->startOfDay();
            $endDate = Carbon::today()->endOfDay();
            $intervalDays = $days <= 14 ? 1 : ($days <= 60 ? 2 : 5);

            // Siapkan bucket interval tren di memori (0 query di dalam loop)
            $buckets = [];
            for ($date = clone $startDate; $date->lte($endDate); $date->addDays($intervalDays)) {
                $chunkStart = (clone $date)->startOfDay();
                $chunkEnd = (clone $date)->addDays($intervalDays - 1)->endOfDay();
                if ($chunkEnd->gt($endDate)) {
                    $chunkEnd = clone $endDate;
                }

                $buckets[] = [
                    'label' => $chunkStart->translatedFormat('d M'),
                    'start_ts' => $chunkStart->getTimestamp(),
                    'end_ts' => $chunkEnd->getTimestamp(),
                    'count' => 0,
                    'gmv' => 0.0,
                ];
            }

            // Query 1: Ambil seluruh transaksi periode sekali jalan (untuk Chart 1, 2, 3, dan waiting payout Chart 5)
            $periodTransactions = DB::table('transactions')
                ->leftJoin('agreements', 'agreements.agreement_id', '=', 'transactions.agreement_id')
                ->whereBetween('transactions.created_at', [$startDate, $endDate])
                ->select(['transactions.created_at', 'transactions.status', 'agreements.buyer_total'])
                ->get();

            $statusCounts = [
                'Menunggu Pembayaran' => 0,
                'Menunggu Pengiriman' => 0,
                'Menunggu Konfirmasi' => 0,
                'Siap Pencairan' => 0,
                'Selesai' => 0,
                'Komplain' => 0,
                'Dibatalkan / Dikembalikan' => 0,
            ];

            $startTimestamp = $startDate->getTimestamp();
            $intervalSeconds = $intervalDays * 86400;
            $maxBucketIdx = count($buckets) - 1;

            foreach ($periodTransactions as $tx) {
                $createdTs = Carbon::parse($tx->created_at)->getTimestamp();
                $bucketIdx = (int) floor(max(0, $createdTs - $startTimestamp) / $intervalSeconds);
                if ($bucketIdx > $maxBucketIdx) {
                    $bucketIdx = $maxBucketIdx;
                }

                $buckets[$bucketIdx]['count']++;
                $buckets[$bucketIdx]['gmv'] += (float) ($tx->buyer_total ?? 0);

                match ((string) $tx->status) {
                    'WAITING_PAYMENT', 'PENDING_PAYMENT' => $statusCounts['Menunggu Pembayaran']++,
                    'PAID' => $statusCounts['Menunggu Pengiriman']++,
                    'DELIVERED' => $statusCounts['Menunggu Konfirmasi']++,
                    'CONFIRMED' => $statusCounts['Siap Pencairan']++,
                    'COMPLETED' => $statusCounts['Selesai']++,
                    'DISPUTED' => $statusCounts['Komplain']++,
                    'CANCELLED', 'REFUNDED' => $statusCounts['Dibatalkan / Dikembalikan']++,
                    default => null,
                };
            }

            $trendLabels = array_column($buckets, 'label');
            $transactionCounts = array_column($buckets, 'count');
            $gmvValues = array_column($buckets, 'gmv');

            $performanceCompleted = $statusCounts['Selesai'];
            $performanceCancelled = $statusCounts['Dibatalkan / Dikembalikan'];
            $performanceDisputed = $statusCounts['Komplain'];
            $payoutWaitingCount = $statusCounts['Siap Pencairan'];

            // Query 2: Tren Komplain & Penyelesaian (1 query CASE WHEN)
            $complaintRow = DB::table('complaints')
                ->where(function ($q) use ($startDate, $endDate): void {
                    $q->whereBetween('created_at', [$startDate, $endDate])
                        ->orWhere(function ($rq) use ($startDate, $endDate): void {
                            $rq->where('status', 'RESOLVED')->whereBetween('updated_at', [$startDate, $endDate]);
                        });
                })
                ->selectRaw(
                    "SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as created_count,
                     SUM(CASE WHEN status = 'RESOLVED' AND updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as resolved_count",
                    [$startDate, $endDate, $startDate, $endDate]
                )
                ->first();

            $complaintsCreated = (int) ($complaintRow->created_count ?? 0);
            $complaintsResolved = (int) ($complaintRow->resolved_count ?? 0);

            // Query 3: Status Pencairan Dana (1 query GROUP BY)
            $payoutSettlementCounts = DB::table('settlements')
                ->where('settlement_type', 'PAYOUT')
                ->where('created_at', '>=', $startDate)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $payoutCompletedCount = (int) ($payoutSettlementCounts['COMPLETED'] ?? 0);
            if ($payoutCompletedCount === 0) {
                $payoutCompletedCount = $performanceCompleted;
            }
            $payoutFailedCount = (int) ($payoutSettlementCounts['FAILED'] ?? 0);

            return [
                'period' => $period,
                'trend' => [
                    'labels' => $trendLabels,
                    'transactions' => $transactionCounts,
                    'gmv' => $gmvValues,
                ],
                'statusComposition' => [
                    'labels' => array_keys($statusCounts),
                    'data' => array_values($statusCounts),
                    'total' => array_sum($statusCounts),
                ],
                'performance' => [
                    'labels' => ['Transaksi Selesai', 'Dibatalkan', 'Komplain'],
                    'data' => [$performanceCompleted, $performanceCancelled, $performanceDisputed],
                ],
                'complaints' => [
                    'labels' => ['Komplain Masuk', 'Terselesaikan'],
                    'data' => [$complaintsCreated, $complaintsResolved],
                ],
                'payouts' => [
                    'labels' => ['Berhasil Dicairkan', 'Menunggu Pencairan', 'Terkendala'],
                    'data' => [$payoutCompletedCount, $payoutWaitingCount, $payoutFailedCount],
                ],
            ];
        });
    }

    private function normalizePeriod(string $period): string
    {
        return in_array($period, ['7d', '30d', '90d', 'all'], true) ? $period : '30d';
    }
}
