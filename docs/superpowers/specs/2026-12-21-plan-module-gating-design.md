# Plan module gating — design

Approved by the user on 2026-12-21 ("yes thats the plan").

## Intent

A tenant's plan (`plans.modules`, set by the Super Admin on the tenant) decides which HRIS
modules that company can use. Even the company Administrator sees and uses only the plan's
modules, so higher plans are worth paying for.

## Goals

- Modules outside the plan are hidden in the admin sidebar and the employee portal.
- Their API calls are refused (403 with a clear message), not just hidden.
- Roles & Permissions only lists privileges of modules in the plan.
- A plan change takes effect on the users' next page refresh (`/me` reload). No data is deleted;
  turning a module back on shows its old data.

## Non-goals

- No billing or upgrade flow in the HRIS (a "not in your plan" message is enough).
- No change to the plans or their prices; no new plan modules.
- No building of HRIS sections that do not exist yet (Documents, Company Policies).

## Mapping (HRIS privilege module or feature → plan module)

Always on (core, every plan): `portal` (except `portal.employee`, which needs Employee Portal),
`dashboard`, `departments`, `settings` (except `settings.roles`).

| HRIS privilege module / feature | Plan module |
|---|---|
| `employees`, `drivers` | Employees |
| `timekeeping` | Timekeeping |
| `schedules` | Schedules |
| `leave` | Leave Management |
| `payroll`, `compensation` | Payroll |
| `contributions` | Contributions |
| `loans` | Loans |
| `holidays` | Holiday Management |
| `approvals` (all features except `oba`) | Approval Center |
| `approvals.oba` | Official Business |
| `wfh` | Work From Home |
| `evaluation` | Evaluations |
| `lifecycle` | Employee Lifecycle |
| `reports.government` | Government Reports |
| `reports` (other features) | Reports & Analytics |
| `settings.roles` | Roles & Permissions |
| `employee_portal` (whole portal) | Employee Portal |
| `employee_portal.leave`, `.leave_credits` | also Leave Management |
| `employee_portal.wfh` | also Work From Home |
| `employee_portal.oba` | also Official Business |
| `employee_portal.loans` | also Loans |
| `employee_portal.payslips` | also Payroll |
| `employee_portal.attendance`, `.scan_qr`, `.time_log_corrections`, `.overtime`, `.undertime` | also Timekeeping |

"also" = the feature needs both Employee Portal and that module.

Plan modules with no HRIS section yet (Documents, Company Policies) gate nothing for now.

## Rules

- The plan check sits above the Administrator bypass: an Administrator has every privilege
  *of the plan*, not every privilege.
- No tenant plan (null `plan_id`, or an adopted tenant without a plan): treat as all modules
  (current behaviour), so nothing breaks before a plan is set.
- Backend is the source of truth: `/me` and login return the tenant's allowed plan modules; the
  frontend sidebar, route guard and Roles & Permissions use them.
- API blocking covers every admin and employee route of a gated module, including routes that
  today have no `privilege:` middleware.

## Approaches

1. **Plan gate inside the existing privilege check + per-area route middleware (chosen).** One
   mapping in the backend; `hasPrivilege`, `/me` privileges and a new `plan.module` middleware all
   read it. Covers unguarded routes too.
2. Hide in the frontend only. Rejected: anyone can still call the API.
3. Strip privileges from roles when the plan changes. Rejected: destroys role setups on a
   downgrade and does not cover the Administrator.

## Left to the builder

File layout, middleware name, response message wording, test layout.
