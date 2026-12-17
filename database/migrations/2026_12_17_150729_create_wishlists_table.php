<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wishlists', function (Blueprint $table): void {
            $table->id('wishlist_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained('listings', 'listing_id')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'listing_id'], 'wishlists_user_listing_unique');
            $table->index(['user_id', 'created_at'], 'wishlists_user_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wishlists');
    }
};
