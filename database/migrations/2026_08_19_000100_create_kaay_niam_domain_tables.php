<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80)->nullable();
            $table->text('address_line');
            $table->text('instructions')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'is_default']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_xof');
            $table->string('image_path')->nullable();
            $table->boolean('is_available')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->index(['category_id', 'is_available', 'display_order']);
        });

        Schema::create('product_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedBigInteger('additional_price_xof')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'name']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference', 40)->unique();
            $table->foreignUuid('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 160);
            $table->string('customer_phone', 30)->index();
            $table->text('delivery_address')->nullable();
            $table->enum('order_type', ['pickup', 'delivery'])->default('pickup');
            $table->enum('status', ['pending_validation', 'customer_unreachable', 'validated', 'preparing', 'ready', 'handed_over', 'delivered', 'rejected', 'cancelled'])->default('pending_validation')->index();
            $table->enum('payment_status', ['unpaid', 'pending', 'paid', 'failed', 'cancelled', 'refunded'])->default('unpaid')->index();
            $table->unsignedBigInteger('subtotal_xof');
            $table->unsignedBigInteger('delivery_fee_xof')->default(0);
            $table->unsignedBigInteger('discount_xof')->default(0);
            $table->unsignedBigInteger('total_xof');
            $table->text('customer_notes')->nullable();
            $table->text('secretary_notes')->nullable();
            $table->text('closure_reason')->nullable();
            $table->timestampTz('validated_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'created_at']);
            $table->index(['payment_status', 'created_at']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 160);
            $table->unsignedBigInteger('unit_price_xof');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('total_xof');
            $table->text('instructions')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'product_id']);
        });

        Schema::create('order_item_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_option_id')->nullable()->constrained()->nullOnDelete();
            $table->string('option_name', 120);
            $table->unsignedBigInteger('additional_price_xof')->default(0);
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->text('reason')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['order_id', 'created_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->restrictOnDelete();
            $table->string('transaction_reference', 100)->unique();
            $table->enum('method', ['cash', 'mobile_money', 'bank_card', 'manual_transfer']);
            $table->enum('status', ['unpaid', 'pending', 'paid', 'failed', 'cancelled', 'refunded'])->default('pending')->index();
            $table->unsignedBigInteger('amount_xof');
            $table->string('provider', 80)->nullable();
            $table->string('provider_reference', 150)->nullable();
            $table->json('provider_payload')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
            $table->unique(['provider', 'provider_reference']);
            $table->index(['order_id', 'status']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->uuid('notifiable_id');
            $table->string('notifiable_type');
            $table->foreignUuid('order_id')->nullable()->constrained()->nullOnDelete();
            $table->json('data');
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();
            $table->index(['notifiable_type', 'notifiable_id']);
            $table->index(['order_id', 'read_at']);
        });

        Schema::create('promotions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 160);
            $table->enum('discount_type', ['fixed_amount', 'percentage']);
            $table->unsignedBigInteger('value');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
            $table->index(['starts_at', 'ends_at']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 160)->unique();
            $table->json('value')->nullable();
            $table->string('group', 80)->default('general')->index();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 120)->index();
            $table->string('subject_type', 160)->nullable();
            $table->uuid('subject_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_item_options');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('product_options');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('customer_addresses');
    }
};
