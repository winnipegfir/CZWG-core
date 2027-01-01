<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('academy_quiz_submissions', 'claimed_by')) {
            Schema::table('academy_quiz_submissions', function (Blueprint $table) {
                $table->unsignedInteger('claimed_by')->nullable()->after('graded_by');
                $table->timestamp('claimed_at')->nullable()->after('claimed_by');
                $table->timestamp('review_notified_at')->nullable()->after('claimed_at');
                $table->index(['status', 'claimed_by']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('academy_quiz_submissions', 'claimed_by')) {
            Schema::table('academy_quiz_submissions', function (Blueprint $table) {
                $table->dropIndex(['status', 'claimed_by']);
                $table->dropColumn(['claimed_by', 'claimed_at', 'review_notified_at']);
            });
        }
    }
};
