<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\Services\SettlementServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\KeepObligation;
use App\Models\Settlement;
use App\Models\Transaction;
use App\Models\TransactionCancellation;
use App\Models\TransactionExport;
use App\Support\TransactionExportSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminModuleController extends Controller
{
    public function __construct(
        protected SettlementServiceInterface $settlementService
    ) {}

    /**
     * Tampilkan halaman manajemen transaksi, pencairan dana, pengembalian dana, pembatalan, dan kewajiban KEEP.
     * Hanya mengeksekusi query penuh untuk tab yang sedang aktif agar jauh lebih cepat.
     */
    public function transactions(Request $request): View
    {
        $allowedTabs = ['all', 'payout', 'refund', 'cancellations', 'keep'];
        $currentTab = (string) $request->query('tab', '');
        if ($currentTab === '' && $request->filled('keeps_page')) {
            $currentTab = 'keep';
        }
        if (! in_array($currentTab, $allowedTabs, true)) {
            $currentTab = 'all';
        }

        $statusFilter = strtoupper(trim((string) $request->query('status', '')));
        $search = trim((string) $request->query('search', ''));
        $transactionIdFilter = $request->filled('transaction_id') && is_numeric($request->query('transaction_id'))
            ? (int) $request->query('transaction_id')
            : null;

        // Ringkasan KPI dasar dalam 1 query skalar tunggal
        $summaryRow = DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM transactions) as total_transactions,
                (SELECT COUNT(*) FROM keep_obligations WHERE status = 'OPEN') as open_keep_count,
                (SELECT COALESCE(SUM(remaining_amount), 0) FROM keep_obligations WHERE status = 'OPEN') as open_keep_total,
                (SELECT COUNT(*) FROM transaction_cancellations WHERE status = 'REQUESTED') as pending_cancellations_count
        ");

        $txSummary = [
            'total_transactions' => (int) ($summaryRow->total_transactions ?? 0),
            'open_keep_count' => (int) ($summaryRow->open_keep_count ?? 0),
            'open_keep_total' => (float) ($summaryRow->open_keep_total ?? 0),
        ];
        $pendingCancellationsCount = (int) ($summaryRow->pending_cancellations_count ?? 0);

        $payoutCandidates = collect();
        $payoutPreviews = [];
        $refundCandidates = collect();
        $refundPreviews = [];
        $pendingCancellations = collect();
        $keepObligations = collect();
        $recentSettlements = collect();
        $transactions = collect();

        // 1. Tab Pencairan Dana (Payout) vs Badge Count Ringan
        if ($currentTab === 'payout') {
            $payoutCandidates = Transaction::query()
                ->whereNotIn('status', ['COMPLETED', 'REFUNDED', 'CANCELLED', 'WAITING_PAYMENT'])
                ->where(function ($q): void {
                    $q->where('status', 'CONFIRMED')
                        ->orWhereHas('complaint', function ($cq): void {
                            $cq->where('status', 'RESOLVED')->where('decision', 'PAYOUT');
                        });
                })
                ->with([
                    'agreement.buyer',
                    'agreement.seller.activePayoutAccount',
                    'payment',
                    'complaint',
                    'settlement.keepDeductions',
                    'settlement.evidenceFiles',
                    'settlement.attempts',
                ])
                ->latest('transaction_id')
                ->get()
                ->filter(fn (Transaction $tx): bool => $tx->isEligibleForPayout())
                ->values();

            foreach ($payoutCandidates as $tx) {
                $payoutPreviews[$tx->transaction_id] = $this->settlementService->calculatePayoutPreview($tx);
            }

            $payoutQueueCount = $payoutCandidates->count();
        } else {
            $payoutQueueCount = Transaction::query()
                ->whereNotIn('status', ['COMPLETED', 'REFUNDED', 'CANCELLED', 'WAITING_PAYMENT', 'DISPUTED'])
                ->where(function ($q): void {
                    $q->where('status', 'CONFIRMED')
                        ->orWhereHas('complaint', fn ($cq) => $cq->where('status', 'RESOLVED')->where('decision', 'PAYOUT'));
                })
                ->whereDoesntHave('complaint', fn ($cq) => $cq->whereIn('status', ['OPEN', 'REVIEWING']))
                ->whereDoesntHave('settlement', fn ($sq) => $sq->where('status', Settlement::STATUS_COMPLETED))
                ->count();
        }

        // 2. Tab Pengembalian Dana (Refund) vs Badge Count Ringan
        if ($currentTab === 'refund') {
            $refundCandidates = Transaction::query()
                ->whereNotIn('status', ['COMPLETED', 'REFUNDED', 'WAITING_PAYMENT'])
                ->where(function ($q): void {
                    $q->whereHas('complaint', function ($cq): void {
                        $cq->where('status', 'RESOLVED')->where('decision', 'REFUND');
                    })->orWhereHas('cancellations', function ($canQ): void {
                        $canQ->where('stage', TransactionCancellation::STAGE_AFTER_PAYMENT_BEFORE_DELIVERY)
                            ->where('status', TransactionCancellation::STATUS_APPROVED);
                    });
                })
                ->with([
                    'agreement.buyer',
                    'agreement.seller',
                    'payment',
                    'complaint',
                    'cancellations.keepObligation',
                    'settlement.evidenceFiles',
                ])
                ->latest('transaction_id')
                ->get()
                ->filter(fn (Transaction $tx): bool => $tx->isEligibleForRefund())
                ->values();

            foreach ($refundCandidates as $tx) {
                $refundPreviews[$tx->transaction_id] = $this->settlementService->calculateRefundPreview($tx);
            }

            $refundQueueCount = $refundCandidates->count();
        } else {
            $refundQueueCount = Transaction::query()
                ->whereNotIn('status', ['COMPLETED', 'REFUNDED', 'WAITING_PAYMENT', 'DISPUTED'])
                ->where(function ($q): void {
                    $q->whereHas('complaint', fn ($cq) => $cq->where('status', 'RESOLVED')->where('decision', 'REFUND'))
                        ->orWhereHas('cancellations', fn ($canQ) => $canQ
                            ->where('stage', TransactionCancellation::STAGE_AFTER_PAYMENT_BEFORE_DELIVERY)
                            ->where('status', TransactionCancellation::STATUS_APPROVED));
                })
                ->whereDoesntHave('complaint', fn ($cq) => $cq->whereIn('status', ['OPEN', 'REVIEWING']))
                ->whereDoesntHave('settlement', fn ($sq) => $sq->where('status', Settlement::STATUS_COMPLETED))
                ->count();
        }

        // 3. Tab Pengajuan Pembatalan Pasca-Bayar
        if ($currentTab === 'cancellations') {
            $pendingCancellations = TransactionCancellation::query()
                ->where('status', TransactionCancellation::STATUS_REQUESTED)
                ->with([
                    'transaction.agreement.buyer',
                    'transaction.agreement.seller',
                    'transaction.payment',
                    'requestedBy',
                ])
                ->latest('cancellation_id')
                ->get();

            $pendingCancellationsCount = $pendingCancellations->count();
        }

        // 4. Tab Kewajiban KEEP Penjual & Riwayat Penyelesaian Dana
        if ($currentTab === 'keep') {
            $keepObligations = KeepObligation::query()
                ->with([
                    'seller',
                    'cancellation.transaction.agreement',
                    'deductions.settlement',
                ])
                ->latest('keep_obligation_id')
                ->paginate(15, ['*'], 'keeps_page')
                ->withQueryString();

            $recentSettlements = Settlement::query()
                ->with([
                    'transaction.agreement.buyer',
                    'transaction.agreement.seller',
                    'recordedBy',
                    'keepDeductions.keepObligation',
                    'evidenceFiles',
                    'attempts',
                ])
                ->latest('settlement_id')
                ->limit(15)
                ->get();
        }

        // 5. Tab Seluruh Transaksi dengan Filter & Pencarian
        if ($currentTab === 'all') {
            $transactionsQuery = Transaction::query()
                ->with([
                    'agreement.buyer',
                    'agreement.seller',
                    'payment',
                    'settlement',
                    'complaint',
                    'latestCancellation.keepObligation',
                ])
                ->latest('transaction_id');

            if ($transactionIdFilter !== null) {
                $transactionsQuery->where('transaction_id', $transactionIdFilter);
            }

            if ($statusFilter !== '' && $statusFilter !== 'ALL') {
                if ($statusFilter === 'ACTIVE_ESCROW') {
                    $transactionsQuery->whereIn('status', ['PAID', 'DELIVERED', 'CONFIRMED']);
                } elseif ($statusFilter === 'FAILED') {
                    $transactionsQuery->whereHas('settlement', function ($sq): void {
                        $sq->where('status', 'FAILED')
                            ->orWhereHas('attempts', fn ($aq) => $aq->whereIn('status', ['FAILED', 'UNKNOWN']));
                    });
                } elseif (in_array($statusFilter, ['WAITING_PAYMENT', 'PAID', 'DELIVERED', 'CONFIRMED', 'DISPUTED', 'COMPLETED', 'REFUNDED', 'CANCELLED'], true)) {
                    $transactionsQuery->where('status', $statusFilter);
                }
            }

            if ($search !== '') {
                $lowerSearch = mb_strtolower($search);
                $cleanedNumeric = ltrim(str_ireplace(['#tx-', 'tx-', '#trx-', 'trx-', '#'], '', $search));

                $transactionsQuery->where(function ($q) use ($lowerSearch, $cleanedNumeric): void {
                    if (is_numeric($cleanedNumeric)) {
                        $q->where('transaction_id', (int) $cleanedNumeric);
                    }

                    $q->orWhereHas('agreement', function ($aq) use ($lowerSearch): void {
                        $aq->where(DB::raw('LOWER(item_title)'), 'like', "%{$lowerSearch}%")
                            ->orWhereHas('buyer', fn ($bq) => $bq->where(DB::raw('LOWER(username)'), 'like', "%{$lowerSearch}%"))
                            ->orWhereHas('seller', fn ($sq) => $sq->where(DB::raw('LOWER(username)'), 'like', "%{$lowerSearch}%"));
                    });
                });
            }

            $transactions = $transactionsQuery
                ->paginate(15, ['*'], 'tx_page')
                ->withQueryString();
        }

        $recentExports = TransactionExport::query()
            ->with('requester')
            ->latest('export_id')
            ->limit(10)
            ->get();

        return view('admin.transactions.index', [
            'currentTab' => $currentTab,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'transactionIdFilter' => $transactionIdFilter,
            'txSummary' => $txSummary,
            'payoutQueueCount' => $payoutQueueCount,
            'refundQueueCount' => $refundQueueCount,
            'pendingCancellationsCount' => $pendingCancellationsCount,
            'payoutCandidates' => $payoutCandidates,
            'payoutPreviews' => $payoutPreviews,
            'refundCandidates' => $refundCandidates,
            'refundPreviews' => $refundPreviews,
            'pendingCancellations' => $pendingCancellations,
            'keepObligations' => $keepObligations,
            'recentSettlements' => $recentSettlements,
            'transactions' => $transactions,
            'recentExports' => $recentExports,
            'exportColumnGroups' => TransactionExportSchema::groups(),
            'exportPresets' => TransactionExportSchema::presets(),
            'exportStatusOptions' => TransactionExportSchema::statusOptions(),
        ]);
    }

    /**
     * Tampilkan halaman manajemen pengguna dan moderasi akun.
     */
    public function users(Request $request): View
    {
        return app(AdminUserModerationController::class)->index($request);
    }

    /**
     * Tampilkan riwayat audit log aktivitas administratif dan operasional.
     */
    public function auditLogs(Request $request): View
    {
        $query = AuditLog::with('actor')->latest('log_id');

        if ($request->filled('action')) {
            $query->where('action', (string) $request->query('action'));
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', (string) $request->query('entity_type'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $lowerSearch = mb_strtolower($search);

            $matchingActionCodes = [];
            foreach (AuditLog::actionLabelMap() as $code => $label) {
                if (str_contains(mb_strtolower($label), $lowerSearch)) {
                    $matchingActionCodes[] = $code;
                }
            }

            $matchingEntityCodes = [];
            foreach (AuditLog::entityTypeLabelMap() as $code => $label) {
                if (str_contains(mb_strtolower($label), $lowerSearch)) {
                    $matchingEntityCodes[] = $code;
                }
            }

            $query->where(function ($q) use ($lowerSearch, $search, $matchingActionCodes, $matchingEntityCodes): void {
                $q->where(DB::raw('LOWER(action)'), 'like', "%{$lowerSearch}%")
                    ->orWhere(DB::raw('LOWER(entity_type)'), 'like', "%{$lowerSearch}%")
                    ->orWhereHas('actor', function ($aq) use ($lowerSearch): void {
                        $aq->where(DB::raw('LOWER(username)'), 'like', "%{$lowerSearch}%")
                            ->orWhere(DB::raw('LOWER(email)'), 'like', "%{$lowerSearch}%");
                    });

                if (! empty($matchingActionCodes)) {
                    $q->orWhereIn('action', $matchingActionCodes);
                }

                if (! empty($matchingEntityCodes)) {
                    $q->orWhereIn('entity_type', $matchingEntityCodes);
                }

                if (is_numeric($search)) {
                    $q->orWhere('entity_id', (int) $search);
                }
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->query('date_to'));
        }

        $auditLogs = $query->paginate(20)->withQueryString();

        $cachedActions = Cache::get('mt:admin:audit:actions:v1');
        if (! is_array($cachedActions)) {
            $cachedActions = AuditLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action')
                ->all();
            Cache::put('mt:admin:audit:actions:v1', $cachedActions, 60);
        }
        $availableActions = collect($cachedActions);

        $cachedEntityTypes = Cache::get('mt:admin:audit:entity_types:v1');
        if (! is_array($cachedEntityTypes)) {
            $cachedEntityTypes = AuditLog::query()
                ->select('entity_type')
                ->distinct()
                ->orderBy('entity_type')
                ->pluck('entity_type')
                ->all();
            Cache::put('mt:admin:audit:entity_types:v1', $cachedEntityTypes, 60);
        }
        $availableEntityTypes = collect($cachedEntityTypes);

        // Kompresi 4 query COUNT menjadi 1 query agregasi tunggal
        $todayStart = today()->startOfDay();
        $todayEnd = today()->endOfDay();

        $statsRow = DB::table('audit_logs')
            ->selectRaw(
                "COUNT(*) as total_all,
                 SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as today_count,
                 SUM(CASE WHEN entity_type IN ('settlement', 'settlements', 'settlement_attempt', 'transaction', 'transactions', 'transaction_cancellation', 'transaction_export', 'transaction_exports') THEN 1 ELSE 0 END) as financial_count,
                 SUM(CASE WHEN entity_type IN ('account_reports', 'account_report', 'user', 'users', 'product_category', 'product', 'product_variant') THEN 1 ELSE 0 END) as moderation_and_catalog_count",
                [$todayStart, $todayEnd]
            )
            ->first();

        $auditStats = [
            'total_all' => (int) ($statsRow->total_all ?? 0),
            'today_count' => (int) ($statsRow->today_count ?? 0),
            'financial_count' => (int) ($statsRow->financial_count ?? 0),
            'moderation_and_catalog_count' => (int) ($statsRow->moderation_and_catalog_count ?? 0),
        ];

        return view('admin.audit_logs.index', [
            'auditLogs' => $auditLogs,
            'auditStats' => $auditStats,
            'availableActions' => $availableActions,
            'availableEntityTypes' => $availableEntityTypes,
            'currentAction' => $request->query('action'),
            'currentEntityType' => $request->query('entity_type'),
            'currentSearch' => $request->query('search'),
            'currentDateFrom' => $request->query('date_from'),
            'currentDateTo' => $request->query('date_to'),
        ]);
    }
}
