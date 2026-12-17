<?php

namespace Tests\Feature\MarketTrust;

use App\Enums\NotificationEventType;
use App\Models\Conversation;
use App\Models\ForumPost;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileNavbarAndRealtimeSyncTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Render layout utama saat user login:
     * - #navbar-notif-wrapper tampil di header atas di samping tombol hamburger (mobile & desktop)
     * - tautan nav-notifications-mobile sudah dihapus dari dalam drawer hamburger mobile
     * - #mobile-menu berupa overlay (absolute top-full) dengan invisible & aria-hidden="true" saat tertutup
     */
    public function test_authenticated_layout_shows_header_notif_and_removes_drawer_notif_link(): void
    {
        $user = User::factory()->create(['account_status' => 'ACTIVE']);

        $response = $this->actingAs($user)->get(route('home'));
        $response->assertOk();

        $response->assertSee('class="relative" id="navbar-notif-wrapper"', false);
        $response->assertSee('id="mobile-menu" aria-hidden="true" class="absolute top-full inset-x-0 z-50 md:hidden', false);
        $response->assertSee('invisible', false);
        $response->assertDontSee('data-cy="nav-notifications-mobile"', false);
        $response->assertDontSee('Buka Halaman Lengkap');
        $response->assertSee('id="mobile-menu-backdrop"', false);
    }

    /**
     * Endpoint incremental sync pesan:
     * - Parameter after_id dan since hanya mengembalikan pesan baru milik lawan bicara setelah ID tersebut
     * - Pihak ketiga non-peserta ditolak dengan HTTP 403
     */
    public function test_conversation_sync_supports_incremental_after_id_and_since_with_authorization(): void
    {
        $userA = User::factory()->create(['account_status' => 'ACTIVE']);
        $userB = User::factory()->create(['account_status' => 'ACTIVE']);
        $outsider = User::factory()->create(['account_status' => 'ACTIVE']);

        [$oneId, $twoId] = $userA->user_id < $userB->user_id
            ? [$userA->user_id, $userB->user_id]
            : [$userB->user_id, $userA->user_id];

        $conversation = Conversation::create([
            'participant_one_id' => $oneId,
            'participant_two_id' => $twoId,
            'created_at' => now(),
        ]);

        $msg1 = Message::create([
            'conversation_id' => $conversation->conversation_id,
            'sender_id' => $userB->user_id,
            'content' => 'Pesan lama pertama',
            'sent_at' => now()->subMinutes(5),
        ]);

        $msg2 = Message::create([
            'conversation_id' => $conversation->conversation_id,
            'sender_id' => $userB->user_id,
            'content' => 'Pesan baru kedua',
            'sent_at' => now()->subMinutes(2),
        ]);

        $msg3 = Message::create([
            'conversation_id' => $conversation->conversation_id,
            'sender_id' => $userA->user_id,
            'content' => 'Balasan saya sendiri',
            'sent_at' => now()->subMinute(),
        ]);

        // 1. Pihak ketiga ditolak 403
        $this->actingAs($outsider)
            ->getJson(route('conversations.sync', [$conversation->conversation_id, 'after_id' => 0]))
            ->assertForbidden();

        // 2. after_id mengembalikan hanya msg2 (bukan msg1 yang lama dan bukan msg3 milik sendiri)
        $afterRes = $this->actingAs($userA)
            ->getJson(route('conversations.sync', [$conversation->conversation_id, 'after_id' => $msg1->message_id]));

        $afterRes->assertOk();
        $afterMessages = $afterRes->json('new_messages');
        $this->assertCount(1, $afterMessages);
        $this->assertSame($msg2->message_id, $afterMessages[0]['message_id']);
        $this->assertSame('Pesan baru kedua', $afterMessages[0]['content']);

        // 3. since juga berfungsi konsisten
        $sinceRes = $this->actingAs($userA)
            ->getJson(route('conversations.sync', [$conversation->conversation_id, 'since' => $msg2->message_id]));

        $sinceRes->assertOk();
        $this->assertCount(0, $sinceRes->json('new_messages'));
        $this->assertNotSame($msg3->message_id, $msg2->message_id);
    }

    /**
     * Endpoint JSON /notifications terisolasi per user dengan unread_count akurat.
     */
    public function test_notifications_json_endpoint_is_isolated_per_user(): void
    {
        $userA = User::factory()->create(['account_status' => 'ACTIVE']);
        $userB = User::factory()->create(['account_status' => 'ACTIVE']);

        Notification::create([
            'user_id' => $userA->user_id,
            'event_type' => NotificationEventType::AGREEMENT_PROPOSED->value,
            'message' => 'Notifikasi untuk User A (unread)',
            'read_at' => null,
            'created_at' => now()->subMinutes(5),
        ]);

        Notification::create([
            'user_id' => $userA->user_id,
            'event_type' => NotificationEventType::PAYMENT_SUCCESS->value,
            'message' => 'Notifikasi untuk User A (read)',
            'read_at' => now()->subMinutes(2),
            'created_at' => now()->subMinutes(10),
        ]);

        Notification::create([
            'user_id' => $userB->user_id,
            'event_type' => NotificationEventType::AGREEMENT_REVISED->value,
            'message' => 'Notifikasi rahasia milik User B',
            'read_at' => null,
            'created_at' => now(),
        ]);

        $resA = $this->actingAs($userA)->getJson(route('notifications.index'));
        $resA->assertOk()
            ->assertJson([
                'success' => true,
                'unread_count' => 1,
                'total_count' => 2,
                'read_count' => 1,
            ]);

        $messagesA = array_column($resA->json('notifications'), 'message');
        $this->assertContains('Notifikasi untuk User A (unread)', $messagesA);
        $this->assertNotContains('Notifikasi rahasia milik User B', $messagesA);
    }

    /**
     * Regression test:
     * - Membuka percakapan baru dari ForumPost tanpa variant_id (category_code='WTS') melalui JSON tidak memicu HTTP 500
     * - Endpoint conversations.sync pada percakapan baru (0 pesan) maupun berisi pesan merespons HTTP 200 dengan struktur valid
     */
    public function test_forum_conversation_without_variant_and_empty_sync_return_valid_json(): void
    {
        $author = User::factory()->create(['account_status' => 'ACTIVE']);
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        $post = ForumPost::create([
            'author_id' => $author->user_id,
            'category_code' => 'WTS',
            'variant_id' => null,
            'title' => 'Post Forum Tanpa Varian',
            'content' => 'Tes pembukaan drawer chat baru.',
            'price_offer' => 100000,
            'status' => 'ACTIVE',
        ]);

        [$oneId, $twoId] = $author->user_id < $buyer->user_id
            ? [$author->user_id, $buyer->user_id]
            : [$buyer->user_id, $author->user_id];

        $conversation = Conversation::create([
            'participant_one_id' => $oneId,
            'participant_two_id' => $twoId,
            'post_id' => $post->post_id,
            'created_at' => now(),
        ]);

        // 1. JSON show percakapan forum tanpa variant_id & 0 pesan -> HTTP 200
        $showRes = $this->actingAs($buyer)->getJson(route('conversations.show', $conversation->conversation_id));
        $showRes->assertOk()
            ->assertJsonStructure([
                'conversation_id',
                'other_user' => ['user_id', 'username', 'avatar_url', 'account_status'],
                'context' => ['type', 'title', 'price', 'raw_price', 'variant_id'],
                'messages',
                'current_user_id',
                'full_url',
                'send_url',
                'sync_url',
            ])
            ->assertJson([
                'conversation_id' => $conversation->conversation_id,
                'messages' => [],
            ]);
        $this->assertNull($showRes->json('context.variant_id'));

        // 2. sync pada percakapan kosong (0 pesan) -> HTTP 200
        $emptySyncRes = $this->actingAs($buyer)->getJson(route('conversations.sync', [
            $conversation->conversation_id,
            'after_id' => 0,
        ]));
        $emptySyncRes->assertOk()
            ->assertJsonStructure(['my_read_message_ids', 'read_ids', 'new_messages'])
            ->assertJson(['new_messages' => []]);

        // 3. sync setelah ada pesan masuk dari lawan bicara -> HTTP 200
        $msg = Message::create([
            'conversation_id' => $conversation->conversation_id,
            'sender_id' => $author->user_id,
            'content' => 'Halo, silakan tawar.',
            'sent_at' => now(),
        ]);

        $filledSyncRes = $this->actingAs($buyer)->getJson(route('conversations.sync', [
            $conversation->conversation_id,
            'after_id' => 0,
        ]));
        $filledSyncRes->assertOk()
            ->assertJsonStructure([
                'my_read_message_ids',
                'read_ids',
                'new_messages' => [[
                    'message_id',
                    'sender_id',
                    'sender_name',
                    'is_me',
                    'content',
                    'has_attachment',
                    'attachment_name',
                    'attachment_size',
                    'attachment_mime',
                    'is_image',
                    'is_video',
                    'is_pdf',
                    'preview_url',
                    'download_url',
                    'sent_at',
                    'is_read',
                ]],
            ]);
        $this->assertSame($msg->message_id, $filledSyncRes->json('new_messages.0.message_id'));
    }

    /**
     * Regression test:
     * Mengirim pesan disertai lampiran gambar ke conversations.messages.send (JSON)
     * mengembalikan metadata lampiran secara lengkap agar bubble terkonfirmasi dapat merendernya.
     */
    public function test_send_message_with_attachment_returns_complete_attachment_metadata_json(): void
    {
        Storage::fake('local');

        $sender = User::factory()->create(['account_status' => 'ACTIVE']);
        $recipient = User::factory()->create(['account_status' => 'ACTIVE']);

        [$oneId, $twoId] = $sender->user_id < $recipient->user_id
            ? [$sender->user_id, $recipient->user_id]
            : [$recipient->user_id, $sender->user_id];

        $conversation = Conversation::create([
            'participant_one_id' => $oneId,
            'participant_two_id' => $twoId,
            'created_at' => now(),
        ]);

        $file = UploadedFile::fake()->image('bukti.png', 200, 200);

        $response = $this->actingAs($sender)->post(
            route('conversations.messages.send', $conversation->conversation_id),
            [
                'content' => 'Ini bukti transfer saya',
                'attachment' => $file,
            ],
            [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ]
        );

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => [
                    'content' => 'Ini bukti transfer saya',
                    'has_attachment' => true,
                    'attachment_name' => 'bukti.png',
                    'is_image' => true,
                    'is_me' => true,
                ],
            ]);

        $msgData = $response->json('message');
        $this->assertNotEmpty($msgData['attachment_size']);
        $this->assertStringStartsWith('image/', (string) $msgData['attachment_mime']);
        $this->assertNotNull($msgData['preview_url']);
        $this->assertNotNull($msgData['download_url']);
    }

    /**
     * GET /conversations (JSON):
     * - Mengembalikan struktur lengkap, terurut berdasarkan aktivitas pesan terbaru
     * - unread_count per percakapan & total_unread akurat
     * - Terisolasi hanya untuk percakapan milik user yang login
     */
    public function test_conversations_index_json_is_sorted_accurate_and_isolated_per_user(): void
    {
        $userA = User::factory()->create(['account_status' => 'ACTIVE']);
        $userB = User::factory()->create(['account_status' => 'ACTIVE']);
        $userC = User::factory()->create(['account_status' => 'ACTIVE']);
        $userD = User::factory()->create(['account_status' => 'ACTIVE']);

        // Conv 1: A <-> B (lebih lama, 2 pesan unread untuk A)
        $conv1 = Conversation::create([
            'participant_one_id' => min($userA->user_id, $userB->user_id),
            'participant_two_id' => max($userA->user_id, $userB->user_id),
            'created_at' => now()->subMinutes(30),
        ]);
        Message::create([
            'conversation_id' => $conv1->conversation_id,
            'sender_id' => $userB->user_id,
            'content' => 'Halo lama 1',
            'sent_at' => now()->subMinutes(20),
        ]);
        Message::create([
            'conversation_id' => $conv1->conversation_id,
            'sender_id' => $userB->user_id,
            'content' => 'Halo lama 2',
            'sent_at' => now()->subMinutes(15),
        ]);

        // Conv 2: A <-> C (lebih baru, 1 pesan unread untuk A)
        $conv2 = Conversation::create([
            'participant_one_id' => min($userA->user_id, $userC->user_id),
            'participant_two_id' => max($userA->user_id, $userC->user_id),
            'created_at' => now()->subMinutes(10),
        ]);
        Message::create([
            'conversation_id' => $conv2->conversation_id,
            'sender_id' => $userC->user_id,
            'content' => 'Pesan terbaru',
            'sent_at' => now()->subMinutes(2),
        ]);

        // Conv 3: B <-> D (tidak melibatkan A)
        $conv3 = Conversation::create([
            'participant_one_id' => min($userB->user_id, $userD->user_id),
            'participant_two_id' => max($userB->user_id, $userD->user_id),
            'created_at' => now(),
        ]);
        Message::create([
            'conversation_id' => $conv3->conversation_id,
            'sender_id' => $userD->user_id,
            'content' => 'Rahasia B dan D',
            'sent_at' => now(),
        ]);

        $res = $this->actingAs($userA)->getJson(route('conversations.index'));
        $res->assertOk()
            ->assertJson(['total_unread' => 3]);

        $conversations = $res->json('conversations');
        $this->assertCount(2, $conversations);
        $this->assertSame($conv2->conversation_id, $conversations[0]['conversation_id']);
        $this->assertSame(1, $conversations[0]['unread_count']);
        $this->assertSame('Pesan terbaru', $conversations[0]['last_message']['content']);
        $this->assertSame($conv1->conversation_id, $conversations[1]['conversation_id']);
        $this->assertSame(2, $conversations[1]['unread_count']);
        $this->assertSame('Halo lama 2', $conversations[1]['last_message']['content']);
    }

    /**
     * GET /conversations/{id} (JSON) membatasi pesan awal ke 40 pesan terbaru
     * dalam urutan kronologis ascending, serta tetap menolak pihak ketiga (403).
     */
    public function test_conversation_show_json_limits_to_latest_40_messages_ascending(): void
    {
        $userA = User::factory()->create(['account_status' => 'ACTIVE']);
        $userB = User::factory()->create(['account_status' => 'ACTIVE']);
        $outsider = User::factory()->create(['account_status' => 'ACTIVE']);

        $conversation = Conversation::create([
            'participant_one_id' => min($userA->user_id, $userB->user_id),
            'participant_two_id' => max($userA->user_id, $userB->user_id),
            'created_at' => now()->subHour(),
        ]);

        for ($i = 1; $i <= 45; $i++) {
            Message::create([
                'conversation_id' => $conversation->conversation_id,
                'sender_id' => $i % 2 === 0 ? $userA->user_id : $userB->user_id,
                'content' => "Pesan ke-{$i}",
                'sent_at' => now()->subMinutes(60 - $i),
            ]);
        }

        $this->actingAs($outsider)
            ->getJson(route('conversations.show', $conversation->conversation_id))
            ->assertForbidden();

        $res = $this->actingAs($userA)
            ->getJson(route('conversations.show', $conversation->conversation_id));

        $res->assertOk();
        $messages = $res->json('messages');
        $this->assertCount(40, $messages);
        $this->assertSame('Pesan ke-6', $messages[0]['content']);
        $this->assertSame('Pesan ke-45', $messages[39]['content']);
    }

    /**
     * Regression test (BUG-C6-FLASH-001):
     * Background JSON polling pada /conversations, /conversations/{id}/sync, dan /notifications
     * tidak boleh mengonsumsi/menghapus flash session (success/warning/error) milik redirect form.
     */
    public function test_background_json_polling_preserves_session_flash_messages(): void
    {
        $userA = User::factory()->create(['account_status' => 'ACTIVE']);
        $userB = User::factory()->create(['account_status' => 'ACTIVE']);

        $conversation = Conversation::create([
            'participant_one_id' => min($userA->user_id, $userB->user_id),
            'participant_two_id' => max($userA->user_id, $userB->user_id),
            'created_at' => now(),
        ]);

        // Simulasikan flash message yang baru di-set oleh form redirect
        $this->actingAs($userA)
            ->withSession(['_flash' => ['new' => ['success'], 'old' => []], 'success' => 'Aksi berhasil disimpan.'])
            ->getJson(route('conversations.index'))
            ->assertOk();

        $this->assertSame('Aksi berhasil disimpan.', session('success'));

        $this->actingAs($userA)
            ->getJson(route('conversations.sync', [$conversation->conversation_id, 'after_id' => 0]))
            ->assertOk();

        $this->assertSame('Aksi berhasil disimpan.', session('success'));

        $this->actingAs($userA)
            ->getJson(route('notifications.index'))
            ->assertOk();

        $this->assertSame('Aksi berhasil disimpan.', session('success'));
    }
}
