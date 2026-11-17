<?php

namespace Tests\Feature\MarketTrust;

use App\Models\ForumPost;
use App\Models\User;
use App\Services\ForumService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencySubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_middleware_prevents_duplicate_form_submission_within_lock_window(): void
    {
        $user = User::factory()->create([
            'account_status' => 'ACTIVE',
        ]);

        $payload = [
            'category_code' => 'GENERAL',
            'title' => 'Diskusi Topik Unik Anti Spam',
            'content' => 'Ini adalah konten diskusi untuk pengujian idempotensi form.',
        ];

        // Request pertama: Berhasil membuat postingan
        $response1 = $this->actingAs($user)->post(route('forum.store'), $payload);
        $response1->assertRedirect();
        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());

        // Request kedua (identik dan segera dikirim, mensimulasikan spam klik ganda):
        // Middleware PreventDuplicateSubmission harus menolak eksekusi ganda
        $response2 = $this->actingAs($user)->post(route('forum.store'), $payload);
        $response2->assertSessionHas('warning');

        // Pastikan jumlah postingan di database TETAP 1 (tidak duplikat)
        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());
    }

    public function test_middleware_returns_429_for_duplicate_json_requests(): void
    {
        $user = User::factory()->create([
            'account_status' => 'ACTIVE',
        ]);

        $payload = [
            'category_code' => 'GENERAL',
            'title' => 'Diskusi API Unik Anti Spam',
            'content' => 'Ini adalah konten diskusi API.',
        ];

        // Request pertama: Berhasil
        $response1 = $this->actingAs($user)->postJson(route('forum.store'), $payload);
        $response1->assertRedirect();

        // Request kedua: Menghasilkan status 429 Too Many Requests
        $response2 = $this->actingAs($user)->postJson(route('forum.store'), $payload);
        $response2->assertStatus(429);
        $response2->assertJsonStructure(['message']);

        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());
    }

    public function test_forum_service_deduplication_guard_returns_existing_post(): void
    {
        $user = User::factory()->create([
            'account_status' => 'ACTIVE',
        ]);

        $forumService = app(ForumService::class);

        $data = [
            'category_code' => 'GENERAL',
            'title' => 'Direct Service Deduplication Test',
            'content' => 'Konten langsung ke service layer.',
        ];

        // Panggilan pertama
        $post1 = $forumService->createPost($user, $data);
        $this->assertNotNull($post1->post_id);

        // Panggilan kedua identik
        $post2 = $forumService->createPost($user, $data);

        // Kedua objek harus memiliki ID yang sama (post yang sama direferensikan)
        $this->assertEquals($post1->post_id, $post2->post_id);

        // Total record di database harus tepat 1
        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());
    }
}
