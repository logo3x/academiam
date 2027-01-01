<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bundles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 500);
            $table->unsignedInteger('price');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bundle_course', function (Blueprint $table) {
            $table->foreignId('bundle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->primary(['bundle_id', 'course_id']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('type', 10);
            $table->unsignedInteger('value');
            $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('bundle_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description');
            $table->unsignedInteger('unit_price');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total');
            $table->string('status', 20)->default('pending')->index();
            $table->string('payment_method', 20);
            $table->string('buyer_name');
            $table->string('buyer_document_type', 5);
            $table->string('buyer_document_number', 30);
            $table->string('buyer_email');
            $table->string('buyer_phone', 30);
            $table->string('student_name')->nullable();
            $table->string('student_email')->nullable();
            $table->string('student_document_type', 5)->nullable();
            $table->string('student_document_number', 30)->nullable();
            $table->string('company_name')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('transfer_reference', 100)->nullable();
            $table->string('review_notes', 500)->nullable();
            $table->string('terms_version', 20);
            $table->dateTime('terms_accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('paid_at')->nullable()->index();
            $table->dateTime('refunded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 60)->unique();
            $table->string('provider', 20);
            $table->string('transaction_id', 100)->nullable()->unique();
            $table->string('method', 40)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('amount');
            $table->unsignedInteger('received_amount')->nullable();
            $table->unsignedInteger('fee')->nullable();
            $table->string('issue')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('reconciled_at')->nullable();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reconciliation_notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('seat_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->string('company_name');
            $table->unsignedSmallInteger('seats');
            $table->timestamps();
            $table->unique(['order_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_packs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('bundle_course');
        Schema::dropIfExists('bundles');
    }
};
