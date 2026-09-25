<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->longText('ai_report')->nullable()->after('is_blocked');
            $table->string('ai_report_status')->default('idle')->after('ai_report'); // idle, pending, completed, failed
            $table->text('ai_report_error')->nullable()->after('ai_report_status');
        });
    }

    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->dropColumn(['ai_report', 'ai_report_status', 'ai_report_error']);
        });
    }
};
