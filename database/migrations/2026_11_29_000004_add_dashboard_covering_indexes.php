<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_time_records', function (Blueprint $table) {
            $table->index(['record_date', 'status'], 'dtr_record_date_status_idx');
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->index(['status', 'cutoff_start'], 'payroll_runs_status_cutoff_idx');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->index(['published_at', 'is_pinned'], 'announcements_pub_pinned_idx');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex('announcements_pub_pinned_idx');
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropIndex('payroll_runs_status_cutoff_idx');
        });

        Schema::table('daily_time_records', function (Blueprint $table) {
            $table->dropIndex('dtr_record_date_status_idx');
        });
    }
};
