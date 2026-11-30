<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Employees - optimize common query patterns
        Schema::table('employees', function (Blueprint $table) {
            // Covering index for list view: entity + status + name sorting
            $table->index(['entity_id', 'employment_status', 'last_name', 'first_name'], 'emp_entity_status_name_idx_v3');
            
            // Supervisor hierarchy queries
            $table->index(['supervisor_id', 'entity_id'], 'emp_supervisor_entity_idx_v3');
            
            // Email lookup (login, profile matching)
            $table->index('email', 'emp_email_idx_v3');
            
            // Date hired range queries (tenure, probation tracking)
            $table->index(['entity_id', 'date_hired'], 'emp_entity_hired_idx_v3');
            
            // Department + position for org chart
            $table->index(['entity_id', 'department_id', 'position_id'], 'emp_entity_dept_pos_idx_v3');
            
            // Soft delete filter performance
            $table->index(['deleted_at', 'entity_id'], 'emp_deleted_entity_idx_v3');
        });

        // Users - entity-scoped queries
        Schema::table('users', function (Blueprint $table) {
            $table->index(['entity_id', 'is_active'], 'users_entity_active_idx_v3');
            $table->index('email', 'users_email_idx_v3');
        });

        // Departments - entity-scoped + active filter
        Schema::table('departments', function (Blueprint $table) {
            $table->index(['entity_id', 'is_active'], 'dept_entity_active_idx_v3');
        });

        // Positions - entity-scoped + department + active
        Schema::table('positions', function (Blueprint $table) {
            $table->index(['entity_id', 'department_id', 'is_active'], 'pos_entity_dept_active_idx_v3');
        });

        // Leave Types - entity-scoped + active
        Schema::table('leave_types', function (Blueprint $table) {
            $table->index(['entity_id', 'is_active'], 'leave_type_entity_active_idx_v3');
        });

        // Leave Requests - common filter combinations (FK columns already indexed)
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->index(['employee_id', 'status', 'start_date', 'end_date'], 'lr_emp_status_dates_idx_v3');
            // manager_id, hr_id already have FK indexes
        });

        // Leave Credits - employee + leave type lookups
        Schema::table('leave_credits', function (Blueprint $table) {
            $table->index(['employee_id', 'leave_type_id'], 'lc_emp_type_idx_v3');
            $table->index(['year'], 'lc_year_idx_v3');
        });

        // Daily Time Records - attendance queries
        Schema::table('daily_time_records', function (Blueprint $table) {
            $table->index(['employee_id', 'record_date', 'status'], 'dtr_emp_date_status_idx_v3');
            $table->index(['entity_id', 'record_date', 'status'], 'dtr_entity_date_status_idx_v3');
            $table->index(['record_date', 'status'], 'dtr_date_status_idx_v3');
        });

        // Payroll Runs - period + status queries
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->index(['entity_id', 'year', 'month', 'status'], 'pr_entity_period_status_idx_v3');
            $table->index(['status', 'cutoff_start'], 'pr_status_cutoff_idx_v3');
        });

        // Payroll Items - employee + payroll run
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->index(['payroll_run_id', 'employee_id'], 'pi_run_emp_idx_v3');
            $table->index(['employee_id', 'payroll_run_id'], 'pi_emp_run_idx_v3');
        });

        // Overtime Requests - approval workflow (FK columns already indexed)
        Schema::table('overtime_requests', function (Blueprint $table) {
            // employee_id, manager_id, hr_id already have FK indexes
            $table->index(['overtime_date', 'status'], 'ot_date_status_idx_v3');
        });

        // Performance Evaluations - period + employee + status
        Schema::table('performance_evaluations', function (Blueprint $table) {
            // pe_period_emp_status_idx already exists in 2026_11_29_000001 migration
            $table->index(['evaluator_id', 'evaluation_period_id', 'status'], 'pe_evaluator_period_status_idx_v3');
        });

        // Employee Performance Rankings - reporting
        Schema::table('employee_performance_rankings', function (Blueprint $table) {
            $table->index(['evaluation_period_id', 'entity_id', 'department_id', 'rank_department'], 'epr_period_entity_dept_rank_idx_v3');
            $table->index(['evaluation_period_id', 'entity_id', 'position_id', 'rank_position'], 'epr_period_entity_pos_rank_idx_v3');
        });

        // Employee Documents - expiry tracking
        Schema::table('employee_documents', function (Blueprint $table) {
            $table->index(['employee_id', 'document_type', 'expiry_date'], 'ed_emp_type_expiry_idx_v3');
            $table->index(['expiry_date'], 'ed_expiry_idx_v3');
        });

        // Job Postings - entity + status + dates
        Schema::table('job_postings', function (Blueprint $table) {
            $table->index(['entity_id', 'status', 'posted_at', 'closing_date'], 'jp_entity_status_dates_idx_v3');
        });

        // Job Applicants - posting + status
        Schema::table('job_applicants', function (Blueprint $table) {
            $table->index(['job_posting_id', 'stage'], 'ja_posting_stage_idx_v3');
            $table->index(['entity_id', 'stage', 'created_at'], 'ja_entity_stage_created_idx_v3');
        });

        // Announcements - published + pinned
        Schema::table('announcements', function (Blueprint $table) {
            $table->index(['entity_id', 'published_at', 'is_pinned'], 'ann_entity_pub_pinned_idx_v3');
        });

        // Training Programs - entity + dates
        Schema::table('training_programs', function (Blueprint $table) {
            $table->index(['entity_id', 'start_date', 'end_date'], 'tp_entity_dates_idx_v3');
        });

        // Training Participants - employee + program
        Schema::table('training_participants', function (Blueprint $table) {
            $table->index(['employee_id', 'training_program_id'], 'tp_emp_program_idx_v3');
        });

        // Disciplinary Records - employee + dates
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->index(['employee_id', 'incident_date', 'status'], 'dr_emp_date_status_idx_v3');
        });

        // Employee Loans - employee + status + balance
        Schema::table('employee_loans', function (Blueprint $table) {
            $table->index(['employee_id', 'status', 'balance_remaining'], 'el_emp_status_balance_idx_v3');
            // entity_id not in this table
        });

        // Employee Movements - employee + effective date (employee_id already has FK index)
        Schema::table('employee_movements', function (Blueprint $table) {
            $table->index(['effective_date'], 'em_effective_date_idx_v3');
        });

        // Salary Structure - employee lookup
        Schema::table('salary_structures', function (Blueprint $table) {
            $table->index(['employee_id', 'effective_date'], 'ss_emp_effective_idx_v3');
        });

        // Holiday - entity + date
        Schema::table('holidays', function (Blueprint $table) {
            $table->index(['entity_id', 'holiday_date'], 'hol_entity_holiday_date_idx_v3');
        });

        // Work Schedules - entity + active (entity_id already has FK index)
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->index(['is_active'], 'ws_is_active_idx_v3');
        });

        // Settings - key lookup
        Schema::table('settings', function (Blueprint $table) {
            $table->index('key', 'settings_key_idx_v3');
        });

        // Activity Log - entity + causer + date
        Schema::table('activity_log', function (Blueprint $table) {
            $table->index(['causer_type', 'causer_id', 'created_at'], 'activity_causer_created_idx_v3');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex('emp_entity_status_name_idx_v3');
            $table->dropIndex('emp_supervisor_entity_idx_v3');
            $table->dropIndex('emp_email_idx_v3');
            $table->dropIndex('emp_entity_hired_idx_v3');
            $table->dropIndex('emp_entity_dept_pos_idx_v3');
            $table->dropIndex('emp_deleted_entity_idx_v3');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_entity_active_idx_v3');
            $table->dropIndex('users_email_idx_v3');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->dropIndex('dept_entity_active_idx_v3');
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->dropIndex('pos_entity_dept_active_idx_v3');
        });

        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropIndex('leave_type_entity_active_idx_v3');
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex('lr_emp_status_dates_idx_v3');
        });

        Schema::table('leave_credits', function (Blueprint $table) {
            $table->dropIndex('lc_emp_type_idx_v3');
            $table->dropIndex('lc_year_idx_v3');
        });

        Schema::table('daily_time_records', function (Blueprint $table) {
            $table->dropIndex('dtr_emp_date_status_idx_v3');
            $table->dropIndex('dtr_entity_date_status_idx_v3');
            $table->dropIndex('dtr_date_status_idx_v3');
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropIndex('pr_entity_period_status_idx_v3');
            $table->dropIndex('pr_status_cutoff_idx_v3');
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropIndex('pi_run_emp_idx_v3');
            $table->dropIndex('pi_emp_run_idx_v3');
        });

        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropIndex('ot_date_status_idx_v3');
        });

        Schema::table('performance_evaluations', function (Blueprint $table) {
            // pe_period_emp_status_idx already exists in 2026_11_29_000001 migration
            $table->dropIndex('pe_evaluator_period_status_idx_v3');
        });

        Schema::table('employee_performance_rankings', function (Blueprint $table) {
            $table->dropIndex('epr_period_entity_dept_rank_idx_v3');
            $table->dropIndex('epr_period_entity_pos_rank_idx_v3');
        });

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->dropIndex('ed_emp_type_expiry_idx_v3');
            $table->dropIndex('ed_expiry_idx_v3');
        });

        Schema::table('job_postings', function (Blueprint $table) {
            $table->dropIndex('jp_entity_status_dates_idx_v3');
        });

        Schema::table('job_applicants', function (Blueprint $table) {
            $table->dropIndex('ja_posting_stage_idx_v3');
            $table->dropIndex('ja_entity_stage_created_idx_v3');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex('ann_entity_pub_pinned_idx_v3');
        });

        Schema::table('training_programs', function (Blueprint $table) {
            $table->dropIndex('tp_entity_dates_idx_v3');
        });

        Schema::table('training_participants', function (Blueprint $table) {
            $table->dropIndex('tp_emp_program_idx_v3');
        });

        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->dropIndex('dr_emp_date_status_idx_v3');
        });

        Schema::table('employee_loans', function (Blueprint $table) {
            $table->dropIndex('el_emp_status_balance_idx_v3');
        });

        Schema::table('employee_movements', function (Blueprint $table) {
            $table->dropIndex('em_effective_date_idx_v3');
        });

        Schema::table('salary_structures', function (Blueprint $table) {
            $table->dropIndex('ss_emp_effective_idx_v3');
        });

        Schema::table('holidays', function (Blueprint $table) {
            $table->dropIndex('hol_entity_holiday_date_idx_v3');
        });

        Schema::table('work_schedules', function (Blueprint $table) {
            $table->dropIndex('ws_is_active_idx_v3');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropIndex('settings_key_idx_v3');
        });

        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropIndex('activity_causer_created_idx_v3');
        });
    }
};