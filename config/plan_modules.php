<?php

/*
|--------------------------------------------------------------------------
| Plan modules map
|--------------------------------------------------------------------------
|
| Ties HRIS privileges and API path prefixes to plan module names (the
| strings in App\Models\Plan::MODULES). Read by App\Support\PlanAccess.
|
| privileges: keyed "module" or "module.feature" (feature wins over module).
|   null = core (always on); a string = that plan module; an array = all of
|   those plan modules are required. A key that is absent = allowed.
| routes: per area (admin / employee), API path prefix => same value types.
|   The employee area always needs "Employee Portal" too (added by PlanAccess).
|
*/

$core = null;

return [

    'privileges' => [
        'portal' => $core,
        'portal.employee' => 'Employee Portal',
        'dashboard' => $core,
        'departments' => $core,
        'settings' => $core,
        'settings.roles' => 'Roles & Permissions',

        'employees' => 'Employees',
        'drivers' => 'Employees',
        'timekeeping' => 'Timekeeping',
        'schedules' => 'Schedules',
        'leave' => 'Leave Management',
        'payroll' => 'Payroll',
        'compensation' => 'Payroll',
        'contributions' => 'Contributions',
        'loans' => 'Loans',
        'holidays' => 'Holiday Management',
        'approvals' => 'Approval Center',
        'approvals.oba' => 'Official Business',
        'wfh' => 'Work From Home',
        'evaluation' => 'Evaluations',
        'lifecycle' => 'Employee Lifecycle',
        'reports' => 'Reports & Analytics',
        'reports.government' => 'Government Reports',

        'employee_portal' => 'Employee Portal',
        'employee_portal.leave' => ['Employee Portal', 'Leave Management'],
        'employee_portal.leave_credits' => ['Employee Portal', 'Leave Management'],
        'employee_portal.wfh' => ['Employee Portal', 'Work From Home'],
        'employee_portal.oba' => ['Employee Portal', 'Official Business'],
        'employee_portal.loans' => ['Employee Portal', 'Loans'],
        'employee_portal.payslips' => ['Employee Portal', 'Payroll'],
        'employee_portal.attendance' => ['Employee Portal', 'Timekeeping'],
        'employee_portal.scan_qr' => ['Employee Portal', 'Timekeeping'],
        'employee_portal.time_log_corrections' => ['Employee Portal', 'Timekeeping'],
        'employee_portal.overtime' => ['Employee Portal', 'Timekeeping'],
        'employee_portal.undertime' => ['Employee Portal', 'Timekeeping'],
    ],

    'routes' => [

        'admin' => array_merge(
            array_fill_keys([
                'account', 'attendance-qr', 'billing', 'calendar-events', 'companies', 'company', 'dashboard',
                'departments', 'employment-types', 'global-search', 'locations', 'notifications',
                'pending-requests', 'positions', 'salary-types', 'schedule-types', 'settings',
                'system-users', 'upcoming-events',
            ], $core),
            ['roles' => 'Roles & Permissions'],
            array_fill_keys([
                'employees', 'employee-department-transfers', 'employee-salary-rates', 'salary-adjustments',
                'employment-documents', 'drivers', 'trip-tickets', 'vehicles',
            ], 'Employees'),
            array_fill_keys(['time-logs', 'time-log-corrections', 'late-adjustments', 'manual-time-entries'], 'Timekeeping'),
            array_fill_keys(['work-schedules', 'switch-rest-day-requests', 'work-calendar'], 'Schedules'),
            array_fill_keys([
                'leave-types', 'leave-policies', 'leave-requests', 'leave-credit-balances', 'leave-credit-transactions',
            ], 'Leave Management'),
            array_fill_keys(['leave-approvals', 'overtime-requests', 'undertime-requests'], 'Approval Center'),
            ['oba-requests' => 'Official Business', 'supervisor-approvals' => $core],
            array_fill_keys([
                'payroll', 'payroll-generation', 'payroll-groups', 'payroll-history', 'payroll-periods',
                'payroll-readiness', 'payslips', 'employee-payrolls', 'withholding-tax', 'wage-adjustments',
                'wage-orders', 'regional-rates',
            ], 'Payroll'),
            array_fill_keys([
                'contribution-types', 'contribution-rate-schedules', 'contribution-rate-brackets',
                'contribution-deduction-settings', 'contribution-change-logs',
            ], 'Contributions'),
            array_fill_keys(['loan-types', 'employee-loans', 'employee-loan-transactions'], 'Loans'),
            array_fill_keys(['holidays', 'holiday-coverage', 'holiday-pay-rules', 'holiday-pays'], 'Holiday Management'),
            array_fill_keys(['wfh-requests', 'wfh-documents', 'wfh-trackers'], 'Work From Home'),
            array_fill_keys(['evaluation-requests', 'evaluation-templates', 'evaluation-template-categories'], 'Evaluations'),
            ['lifecycle' => 'Employee Lifecycle'],
            ['reports' => 'Reports & Analytics', 'reports/contributions' => 'Government Reports'],
        ),

        'employee' => array_merge(
            array_fill_keys(['profile', 'calendar'], $core),
            array_fill_keys([
                'attendance', 'time-logs', 'time-log-correction-requests', 'overtime-requests', 'undertime-requests',
            ], 'Timekeeping'),
            array_fill_keys(['leave-credits', 'leave-requests', 'leave-types'], 'Leave Management'),
            ['loans' => 'Loans', 'payslips' => 'Payroll', 'oba-requests' => 'Official Business',
                'wfh-requests' => 'Work From Home', 'evaluations' => 'Evaluations'],
        ),
    ],
];
