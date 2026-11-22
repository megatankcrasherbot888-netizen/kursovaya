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
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('pro_expires_at')->nullable()->after('is_banned');
            $table->decimal('balance', 10, 2)->default(0)->after('pro_expires_at');
        });

        Schema::table('surveys', function (Blueprint $table) {
            $table->unsignedInteger('paid_milestones')->default(0)->after('views');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider'); // yookassa | mock | balance
            $table->string('external_id')->nullable()->index();
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending'); // pending, succeeded, canceled
            $table->unsignedInteger('plan_days')->default(30);
            $table->text('confirmation_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payout_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('method'); // yoomoney, card, sbp
            $table->string('requisites', 255);
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->string('admin_comment', 500)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('balance_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('survey_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // milestone_reward, payout_reserve, payout_refund, pro_purchase
            $table->decimal('amount', 10, 2);
            $table->string('description', 255);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balance_transactions');
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('payments');

        Schema::table('surveys', function (Blueprint $table) {
            $table->dropColumn('paid_milestones');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['balance', 'pro_expires_at']);
        });
    }
};
