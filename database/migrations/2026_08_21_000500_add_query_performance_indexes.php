<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['method', 'created_at'], 'payments_method_created_idx');
            $table->index(['status', 'created_at'], 'payments_status_created_idx');
            $table->index('created_at', 'payments_created_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at', 'created_at'], 'notifications_inbox_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->index(['action', 'created_at'], 'activity_action_created_idx');
            $table->index('created_at', 'activity_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_method_created_idx');
            $table->dropIndex('payments_status_created_idx');
            $table->dropIndex('payments_created_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_inbox_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('activity_action_created_idx');
            $table->dropIndex('activity_created_idx');
        });
    }
};
