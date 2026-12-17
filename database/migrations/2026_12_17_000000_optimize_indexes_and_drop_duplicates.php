<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('overtime_requests', 'ot_emp_date_status_idx')) {
            Schema::table('overtime_requests', function (Blueprint $table): void {
                $table->index(['employee_id', 'overtime_date', 'status'], 'ot_emp_date_status_idx');
            });
        }

        if (! Schema::hasIndex('holidays', 'holidays_date_entity_idx')) {
            Schema::table('holidays', function (Blueprint $table): void {
                $table->index(['holiday_date', 'entity_id'], 'holidays_date_entity_idx');
            });
        }

        $redundantIndexes = [
            'employees' => ['emp_email_idx_v3'],
            'payroll_runs' => ['pr_entity_period_status_idx_v3', 'pr_status_cutoff_idx_v3'],
            'daily_time_records' => ['dtr_date_status_idx_v3'],
            'employee_documents' => ['ed_expiry_idx_v3'],
            'departments' => ['dept_entity_active_idx_v3'],
            'positions' => ['pos_entity_dept_active_idx_v3'],
        ];

        foreach ($redundantIndexes as $tableName => $indexes) {
            foreach ($indexes as $indexName) {
                if (Schema::hasIndex($tableName, $indexName)) {
                    Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                        $table->dropIndex($indexName);
                    });
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('holidays', 'holidays_date_entity_idx')) {
            Schema::table('holidays', function (Blueprint $table): void {
                $table->dropIndex('holidays_date_entity_idx');
            });
        }

        if (Schema::hasIndex('overtime_requests', 'ot_emp_date_status_idx')) {
            Schema::table('overtime_requests', function (Blueprint $table): void {
                $table->dropIndex('ot_emp_date_status_idx');
            });
        }
    }
};
