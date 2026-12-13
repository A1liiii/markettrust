<?php

namespace Tests\Unit\MarketTrust;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserAvatarInitialColorTest extends TestCase
{
    /**
     * Memastikan ekstraksi inisial mengambil huruf pertama kapital dan menangani awalan @ maupun input kosong.
     */
    public function test_resolve_avatar_initial_extracts_uppercase_first_character_and_handles_edge_cases(): void
    {
        $this->assertSame('F', User::resolveAvatarInitial('fadhil'));
        $this->assertSame('A', User::resolveAvatarInitial('@ali'));
        $this->assertSame('K', User::resolveAvatarInitial('  kayee  '));
        $this->assertSame('9', User::resolveAvatarInitial('99gamer'));
        $this->assertSame('U', User::resolveAvatarInitial(''));
        $this->assertSame('U', User::resolveAvatarInitial(null));
        $this->assertSame('?', User::resolveAvatarInitial('   ', '?'));
    }

    /**
     * Memastikan warna avatar bersifat deterministik berdasarkan inisial username.
     */
    public function test_resolve_avatar_color_is_deterministic_by_initial(): void
    {
        $colorFadhil = User::resolveAvatarColor('fadhil');
        $colorFarhan = User::resolveAvatarColor('Farhan99');
        $colorAtFajar = User::resolveAvatarColor('@fajar');

        $this->assertSame($colorFadhil, $colorFarhan);
        $this->assertSame($colorFadhil, $colorAtFajar);
        $this->assertSame('violet', $colorFadhil['name']);
        $this->assertStringContainsString('linear-gradient(135deg,', $colorFadhil['style']);

        $sampleUsernames = ['ali', 'cunzz', 'deymm', 'fadhil', 'kayee', 'rio', 'zinky'];
        $resolvedColors = array_map(
            static fn (string $username): string => User::resolveAvatarColor($username)['name'],
            $sampleUsernames
        );

        $this->assertCount(count($sampleUsernames), array_unique($resolvedColors));
    }

    /**
     * Memastikan seluruh huruf A-Z serta angka 0-9 terpetakan dengan valid ke palet warna avatar.
     */
    public function test_all_alphanumeric_initials_resolve_to_valid_palette_entries(): void
    {
        $validNames = array_column(User::AVATAR_PALETTE, 'name');

        foreach (array_merge(range('A', 'Z'), range('0', '9')) as $char) {
            $resolved = User::resolveAvatarColor((string) $char.'_user');

            $this->assertContains($resolved['name'], $validNames);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $resolved['from']);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $resolved['to']);
            $this->assertSame(
                "background: linear-gradient(135deg, {$resolved['from']}, {$resolved['to']});",
                $resolved['style']
            );
        }
    }

    /**
     * Memastikan accessor model User mengembalikan inisial, palet warna, dan gaya gradien yang konsisten.
     */
    public function test_user_model_avatar_accessors_return_initial_color_and_style(): void
    {
        $user = new User(['username' => 'fadhil']);

        $this->assertSame('F', $user->avatar_initial);
        $this->assertSame('violet', $user->avatar_color['name']);
        $this->assertSame('background: linear-gradient(135deg, #6d28d9, #8b5cf6);', $user->avatar_style);
    }
}
