<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->string('code', 40)->nullable()->unique()->after('name');
            $table->unsignedBigInteger('minimum_order_xof')->default(0)->after('value');
            $table->unsignedBigInteger('maximum_discount_xof')->nullable()->after('minimum_order_xof');
            $table->unsignedInteger('usage_limit')->nullable()->after('maximum_discount_xof');
            $table->unsignedInteger('usage_count')->default(0)->after('usage_limit');
        });
        Schema::create('promotion_redemptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('promotion_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->unsignedBigInteger('discount_xof');
            $table->timestampsTz();
            $table->unique(['promotion_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_redemptions');
        Schema::table('promotions', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'minimum_order_xof', 'maximum_discount_xof', 'usage_limit', 'usage_count']);
        });
    }
};
