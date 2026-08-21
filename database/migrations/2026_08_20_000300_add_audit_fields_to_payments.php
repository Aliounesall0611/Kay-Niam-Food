<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignUuid('recorded_by')->nullable()->after('order_id')->constrained('users')->nullOnDelete();
            $table->uuid('idempotency_key')->nullable()->unique()->after('transaction_reference');
            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['status', 'paid_at']);
            $table->dropUnique(['idempotency_key']);
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropColumn('idempotency_key');
        });
    }
};
