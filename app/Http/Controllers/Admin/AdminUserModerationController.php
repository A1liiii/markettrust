<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\Services\AccountModerationServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResolveAccountReportRequest;
use App\Http\Requests\Admin\ReviewAccountReportRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\AccountReport;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminUserModerationController extends Controller
{
    public function __construct(
        protected AccountModerationServiceInterface $moderationService
    ) {}

    /**
     * Tampilkan halaman Manajemen Pengguna (Tab Daftar Pengguna & Tab Laporan Akun).
     */
    public function index(Request $request): View
    {
        $currentTab = (string) $request->query('tab', '');
        if ($currentTab === '') {
            $hasReportParams = $request->filled('status') || $request->filled('reports_page') || $request->filled('search');
            $currentTab = $hasReportParams ? 'reports' : 'users';
        }
        if (! in_array($currentTab, ['users', 'reports'], true)) {
            $currentTab = 'users';
        }

        // Filter Tab 1: Daftar Pengguna (hanya dijalankan saat tab users aktif)
        $accountStatusFilter = strtoupper(trim((string) $request->query('account_status', '')));
        $accountTypeFilter = strtoupper(trim((string) $request->query('account_type', '')));
        $userSearch = trim((string) $request->query('user_search', ''));

        if (! in_array($accountStatusFilter, ['ACTIVE', 'SUSPENDED'], true)) {
            $accountStatusFilter = '';
        }
        if (! in_array($accountTypeFilter, ['USER', 'ADMIN'], true)) {
            $accountTypeFilter = '';
        }

        $users = collect();
        if ($currentTab === 'users') {
            $usersQuery = User::query()
                ->with(['latestReputationStatusEvent'])
                ->withCount(['listings', 'accountReportsReceived'])
                ->withSum('reputationEvents as reputation_points_sum', 'points_delta')
                ->latest('user_id');

            if ($accountStatusFilter !== '') {
                $usersQuery->where('account_status', $accountStatusFilter);
            }

            if ($accountTypeFilter !== '') {
                $usersQuery->where('account_type', $accountTypeFilter);
            }

            if ($userSearch !== '') {
                $lowerUserSearch = mb_strtolower($userSearch);
                $cleanedUserId = ltrim($userSearch, '#@');
                $usersQuery->where(function ($q) use ($lowerUserSearch, $cleanedUserId): void {
                    $q->where(DB::raw('LOWER(username)'), 'like', "%{$lowerUserSearch}%")
                        ->orWhere(DB::raw('LOWER(email)'), 'like', "%{$lowerUserSearch}%");

                    if (is_numeric($cleanedUserId)) {
                        $q->orWhere('user_id', (int) $cleanedUserId);
                    }
                });
            }

            $users = $usersQuery->paginate(15, ['*'], 'users_page')->withQueryString();
        }

        // Filter Tab 2: Laporan Akun (hanya dijalankan saat tab reports aktif)
        $status = strtoupper(trim((string) $request->query('status', '')));
        $search = trim((string) $request->query('search', ''));

        if (! in_array($status, [
            AccountReport::STATUS_OPEN,
            AccountReport::STATUS_REVIEWING,
            AccountReport::STATUS_RESOLVED,
            AccountReport::STATUS_DISMISSED,
        ], true)) {
            $status = '';
        }

        $reports = collect();
        if ($currentTab === 'reports') {
            $reportsQuery = AccountReport::query()
                ->with([
                    'reportedUser.latestReputationStatusEvent',
                    'reporter',
                    'transaction.agreement',
                    'reviewer',
                    'evidenceFiles',
                ])
                ->latest('report_id');

            if ($status !== '') {
                $reportsQuery->where('status', $status);
            }

            if ($search !== '') {
                $lowerSearch = mb_strtolower($search);
                $reportsQuery->where(function ($q) use ($lowerSearch): void {
                    $q->where(DB::raw('LOWER(reason)'), 'like', "%{$lowerSearch}%")
                        ->orWhereHas('reportedUser', fn ($sub) => $sub
                            ->where(DB::raw('LOWER(username)'), 'like', "%{$lowerSearch}%")
                            ->orWhere(DB::raw('LOWER(email)'), 'like', "%{$lowerSearch}%"))
                        ->orWhereHas('reporter', fn ($sub) => $sub
                            ->where(DB::raw('LOWER(username)'), 'like', "%{$lowerSearch}%")
                            ->orWhere(DB::raw('LOWER(email)'), 'like', "%{$lowerSearch}%"));
                });
            }

            $reports = $reportsQuery->paginate(15, ['*'], 'reports_page')->withQueryString();
        }

        // Kompresi 8 query COUNT menjadi 2 query GROUP BY
        $userStatusCounts = DB::table('users')
            ->selectRaw('account_status, COUNT(*) as total')
            ->groupBy('account_status')
            ->pluck('total', 'account_status');

        $reportStatusCounts = DB::table('account_reports')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $openReports = (int) ($reportStatusCounts[AccountReport::STATUS_OPEN] ?? 0);
        $reviewingReports = (int) ($reportStatusCounts[AccountReport::STATUS_REVIEWING] ?? 0);

        $stats = [
            'total_users' => (int) $userStatusCounts->sum(),
            'active_users' => (int) ($userStatusCounts['ACTIVE'] ?? 0),
            'suspended_users' => (int) ($userStatusCounts['SUSPENDED'] ?? 0),
            'pending_reports' => $openReports + $reviewingReports,
            'open_reports' => $openReports,
            'reviewing_reports' => $reviewingReports,
            'resolved_reports' => (int) ($reportStatusCounts[AccountReport::STATUS_RESOLVED] ?? 0),
            'dismissed_reports' => (int) ($reportStatusCounts[AccountReport::STATUS_DISMISSED] ?? 0),
        ];

        return view('admin.users.index', [
            'currentTab' => $currentTab,
            'users' => $users,
            'accountStatusFilter' => $accountStatusFilter,
            'accountTypeFilter' => $accountTypeFilter,
            'userSearch' => $userSearch,
            'reports' => $reports,
            'stats' => $stats,
            'currentStatus' => $status,
            'search' => $search,
        ]);
    }

    /**
     * Ambil rincian lengkap pengguna beserta rekam jejak operasional untuk modal detail admin.
     */
    public function showUser(Request $request, User $user): JsonResponse
    {
        $context = $this->moderationService->getUserModerationContext($user);

        $recentReports = AccountReport::query()
            ->where('reported_user_id', $user->user_id)
            ->with('reporter:user_id,username')
            ->latest('report_id')
            ->limit(5)
            ->get()
            ->map(fn (AccountReport $r): array => [
                'report_id' => $r->report_id,
                'reason' => $r->reason,
                'status' => $r->status,
                'status_label' => $r->statusLabel(),
                'reporter_username' => $r->reporter?->username,
                'created_at' => $r->created_at?->translatedFormat('d M Y, H:i').' WIB',
            ]);

        $authMethod = $user->google_id
            ? ($user->hasPassword() ? 'Google & Email' : 'Google')
            : 'Email & Password';

        $canManageStatus = ! $user->isAdmin() && (int) $user->user_id !== (int) $request->user()?->user_id;

        return response()->json([
            'user' => [
                'user_id' => $user->user_id,
                'username' => $user->username,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'avatar_initial' => $user->avatar_initial,
                'avatar_style' => $user->avatar_style,
                'account_type' => $user->account_type,
                'account_status' => $user->account_status,
                'reputation_status' => $user->reputation_status,
                'reputation_points' => $user->reputation_points,
                'auth_method' => $authMethod,
                'created_at' => $user->created_at?->translatedFormat('d F Y, H:i').' WIB',
                'profile_url' => route('profile.show', $user->user_id),
                'status_update_url' => route('admin.users.status.update', $user->user_id),
                'can_manage_status' => $canManageStatus,
                'completed_transactions_count' => $user->completed_transactions_count,
                'active_transactions_count' => $user->active_transactions_count,
                'active_listings_count' => $user->active_listings_count,
                'active_reports_count' => $context['active_reports_count'],
            ],
            'cancellations' => $context['cancellations'],
            'keep_obligations' => $context['keep_obligations'],
            'reputation_events' => $context['reputation_events'],
            'recent_reports' => $recentReports,
        ]);
    }

    /**
     * Ubah status akun pengguna secara langsung (Aktif / Ditangguhkan) oleh Administrator.
     */
    public function updateUserStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        if ((int) $user->user_id === (int) $admin->user_id) {
            return redirect()
                ->route('admin.users.index', ['tab' => 'users'])
                ->with('error', 'Anda tidak dapat mengubah status akun Anda sendiri.');
        }

        if ($user->isAdmin()) {
            return redirect()
                ->route('admin.users.index', ['tab' => 'users'])
                ->with('error', 'Status akun Administrator tidak dapat ditangguhkan melalui panel ini.');
        }

        $targetStatus = (string) $request->validated('account_status');
        $note = trim((string) $request->validated('note'));
        $oldStatus = (string) $user->account_status;

        if ($oldStatus === $targetStatus) {
            return redirect()
                ->route('admin.users.index', ['tab' => 'users'])
                ->with('info', "Status akun @{$user->username} sudah berada pada status yang dipilih.");
        }

        DB::transaction(function () use ($user, $admin, $oldStatus, $targetStatus, $note): void {
            $lockedUser = User::lockForUpdate()->findOrFail($user->user_id);
            $lockedUser->account_status = $targetStatus;
            $lockedUser->save();

            AuditLog::create([
                'actor_id' => $admin->user_id,
                'action' => $targetStatus === 'SUSPENDED' ? 'USER_ACCOUNT_SUSPENDED' : 'USER_ACCOUNT_REACTIVATED',
                'entity_type' => 'user',
                'entity_id' => $lockedUser->user_id,
                'old_value' => [
                    'username' => $lockedUser->username,
                    'account_status' => $oldStatus,
                ],
                'new_value' => [
                    'username' => $lockedUser->username,
                    'account_status' => $targetStatus,
                    'note' => $note,
                ],
                'created_at' => now(),
            ]);
        });

        $message = $targetStatus === 'SUSPENDED'
            ? "Akun @{$user->username} berhasil ditangguhkan dan dicatat pada Audit Log."
            : "Akun @{$user->username} berhasil diaktifkan kembali dan dicatat pada Audit Log.";

        return redirect()
            ->route('admin.users.index', ['tab' => 'users'])
            ->with('success', $message);
    }

    /**
     * Ambil rincian detail investigasi kasus laporan beserta rekam jejak pengguna terlapor.
     */
    public function show(Request $request, AccountReport $report): View|JsonResponse
    {
        $report->loadMissing([
            'reportedUser',
            'reporter',
            'transaction.agreement.buyer',
            'transaction.agreement.seller',
            'reviewer',
            'evidenceFiles',
            'reputationEvents.actor',
        ]);

        $context = $this->moderationService->getUserModerationContext($report->reportedUser);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'report' => $report,
                'context' => $context,
            ]);
        }

        return view('admin.users.show', [
            'report' => $report,
            'context' => $context,
        ]);
    }

    /**
     * Ubah status laporan akun menjadi REVIEWING (meminta bukti tambahan / peninjauan lanjutan).
     */
    public function review(ReviewAccountReportRequest $request, AccountReport $report): RedirectResponse
    {
        $this->moderationService->reviewReport(
            $report,
            $request->user(),
            $request->input('review_note')
        );

        return redirect()->back()->with(
            'success',
            'Laporan #MT-REP-'.str_pad($report->report_id, 4, '0', STR_PAD_LEFT).' berhasil ditandai sedang ditinjau.'
        );
    }

    /**
     * Tutup laporan yang tidak terbukti (DISMISSED) tanpa memberikan sanksi pada terlapor.
     */
    public function dismiss(ReviewAccountReportRequest $request, AccountReport $report): RedirectResponse
    {
        $this->moderationService->dismissReport(
            $report,
            $request->user(),
            $request->input('review_note')
        );

        return redirect()->back()->with(
            'success',
            'Laporan #MT-REP-'.str_pad($report->report_id, 4, '0', STR_PAD_LEFT).' telah ditolak tanpa perubahan status reputasi atau sanksi akun.'
        );
    }

    /**
     * Tetapkan keputusan moderasi final (RESOLVED) beserta sanksi reputasi / penangguhan akun.
     */
    public function resolve(ResolveAccountReportRequest $request, AccountReport $report): RedirectResponse
    {
        $this->moderationService->resolveReport(
            $report,
            $request->user(),
            $request->validated()
        );

        return redirect()->back()->with(
            'success',
            'Keputusan moderasi untuk laporan #MT-REP-'.str_pad($report->report_id, 4, '0', STR_PAD_LEFT).' berhasil ditetapkan dan tercatat pada Audit Log.'
        );
    }
}
