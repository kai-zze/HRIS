                                                                                                                                                                                                                                                                                                                                                                                                                                                                      # Read-Only Owner Role Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a read-only `Owner` role and `owner@km100group.ph` account with cross-entity visibility and a focused executive sidebar (`Dashboard`, `Reports Center`, `Entities`, `Employees`, `Payroll Runs`) in `/admin`.

**Architecture:** Introduce `RoleName::Owner` (`'Owner'`) and `User::hasGroupWideAccess()` / `User::isOwner()` helpers, then update entity scoping (`EntityScope`, `EntityContextService`, `ReportExportService`, `AppServiceProvider` gates), policies (`EntityPolicy`, `EmployeePolicy`, `PayrollRunPolicy`), and Filament page/action guards (`ReportsCenter`, `MonthlyPayrollExpensesChartWidget`, `DailyTimeRecordResource`, `EmployeePerformanceRankingResource`, `ViewPayrollRun`, `PayrollRunsTable`) so `Owner` can view across all companies without mutating anything.

**Tech Stack:** Laravel 12, Filament v4, Spatie Laravel Permission, Pest / PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-16-owner-readonly-role-design.md`

## Global Constraints
- Keep `Super Admin` unchanged for IT/system administration.
- `Owner` must have `entity_id = null` and strictly view-only access (no create, update, delete, approve, lock, compute, or settings mutations).
- `Owner` sees only **Dashboard**, **Reports Center**, **Entities**, **Employees**, and **Payroll Runs** in `/admin` (plus profile).
- All existing tests must continue to pass.

## Review Focus
- `EntityScope::apply()` returning 0 records for `Owner` when `entity_id` is `null` if it only checks `SuperAdmin`.
- `PayrollRunsTable` and `ViewPayrollRun` custom actions (`compute`, `approve`, `lock`) remaining clickable by `Owner` because they did not check `PayrollRunPolicy::update`.
- `DailyTimeRecordResource` and `EmployeePerformanceRankingResource` leaking into `Owner`'s sidebar because they lacked `RestrictsToHrAndSuperAdmin`.
- `ReportsCenter` entity filter dropdown and `ReportExportService::resolveEntityId()` locking `Owner` to `-1` instead of allowing cross-entity reports.
- `EmployeesTable` / `ViewEmployee` bulk/record write actions (`EditAction`, `DeleteBulkAction`, `RestoreBulkAction`, `CreatePortalAccountAction`, `IssueEmployeeIdCardAction`, `EmployeeQrBadgeAction`) or `EmployeePolicy::create/update/delete/restore` accidentally allowing `Owner`.

---

### Task 1: Add `RoleName::Owner`, Permissions, and Seeded `owner@km100group.ph` User

**Files:**
- Modify: `app/Enums/RoleName.php`
- Modify: `database/seeders/RolePermissionSeeder.php`
- Modify: `database/seeders/UserSeeder.php`
- Test: `tests/Feature/OwnerRoleAccessTest.php`

**Interfaces:**
- Produces: `RoleName::Owner` (`'Owner'`), seeded `Owner` role with `['entities.view', 'employees.view']`, seeded `owner@km100group.ph` user (`entity_id = null`, `is_active = true`, role `Owner`).

- [ ] **Step 1: Write the failing test in `tests/Feature/OwnerRoleAccessTest.php`**

Test `owner_role_and_user_are_seeded_with_readonly_permissions`:
- Seed `RolePermissionSeeder` and `UserSeeder` (or `DatabaseSeeder` / relevant seeders).
- Assert `RoleName::Owner->value === 'Owner'`.
- Assert `User::where('email', 'owner@km100group.ph')->first()` exists, has `entity_id === null`, `hasRole('Owner') === true`, and does not have `Super Admin`.
- Assert `Owner` role has `entities.view` and `employees.view` permissions and does not have `employees.create`, `employees.update`, `employees.delete`, `entities.create`, `roles.manage`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/OwnerRoleAccessTest.php`
Expected: FAIL (`RoleName::Owner` undefined).

- [ ] **Step 3: Add `RoleName::Owner` in `app/Enums/RoleName.php`, sync permissions in `RolePermissionSeeder.php`, and seed `owner@km100group.ph` in `UserSeeder.php`**

- In `app/Enums/RoleName.php`: add `case Owner = 'Owner';`, color `'warning'` (or `'amber'`), description `'Read-only executive access across all group companies, dashboards, and reports.'`.
- In `database/seeders/RolePermissionSeeder.php`: create `RoleName::Owner->value` and sync `['entities.view', 'employees.view']`.
- In `database/seeders/UserSeeder.php`: `updateOrCreate` `owner@km100group.ph` with `entity_id => null`, `name => 'Company Owner'`, `password => $password`, `is_active => true`, `email_verified_at => now()`, and `syncRoles([RoleName::Owner->value])`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/OwnerRoleAccessTest.php`
Expected: PASS

---

### Task 2: Group-Wide Context, Gates, and Panel Access for `Owner`

**Files:**
- Modify: `app/Models/User.php`
- Modify: `app/Models/Scopes/EntityScope.php`
- Modify: `app/Services/EntityContextService.php`
- Modify: `app/Services/ReportExportService.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Test: `tests/Feature/OwnerRoleAccessTest.php`

**Interfaces:**
- Consumes: `RoleName::Owner`
- Produces: `User::isOwner(): bool`, `User::hasGroupWideAccess(): bool` (true for `SuperAdmin` or `Owner`).

- [ ] **Step 1: Add failing tests in `tests/Feature/OwnerRoleAccessTest.php`**

- `owner_can_access_admin_panel_and_switch_entities`:
  - Acting as `Owner`, assert `$owner->canAccessPanel(Filament::getPanel('admin'))` is `true`.
  - Assert `$owner->isOwner()` is `true`, `$owner->hasGroupWideAccess()` is `true`, `$owner->isSuperAdmin()` is `false`.
  - Assert `app(EntityContextService::class)->canSwitchEntities($owner)` is `true`.
  - Assert `Gate::forUser($owner)->allows('view-all-entities')`, `allows('switch-entity')`, `allows('view-cross-entity-reports')`, `allows('view-entity-dashboard')` are `true`.
  - Assert `Gate::forUser($owner)->allows('manage-users-cross-entity')` and `allows('manage-entity-settings')` are `false`.
  - Assert `Employee::query()->count()` returns employees from multiple entities when acting as `Owner` (via `EntityScope`).

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/OwnerRoleAccessTest.php`
Expected: FAIL (`isOwner()` / `hasGroupWideAccess()` undefined).

- [ ] **Step 3: Implement `isOwner()`, `hasGroupWideAccess()`, and update `canAccessPanel()`, `EntityScope`, `EntityContextService`, `ReportExportService`, `AppServiceProvider`**

- `app/Models/User.php`: add `isOwner(): bool` and `hasGroupWideAccess(): bool` (`$this->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Owner->value])`); add `RoleName::Owner->value` to `canAccessPanel()` for `'admin'`.
- `app/Models/Scopes/EntityScope.php`: check `! $user->hasGroupWideAccess()` instead of `! $user->hasRole(RoleName::SuperAdmin->value)`.
- `app/Services/EntityContextService.php`: use `hasGroupWideAccess()` in `activeEntityId()`, `setActiveEntity()`, and `canSwitchEntities()`.
- `app/Services/ReportExportService.php`: use `hasGroupWideAccess()` in `resolveEntityId()`.
- `app/Providers/AppServiceProvider.php`: allow `Owner` in `view-all-entities`, `switch-entity`, `view-cross-entity-reports`, and `view-entity-dashboard` gates (keep `manage-users-cross-entity` and `manage-entity-settings` restricted).

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/OwnerRoleAccessTest.php`
Expected: PASS

---

### Task 3: Read-Only Policies and Focused Executive Sidebar

**Files:**
- Modify: `app/Policies/EntityPolicy.php`
- Modify: `app/Policies/EmployeePolicy.php`
- Modify: `app/Policies/PayrollRunPolicy.php`
- Modify: `app/Filament/Pages/ReportsCenter.php`
- Modify: `app/Filament/Widgets/MonthlyPayrollExpensesChartWidget.php`
- Modify: `app/Filament/Resources/DailyTimeRecords/DailyTimeRecordResource.php`
- Modify: `app/Filament/Resources/EmployeePerformanceRankings/EmployeePerformanceRankingResource.php`
- Modify: `app/Filament/Resources/PayrollRuns/Pages/ViewPayrollRun.php`
- Modify: `app/Filament/Resources/PayrollRuns/Tables/PayrollRunsTable.php`
- Test: `tests/Feature/OwnerRoleAccessTest.php`

**Interfaces:**
- Consumes: `User::isOwner()`, `User::hasGroupWideAccess()`, `RoleName::Owner`.

- [ ] **Step 1: Add failing tests in `tests/Feature/OwnerRoleAccessTest.php`**

- `owner_has_readonly_access_to_entities_employees_and_payroll_runs`:
  - Acting as `Owner`, assert `EntityPolicy`, `EmployeePolicy`, `PayrollRunPolicy` allow `viewAny` and `view` for any entity, and deny `create`, `update`, `delete`, `restore`, `forceDelete`.
- `owner_sees_focused_executive_pages_and_cannot_access_operational_or_system_pages`:
  - Acting as `Owner`, assert `Dashboard::canAccess()`, `ReportsCenter::canAccess()`, `MonthlyPayrollExpensesChartWidget::canView()`, `EntityResource::canViewAny()`, `EmployeeResource::canViewAny()`, `PayrollRunResource::canViewAny()` are `true`.
  - Assert `SystemSettings::canAccess()`, `Attendance::canAccess()`, `DailyTimeRecordResource::canViewAny()`, `EmployeePerformanceRankingResource::canViewAny()`, `LeaveRequestResource::canViewAny()`, `UserResource::canViewAny()`, `RoleResource::canViewAny()` are `false`.
  - Assert `ReportsCenter` sets `canFilterEntities === true` for `Owner`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/OwnerRoleAccessTest.php`
Expected: FAIL.

- [ ] **Step 3: Update policies, pages, widgets, and action visibility**

- `EntityPolicy`, `EmployeePolicy`, `PayrollRunPolicy`: include `RoleName::Owner->value` in `viewAny` and `view` only.
- `ReportsCenter.php`: allow `Owner` in `canAccess()` (override `canAccess()` or check `hasAnyRole([SuperAdmin, HrAdmin, Owner])`), and use `hasGroupWideAccess()` in `mount()` and `effectiveEntityId()`.
- `MonthlyPayrollExpensesChartWidget.php`: include `RoleName::Owner->value` in `canView()`.
- `DailyTimeRecordResource.php` and `EmployeePerformanceRankingResource.php`: add `use RestrictsToHrAndSuperAdmin;` so `Owner` cannot see/open them.
- `ViewPayrollRun.php` and `PayrollRunsTable.php`: gate `compute`, `approve`, `lock` actions with `fn (PayrollRun $record): bool => Auth::user()?->can('update', $record) ?? false` (combined with existing status checks).

- [ ] **Step 4: Run test suite to verify everything passes**

Run: `php artisan test`
Expected: All tests PASS.
