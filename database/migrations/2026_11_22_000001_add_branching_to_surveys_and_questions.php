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
        Schema::table('surveys', function (Blueprint $table) {
            $table->string('survey_type')->default('linear')->after('access_type');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('next_question_id')
                ->nullable()
                ->after('order')
                ->constrained('questions')
                ->nullOnDelete();
            $table->boolean('ends_survey')->default(false)->after('next_question_id');
        });

        Schema::table('question_options', function (Blueprint $table) {
            $table->foreignId('next_question_id')
                ->nullable()
                ->after('option_text')
                ->constrained('questions')
                ->nullOnDelete();
            $table->boolean('ends_survey')->default(false)->after('next_question_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('question_options', function (Blueprint $table) {
            $table->dropConstrainedForeignId('next_question_id');
            $table->dropColumn('ends_survey');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('next_question_id');
            $table->dropColumn('ends_survey');
        });

        Schema::table('surveys', function (Blueprint $table) {
            $table->dropColumn('survey_type');
        });
    }
};
