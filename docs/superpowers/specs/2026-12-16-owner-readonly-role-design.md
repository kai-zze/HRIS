# Read-Only Owner Role Design

**Date:** 2026-12-16
**Goal:** Give the company owner a distraction-free, read-only executive view across all group entities in `/admin`, while keeping `Super Admin` for IT/system administration.

## Approaches Considered
1. **Focused Executive View (`Owner` role) — Selected:** Dedicated `Owner` role with `entity_id = null` (all entities), strictly read-only permissions, and a trimmed `/admin` sidebar showing only **Dashboard**, **Reports Center**, **Entities**, **Employees**, and **Payroll Runs**.
2. **Full Read-Only View:** Same read-only permissions across all 25+ HR modules. Rejected because a busy owner would still have to wade through daily HR operational clutter (DTR, leave requests, recruitment, training, etc.).

## Design Decisions
- **Role:** `RoleName::Owner` (`'Owner'`) in `app/Enums/RoleName.php` and `database/seeders/RolePermissionSeeder.php` with view-only permissions (`entities.view`, `employees.view`, plus cross-entity gates).
- **Account:** Keep `superadmin@km100group.ph` as IT Super Admin and seed `owner@km100group.ph` (password `Password123!`, `entity_id = null`, role `Owner`) in `database/seeders/UserSeeder.php`.
- **Cross-Entity Access:** Grant `Owner` access to `view-all-entities`, `switch-entity`, `view-cross-entity-reports`, and `view-entity-dashboard` gates in `AppServiceProvider`, plus entity context switching in `EntityContextService` and `ReportsCenter`.
- **Read-Only Enforcement & Focused Sidebar:**
  - `Owner` can access `/admin` (`User::canAccessPanel`) and see all Dashboard widgets (including `MonthlyPayrollExpensesChartWidget`).
  - `Owner` can view `ReportsCenter`, `EntityResource`, `EmployeeResource`, and `PayrollRunResource` in read-only mode (no create/edit/delete/approve/portal/QR/ID actions).
  - All other operational/system resources & pages remain hidden from `Owner`.
