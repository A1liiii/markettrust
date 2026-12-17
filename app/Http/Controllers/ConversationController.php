<?php

namespace App\Http\Controllers;

use App\Http\Requests\Conversation\SendMessageRequest;
use App\Models\Conversation;
use App\Models\ForumPost;
use App\Models\Listing;
use App\Models\Message;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CatalogCacheService;
use App\Services\ConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class ConversationController extends Controller
{
    public function __construct(
        protected ConversationService $conversationService,
        protected CatalogCacheService $catalogCache,
    ) {}

    /**
     * Show inbox list of all conversations for the authenticated user.
     */
    public function index(): JsonResponse|View
    {
        $user = auth()->user();

        if (request()->wantsJson() || request()->ajax()) {
            if (request()->hasSession()) {
                request()->session()->reflash();
            }

            $conversations = Conversation::query()
                ->select([
                    'conversation_id',
                    'participant_one_id',
                    'participant_two_id',
                    'listing_id',
                    'post_id',
                    'agreement_id',
                    'created_at',
                ])
                ->where(function ($query) use ($user): void {
                    $query->where('participant_one_id', $user->user_id)
                        ->orWhere('participant_two_id', $user->user_id);
                })
                ->with([
                    'participantOne:user_id,username,avatar_url,account_status',
                    'participantTwo:user_id,username,avatar_url,account_status',
                    'listing:listing_id,title',
                    'post:post_id,title',
                    'agreement:agreement_id',
                ])
                ->withCount([
                    'messages as unread_count' => fn ($q) => $q
                        ->where('sender_id', '!=', $user->user_id)
                        ->whereNull('read_at'),
                ])
                ->get();

            $conversationIds = $conversations->pluck('conversation_id')->all();
            $latestMessages = collect();

            if (! empty($conversationIds)) {
                $latestIds = Message::query()
                    ->whereIn('conversation_id', $conversationIds)
                    ->selectRaw('MAX(message_id) as latest_id')
                    ->groupBy('conversation_id')
                    ->pluck('latest_id')
                    ->all();

                if (! empty($latestIds)) {
                    $latestMessages = Message::query()
                        ->select(['message_id', 'conversation_id', 'sender_id', 'content', 'attachment_path', 'sent_at'])
                        ->whereIn('message_id', $latestIds)
                        ->get()
                        ->keyBy('conversation_id');
                }
            }

            $sortedConversations = $conversations->sortByDesc(function (Conversation $conv) use ($latestMessages) {
                $lastMsg = $latestMessages->get($conv->conversation_id);

                return $lastMsg?->sent_at ?? $conv->created_at;
            })->values();

            $totalUnread = (int) $sortedConversations->sum('unread_count');

            $data = $sortedConversations->map(function (Conversation $conv) use ($user, $latestMessages): array {
                $other = $this->conversationService->getOtherParticipant($conv, $user);
                $lastMsg = $latestMessages->get($conv->conversation_id);

                $contextType = 'DIRECT';
                $contextTitle = 'Percakapan Pribadi';
                if ($conv->listing) {
                    $contextType = 'MARKETPLACE';
                    $contextTitle = $conv->listing->title;
                } elseif ($conv->post) {
                    $contextType = 'FORUM';
                    $contextTitle = $conv->post->title;
                } elseif ($conv->agreement) {
                    $contextType = 'AGREEMENT';
                    $contextTitle = 'Kesepakatan #'.$conv->agreement->agreement_id;
                }

                return [
                    'conversation_id' => $conv->conversation_id,
                    'other_user' => [
                        'user_id' => $other?->user_id,
                        'username' => $other?->username,
                        'avatar_url' => $other?->avatar_url,
                        'avatar_initial' => User::resolveAvatarInitial($other?->username, '?'),
                        'avatar_color' => User::resolveAvatarColor($other?->username, '?')['name'],
                        'avatar_style' => User::resolveAvatarColor($other?->username, '?')['style'],
                        'account_status' => $other?->account_status,
                    ],
                    'context_type' => $contextType,
                    'context_title' => $contextTitle,
                    'last_message' => $lastMsg ? [
                        'content' => $lastMsg->content ?: ($lastMsg->hasAttachment() ? '📎 [Lampiran Dokumen]' : ''),
                        'sent_at' => $lastMsg->sent_at?->diffForHumans(),
                        'is_me' => $lastMsg->sender_id === $user->user_id,
                    ] : null,
                    'unread_count' => (int) ($conv->unread_count ?? 0),
                    'updated_at' => $lastMsg?->sent_at?->diffForHumans() ?? $conv->created_at?->diffForHumans(),
                ];
            });

            return response()->json([
                'conversations' => $data,
                'total_unread' => $totalUnread,
            ]);
        }

        $conversations = $this->conversationService->getUserConversations($user);

        return view('conversations.index', [
            'conversations' => $conversations,
        ]);
    }

    /**
     * Cari pengguna untuk inisiasi percakapan / kesepakatan langsung.
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $currentUserId = auth()->id();
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 1) {
            return response()->json(['users' => []]);
        }

        $users = User::query()
            ->where('user_id', '!=', $currentUserId)
            ->where('account_status', 'ACTIVE')
            ->where(function ($q) use ($query) {
                $q->where('username', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get(['user_id', 'username', 'email', 'avatar_url']);

        return response()->json([
            'users' => $users->map(fn (User $u) => [
                'user_id' => $u->user_id,
                'username' => $u->username,
                'email' => $u->email,
                'avatar_url' => $u->avatar_url,
                'avatar_initial' => $u->avatar_initial,
                'avatar_color' => $u->avatar_color['name'],
                'avatar_style' => $u->avatar_style,
            ]),
        ]);
    }

    /**
     * Start or open a DM initiated from a Listing.
     */
    public function startFromListing(Listing $listing): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        if ($user->user_id === $listing->seller_id) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Anda tidak dapat mengirim pesan ke listing milik Anda sendiri.'], 422);
            }

            return back()->with('warning', 'Anda tidak dapat mengirim pesan ke listing milik Anda sendiri.');
        }

        try {
            $conversation = $this->conversationService->startFromListing($user, $listing);

            if (request()->expectsJson()) {
                return response()->json([
                    'conversation_id' => $conversation->conversation_id,
                ]);
            }

            return redirect()->route('marketplace.show', [
                'listing' => $listing,
                'open_dm' => $conversation->conversation_id,
            ]);
        } catch (InvalidArgumentException $e) {
            if (request()->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('warning', $e->getMessage());
        }
    }

    /**
     * Start or open a DM initiated from a Forum Post.
     */
    public function startFromPost(ForumPost $post): RedirectResponse
    {
        $user = auth()->user();

        if ($user->user_id === $post->author_id) {
            return back()->with('warning', 'Anda tidak dapat mengirim pesan ke postingan milik Anda sendiri.');
        }

        try {
            $conversation = $this->conversationService->startFromPost($user, $post);

            return redirect()->route('conversations.show', $conversation);
        } catch (InvalidArgumentException $e) {
            return back()->with('warning', $e->getMessage());
        }
    }

    /**
     * JSON endpoint to start or retrieve a DM from Forum Post for side-panel integration.
     */
    public function startFromPostQuick(ForumPost $post): JsonResponse
    {
        $user = auth()->user();

        if ($user->user_id === $post->author_id) {
            return response()->json([
                'error' => 'Anda tidak dapat mengirim pesan ke postingan milik Anda sendiri.',
            ], 422);
        }

        try {
            $conversation = $this->conversationService->startFromPost($user, $post);

            // Automatically mark incoming messages as read
            $this->conversationService->markMessagesAsRead($conversation, $user);

            $conversation->load([
                'participantOne',
                'participantTwo',
                'post',
                'agreement.transaction',
                'messages' => function ($query) {
                    $query->with('sender')->orderBy('sent_at', 'asc');
                },
            ]);

            $otherUser = $this->conversationService->getOtherParticipant($conversation, $user);

            $messagesData = $conversation->messages->map(fn ($msg) => $this->formatMessageJson($msg, $user->user_id));

            $postVariantId = $post->variant_id;
            if (! $postVariantId && $post->category_code) {
                $matchedVariant = ProductVariant::where('is_active', true)
                    ->whereHas('product.category', fn ($q) => $q->where('category_code', $post->category_code))
                    ->first();
                $postVariantId = $matchedVariant?->variant_id;
            }

            return response()->json([
                'conversation_id' => $conversation->conversation_id,
                'other_user' => [
                    'user_id' => $otherUser?->user_id,
                    'username' => $otherUser?->username,
                ],
                'post' => [
                    'post_id' => $post->post_id,
                    'title' => $post->title,
                    'category_code' => $post->category_code,
                    'variant_id' => $postVariantId,
                    'price_offer' => $post->price_offer ? number_format($post->price_offer, 0, ',', '.') : null,
                    'raw_price' => $post->price_offer ? (float) $post->price_offer : null,
                ],
                'context' => [
                    'type' => 'FORUM',
                    'title' => $post->title,
                    'price' => $post->price_offer ? 'Rp '.number_format($post->price_offer, 0, ',', '.') : null,
                    'raw_price' => $post->price_offer ? (float) $post->price_offer : null,
                    'variant_id' => $postVariantId,
                ],
                'agreement' => $conversation->agreement ? [
                    'agreement_id' => $conversation->agreement->agreement_id,
                    'status' => $conversation->agreement->status->value ?? (string) $conversation->agreement->status,
                    'revision_no' => $conversation->agreement->revision_no,
                    'item_title' => $conversation->agreement->item_title,
                    'item_description' => $conversation->agreement->item_description,
                    'base_price' => (float) $conversation->agreement->base_price,
                    'buyer_total' => (float) $conversation->agreement->buyer_total,
                    'seller_net' => (float) $conversation->agreement->seller_net,
                    'fee_amount' => (float) $conversation->agreement->fee_amount,
                    'fee_type' => $conversation->agreement->fee_type->value ?? (string) $conversation->agreement->fee_type,
                    'delivery_method' => $conversation->agreement->delivery_method,
                    'delivery_within_minutes' => $conversation->agreement->delivery_within_minutes,
                    'buyer_id' => $conversation->agreement->buyer_id,
                    'seller_id' => $conversation->agreement->seller_id,
                    'buyer_accepted_at' => $conversation->agreement->buyer_accepted_at,
                    'seller_accepted_at' => $conversation->agreement->seller_accepted_at,
                    'rejection_reason' => $conversation->agreement->rejection_reason,
                    'transaction_id' => $conversation->agreement->transaction?->transaction_id,
                ] : null,
                'messages' => $messagesData,
                'current_user_id' => $user->user_id,
                'full_url' => route('conversations.show', $conversation->conversation_id),
                'send_url' => route('conversations.messages.send', $conversation->conversation_id),
                'sync_url' => route('conversations.sync', $conversation->conversation_id),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Display a specific conversation thread and mark unread messages as read.
     */
    public function show(Conversation $conversation): JsonResponse|View
    {
        $user = auth()->user();

        if (! $this->conversationService->isParticipant($conversation, $user)) {
            abort(403, 'Anda tidak memiliki akses ke percakapan ini.');
        }

        // Mark incoming messages as read by the receiver
        $this->conversationService->markMessagesAsRead($conversation, $user);

        $isJsonRequest = request()->wantsJson() || request()->ajax();

        if ($isJsonRequest) {
            if (request()->hasSession()) {
                request()->session()->reflash();
            }

            $conversation->load([
                'participantOne:user_id,username,avatar_url,account_status',
                'participantTwo:user_id,username,avatar_url,account_status',
                'listing:listing_id,title,price,variant_id',
                'post:post_id,title,price_offer,variant_id',
                'agreement.transaction:transaction_id,agreement_id',
            ]);
        } else {
            $conversation->load([
                'participantOne',
                'participantTwo',
                'listing',
                'post',
                'agreement.variant.product.category',
                'agreement.transaction',
                'agreement.creator',
                'agreement.buyer',
                'agreement.seller',
                'agreement.rejectedByUser',
                'messages' => function ($query) {
                    $query->with('sender')->orderBy('sent_at', 'asc');
                },
            ]);
        }

        $otherUser = $this->conversationService->getOtherParticipant($conversation, $user);

        if ($isJsonRequest) {
            $recentMessages = Message::query()
                ->select([
                    'message_id',
                    'conversation_id',
                    'sender_id',
                    'content',
                    'attachment_path',
                    'attachment_name',
                    'attachment_mime',
                    'attachment_size',
                    'sent_at',
                    'read_at',
                ])
                ->with('sender:user_id,username')
                ->where('conversation_id', $conversation->conversation_id)
                ->latest('message_id')
                ->limit(40)
                ->get()
                ->reverse()
                ->values();

            $messagesData = $recentMessages->map(fn ($msg) => $this->formatMessageJson($msg, $user->user_id));

            $postVariantId = $conversation->post?->variant_id;
            $contextVariantId = $conversation->listing?->variant_id ?? $postVariantId ?? $conversation->agreement?->variant_id;

            return response()->json([
                'conversation_id' => $conversation->conversation_id,
                'other_user' => [
                    'user_id' => $otherUser?->user_id,
                    'username' => $otherUser?->username,
                    'avatar_url' => $otherUser?->avatar_url,
                    'avatar_initial' => User::resolveAvatarInitial($otherUser?->username, '?'),
                    'avatar_color' => User::resolveAvatarColor($otherUser?->username, '?')['name'],
                    'avatar_style' => User::resolveAvatarColor($otherUser?->username, '?')['style'],
                    'account_status' => $otherUser?->account_status,
                ],
                'context' => [
                    'type' => $conversation->listing ? 'MARKETPLACE' : ($conversation->post ? 'FORUM' : ($conversation->agreement ? 'AGREEMENT' : 'DIRECT')),
                    'title' => $conversation->listing?->title ?? $conversation->post?->title ?? ($conversation->agreement ? 'Agreement #'.$conversation->agreement->agreement_id : 'Percakapan Pribadi'),
                    'price' => $conversation->listing ? 'Rp '.number_format($conversation->listing->price, 0, ',', '.') : ($conversation->post?->price_offer ? 'Rp '.number_format($conversation->post->price_offer, 0, ',', '.') : null),
                    'raw_price' => $conversation->listing ? (float) $conversation->listing->price : ($conversation->post?->price_offer ? (float) $conversation->post->price_offer : null),
                    'variant_id' => $contextVariantId,
                ],
                'agreement' => $conversation->agreement ? [
                    'agreement_id' => $conversation->agreement->agreement_id,
                    'status' => $conversation->agreement->status->value ?? (string) $conversation->agreement->status,
                    'revision_no' => $conversation->agreement->revision_no,
                    'item_title' => $conversation->agreement->item_title,
                    'item_description' => $conversation->agreement->item_description,
                    'base_price' => (float) $conversation->agreement->base_price,
                    'buyer_total' => (float) $conversation->agreement->buyer_total,
                    'seller_net' => (float) $conversation->agreement->seller_net,
                    'fee_amount' => (float) $conversation->agreement->fee_amount,
                    'fee_type' => $conversation->agreement->fee_type->value ?? (string) $conversation->agreement->fee_type,
                    'delivery_method' => $conversation->agreement->delivery_method,
                    'delivery_within_minutes' => $conversation->agreement->delivery_within_minutes,
                    'buyer_id' => $conversation->agreement->buyer_id,
                    'seller_id' => $conversation->agreement->seller_id,
                    'buyer_accepted_at' => $conversation->agreement->buyer_accepted_at,
                    'seller_accepted_at' => $conversation->agreement->seller_accepted_at,
                    'rejection_reason' => $conversation->agreement->rejection_reason,
                    'transaction_id' => $conversation->agreement->transaction?->transaction_id,
                ] : null,
                'messages' => $messagesData,
                'current_user_id' => $user->user_id,
                'full_url' => route('conversations.show', $conversation->conversation_id),
                'send_url' => route('conversations.messages.send', $conversation->conversation_id),
                'sync_url' => route('conversations.sync', $conversation->conversation_id),
            ]);
        }

        $availableVariants = $this->catalogCache->activeVariantsWithProduct();

        return view('conversations.show', [
            'conversation' => $conversation,
            'otherUser' => $otherUser,
            'availableVariants' => $availableVariants,
        ]);
    }

    /**
     * Send a new message to the conversation.
     */
    public function sendMessage(SendMessageRequest $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        if (! $this->conversationService->isParticipant($conversation, $user)) {
            abort(403, 'Anda tidak memiliki akses untuk mengirim pesan di percakapan ini.');
        }

        $message = $this->conversationService->sendMessage(
            $conversation,
            $user,
            $request->validated('content'),
            $request->file('attachment')
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $this->formatMessageJson($message, $user->user_id),
            ]);
        }

        return redirect()->route('conversations.show', $conversation)
            ->with('success', 'Pesan berhasil dikirim.');
    }

    /**
     * Synchronize read receipts and fetch new messages (Lightweight Live Sync).
     */
    public function sync(Request $request, Conversation $conversation): JsonResponse
    {
        $user = auth()->user();

        if (! $this->conversationService->isParticipant($conversation, $user)) {
            abort(403, 'Akses tidak sah.');
        }

        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        // Mark incoming messages as read since recipient has the conversation active
        $this->conversationService->markMessagesAsRead($conversation, $user);

        $afterId = (int) ($request->query('after_id') ?? $request->query('since') ?? $request->query('last_id') ?? 0);

        // Check read receipts on messages sent by ME
        $myReadMessageIds = Message::where('conversation_id', $conversation->conversation_id)
            ->where('sender_id', $user->user_id)
            ->whereNotNull('read_at')
            ->pluck('message_id')
            ->all();

        // Get new messages sent by OTHER participant since afterId
        $newMessages = Message::query()
            ->select([
                'message_id',
                'conversation_id',
                'sender_id',
                'content',
                'attachment_path',
                'attachment_name',
                'attachment_mime',
                'attachment_size',
                'sent_at',
                'read_at',
            ])
            ->with('sender:user_id,username')
            ->where('conversation_id', $conversation->conversation_id)
            ->where('sender_id', '!=', $user->user_id)
            ->when($afterId > 0, fn ($q) => $q->where('message_id', '>', $afterId))
            ->orderBy('message_id', 'asc')
            ->get()
            ->map(fn ($msg) => $this->formatMessageJson($msg, $user->user_id));

        return response()->json([
            'my_read_message_ids' => $myReadMessageIds,
            'read_ids' => $myReadMessageIds,
            'new_messages' => $newMessages,
        ]);
    }

    /**
     * Securely download or preview document/media attachment for authorized participants only.
     */
    public function downloadAttachment(Conversation $conversation, Message $message): Response
    {
        $user = auth()->user();

        if (! $this->conversationService->isParticipant($conversation, $user)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh lampiran ini.');
        }

        if ($message->conversation_id !== $conversation->conversation_id || ! $message->hasAttachment()) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        if (! Storage::disk('local')->exists($message->attachment_path)) {
            abort(404, 'File lampiran tidak tersedia pada server.');
        }

        // Support inline streaming for images, videos, and PDFs
        if (request()->has('inline')) {
            return Storage::disk('local')->response(
                $message->attachment_path,
                $message->attachment_name,
                ['Content-Type' => $message->attachment_mime ?: 'application/octet-stream']
            );
        }

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name);
    }

    /**
     * Format message item for JSON responses with rich media metadata.
     */
    private function formatMessageJson(Message $msg, int $currentUserId): array
    {
        return [
            'message_id' => $msg->message_id,
            'sender_id' => $msg->sender_id,
            'sender_name' => $msg->sender?->username,
            'is_me' => $msg->sender_id === $currentUserId,
            'content' => $msg->content,
            'has_attachment' => $msg->hasAttachment(),
            'attachment_name' => $msg->attachment_name,
            'attachment_size' => $msg->formattedAttachmentSize(),
            'attachment_mime' => $msg->attachment_mime,
            'is_image' => $msg->isImage(),
            'is_video' => $msg->isVideo(),
            'is_pdf' => $msg->isPdf(),
            'preview_url' => $msg->hasAttachment() ? route('conversations.messages.attachment', [$msg->conversation_id, $msg->message_id, 'inline' => 1]) : null,
            'download_url' => $msg->hasAttachment() ? route('conversations.messages.attachment', [$msg->conversation_id, $msg->message_id]) : null,
            'sent_at' => $msg->sent_at?->format('H:i'),
            'is_read' => ! empty($msg->read_at),
        ];
    }
}
