<?php

namespace App\Http\Controllers;

use App\Contracts\Services\PaymentServiceInterface;
use App\Enums\TransactionStatus;
use App\Models\KeepObligation;
use App\Models\ProductVariant;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class TransactionController extends Controller
{
    public function __construct(
        protected PaymentServiceInterface $paymentService
    ) {}

    /**
     * Tampilkan riwayat daftar transaksi pengguna (sebagai pembeli maupun penjual).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $role = (string) $request->query('role', 'all');
        $status = $request->query('status');

        try {
            $this->paymentService->evaluateOverduePaymentsForUser($user);
        } catch (Throwable) {
            // Jangan gagalkan render daftar transaksi apabila gateway eksternal terkendala
        }

        $query = Transaction::query()
            ->whereHas('agreement', function ($q) use ($user, $role): void {
                if ($role === 'buyer') {
                    $q->where('buyer_id', $user->user_id);
                } elseif ($role === 'seller') {
                    $q->where('seller_id', $user->user_id);
                } else {
                    $q->where(function ($sub) use ($user): void {
                        $sub->where('buyer_id', $user->user_id)
                            ->orWhere('seller_id', $user->user_id);
                    });
                }
            })
            ->with([
                'agreement.buyer',
                'agreement.seller',
                'agreement.variant',
                'listing',
                'payment',
            ])
            ->latest('transaction_id');

        if ($status && is_string($status) && TransactionStatus::tryFrom($status)) {
            $query->where('status', $status);
        }

        $transactions = $query->paginate(10)->withQueryString();
        $availableVariants = ProductVariant::with(['product.category'])
            ->where('is_active', true)
            ->get();

        return view('transactions.index', [
            'transactions' => $transactions,
            'currentRole' => $role,
            'currentStatus' => $status,
            'user' => $user,
            'availableVariants' => $availableVariants,
        ]);
    }

    /**
     * Tampilkan lembar kesepakatan (Agreement Snapshot) dan rincian transaksi.
     */
    public function show(Request $request, Transaction $transaction): View
    {
        $user = $request->user();
        $agreement = $transaction->agreement;

        // Otorisasi ketat: hanya Buyer, Seller, atau Admin yang berhak melihat rincian
        if (! $agreement || ($user->user_id !== $agreement->buyer_id && $user->user_id !== $agreement->seller_id && ! $user->isAdmin())) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat lembar kesepakatan transaksi ini.');
        }

        // Evaluasi otomatis (lazy evaluation) batas waktu pembayaran & sinkronisasi gateway jika masih WAITING_PAYMENT
        if ($transaction->status === TransactionStatus::WAITING_PAYMENT) {
            try {
                $this->paymentService->evaluateLazyPaymentDeadline($transaction);
                $transaction->refresh();
            } catch (Throwable) {
                // Jangan gagalkan render jika gateway eksternal sedang mengalami kendala
            }
        }

        $relations = [
            'agreement.buyer',
            'agreement.seller',
            'agreement.variant.product.category',
            'agreement.conversation',
            'listing',
            'payment',
            'settlement.keepDeductions.keepObligation.cancellation',
            'settlement.evidenceFiles',
            'settlement.recordedBy',
            'complaint.responses.responder',
            'complaint.responses.evidenceFiles',
            'complaint.evidenceFiles',
            'complaint.decidedBy',
            'complaint.raisedBy',
            'statusHistories.changedBy',
            'evidenceFiles',
            'deadlineEvents.grantedBy',
            'cancellations.requestedBy',
            'cancellations.reviewedBy',
            'cancellations.keepObligation.deductions.settlement',
        ];

        if (Schema::hasTable('settlement_attempts')) {
            $relations[] = 'settlement.attempts';
        }

        $transaction->load($relations);

        $isBuyer = $user->user_id === $agreement->buyer_id;
        $isSeller = $user->user_id === $agreement->seller_id;
        $isAdmin = $user->isAdmin();

        $latestCancellation = $transaction->cancellations->sortByDesc('cancellation_id')->first();
        $hasPendingCancellation = $transaction->cancellations->where('status', 'REQUESTED')->isNotEmpty();

        $sellerKeepObligations = ($isSeller || $isAdmin)
            ? KeepObligation::query()
                ->where('seller_id', $agreement->seller_id)
                ->with(['cancellation.transaction', 'deductions.settlement'])
                ->orderByRaw("CASE WHEN status = 'OPEN' THEN 0 ELSE 1 END")
                ->latest('keep_obligation_id')
                ->get()
            : collect();

        return view('transactions.show', [
            'transaction' => $transaction,
            'agreement' => $agreement,
            'isBuyer' => $isBuyer,
            'isSeller' => $isSeller,
            'isAdmin' => $isAdmin,
            'latestCancellation' => $latestCancellation,
            'hasPendingCancellation' => $hasPendingCancellation,
            'sellerKeepObligations' => $sellerKeepObligations,
        ]);
    }
}
