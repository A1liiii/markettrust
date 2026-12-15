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
        Schema::table('transactions', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'idx_tx_status_created');
            $table->index(['status', 'payment_due_at'], 'idx_tx_status_pay_due');
            $table->index(['status', 'delivery_due_at'], 'idx_tx_status_del_due');
            $table->index(['status', 'confirmation_due_at'], 'idx_tx_status_conf_due');
            $table->index(['source_type', 'created_at'], 'idx_tx_source_created');
        });

        Schema::table('agreements', function (Blueprint $table): void {
            $table->index('buyer_id', 'idx_agreements_buyer');
            $table->index('seller_id', 'idx_agreements_seller');
            $table->index('variant_id', 'idx_agreements_variant');
        });

        Schema::table('listings', function (Blueprint $table): void {
            $table->index(['status', 'variant_id'], 'idx_listings_status_variant');
            $table->index(['seller_id', 'status'], 'idx_listings_seller_status');
        });

        Schema::table('forum_posts', function (Blueprint $table): void {
            $table->index(['status', 'category_code', 'created_at'], 'idx_forum_posts_status_cat_created');
            $table->index(['variant_id', 'status'], 'idx_forum_posts_variant_status');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['user_id', 'read_at', 'created_at'], 'idx_notifs_user_read_created');
        });

        Schema::table('complaints', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'idx_complaints_status_created');
        });

        Schema::table('account_reports', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'idx_reports_status_created');
            $table->index(['reported_user_id', 'report_id'], 'idx_reports_user_id');
        });

        Schema::table('settlements', function (Blueprint $table): void {
            $table->index(['settlement_type', 'status', 'created_at'], 'idx_settlements_type_status_created');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->index('created_at', 'idx_audit_logs_created');
            $table->index(['entity_type', 'created_at'], 'idx_audit_logs_entity_created');
            $table->index('action', 'idx_audit_logs_action');
        });

        Schema::table('reputation_events', function (Blueprint $table): void {
            $table->index(['user_id', 'reputation_event_id'], 'idx_rep_events_user_event');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->index(['conversation_id', 'sent_at'], 'idx_messages_conv_sent');
            $table->index(['conversation_id', 'read_at'], 'idx_messages_conv_read');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('idx_tx_status_created');
            $table->dropIndex('idx_tx_status_pay_due');
            $table->dropIndex('idx_tx_status_del_due');
            $table->dropIndex('idx_tx_status_conf_due');
            $table->dropIndex('idx_tx_source_created');
        });

        Schema::table('agreements', function (Blueprint $table): void {
            $table->dropIndex('idx_agreements_buyer');
            $table->dropIndex('idx_agreements_seller');
            $table->dropIndex('idx_agreements_variant');
        });

        Schema::table('listings', function (Blueprint $table): void {
            $table->dropIndex('idx_listings_status_variant');
            $table->dropIndex('idx_listings_seller_status');
        });

        Schema::table('forum_posts', function (Blueprint $table): void {
            $table->dropIndex('idx_forum_posts_status_cat_created');
            $table->dropIndex('idx_forum_posts_variant_status');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('idx_notifs_user_read_created');
        });

        Schema::table('complaints', function (Blueprint $table): void {
            $table->dropIndex('idx_complaints_status_created');
        });

        Schema::table('account_reports', function (Blueprint $table): void {
            $table->dropIndex('idx_reports_status_created');
            $table->dropIndex('idx_reports_user_id');
        });

        Schema::table('settlements', function (Blueprint $table): void {
            $table->dropIndex('idx_settlements_type_status_created');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_audit_logs_created');
            $table->dropIndex('idx_audit_logs_entity_created');
            $table->dropIndex('idx_audit_logs_action');
        });

        Schema::table('reputation_events', function (Blueprint $table): void {
            $table->dropIndex('idx_rep_events_user_event');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->dropIndex('idx_messages_conv_sent');
            $table->dropIndex('idx_messages_conv_read');
        });
    }
};
