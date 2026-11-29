<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->index('email', 'employees_email_idx');
            $table->index(['entity_id', 'last_name', 'first_name'], 'employees_entity_name_idx');
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->index(['entity_id', 'year', 'month', 'status'], 'payroll_runs_entity_period_idx');
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->index(['status', 'start_date', 'end_date'], 'leave_requests_status_period_idx');
        });

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->index('expiry_date', 'employee_documents_expiry_idx');
        });

        Schema::table('employee_performance_rankings', function (Blueprint $table) {
            $table->index(['evaluation_period_id', 'entity_id', 'department_id'], 'epr_period_entity_dept_idx');
            $table->index(['evaluation_period_id', 'entity_id', 'position_id'], 'epr_period_entity_pos_idx');
        });

        Schema::table('performance_evaluations', function (Blueprint $table) {
            $table->index(['evaluation_period_id', 'employee_id', 'status'], 'pe_period_emp_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('performance_evaluations', function (Blueprint $table) {
            $table->dropIndex('pe_period_emp_status_idx');
        });

        Schema::table('employee_performance_rankings', function (Blueprint $table) {
            $table->dropIndex('epr_period_entity_pos_idx');
            $table->dropIndex('epr_period_entity_dept_idx');
        });

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->dropIndex('employee_documents_expiry_idx');
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex('leave_requests_status_period_idx');
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropIndex('payroll_runs_entity_period_idx');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex('employees_entity_name_idx');
            $table->dropIndex('employees_email_idx');
        });
    }
};
