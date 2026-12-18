<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * The starting plans (Starter, Standard, Business).
 *   php artisan db:seed --class=PlanSeeder
 *
 * Safe to run again:
 *  - A new plan is created with everything below.
 *  - An existing plan (same slug) gets its name, tagline, features (highlights),
 *    modules and order refreshed. Price, employee limit, promo, badge and
 *    active/popular flags are left as they are, so changes made in the
 *    Super Admin portal are not overwritten.
 *  - The old "pro" plan is renamed to "standard".
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $starterModules = [
            'Employees', 'Employee Portal', 'Timekeeping', 'Schedules', 'Leave Management',
            'Holiday Management', 'Payroll', 'Contributions', 'Approval Center',
        ];

        $standardModules = array_merge($starterModules, [
            'Official Business', 'Work From Home', 'Loans', 'Documents', 'Government Reports',
        ]);

        $plans = [
            [
                'slug' => 'starter',
                'name' => 'Starter',
                'tagline' => 'Run payroll correctly',
                'price' => 1499,
                'max_employees' => 25,
                'highlights' => [
                    'Employee records (201 file), departments, positions, employment types',
                    'Employee self-service portal (payslips, leave, attendance, profile)',
                    'QR attendance, manual time in/out, time log corrections',
                    'Work schedules and switch rest day',
                    'Leave management (types, balances, leave calendar)',
                    'Overtime and undertime filing',
                    'Holiday management (PH regular and special holidays)',
                    'Payroll with payslips and 13th month pay (one payroll group)',
                    'SSS, PhilHealth, Pag-IBIG and withholding tax computation',
                    'Single-level approvals',
                    'Basic payroll and attendance reports',
                    'Email support',
                ],
                'modules' => $starterModules,
                'is_popular' => false,
                'sort_order' => 1,
            ],
            [
                'slug' => 'standard',
                'name' => 'Standard',
                'tagline' => 'Automate and control',
                'price' => 3999,
                'max_employees' => 100,
                'highlights' => [
                    'Everything in Starter, plus:',
                    'Multiple payroll groups and multiple locations',
                    'Approvals by department, in more than one level',
                    'Official business (OBA) and work-from-home requests',
                    'Loan management with automatic payroll deductions',
                    'Salary adjustments, compensation history, wage orders and regional rates',
                    'Document management with expiry alerts',
                    'Government remittance reports (SSS, PhilHealth, Pag-IBIG, withholding tax)',
                    'Payroll readiness check',
                    'Birthday and anniversary celebrations, upcoming events',
                ],
                'modules' => $standardModules,
                'is_popular' => true,
                'badge' => 'Most popular',
                'sort_order' => 2,
            ],
            [
                'slug' => 'business',
                'name' => 'Business',
                'tagline' => 'Manage the whole employee lifecycle',
                'price' => 7999,
                'max_employees' => 0,
                'highlights' => [
                    'Everything in Standard, plus:',
                    'Employee lifecycle: onboarding, regularization, promotions, transfers, milestones, offboarding',
                    'Performance evaluations (cycles and templates)',
                    'Roles and permissions, more than one admin user',
                    'Reports center and the wage compliance report',
                    'Company policies',
                    'Priority support',
                ],
                'modules' => Plan::MODULES,
                'is_popular' => false,
                'sort_order' => 3,
            ],
        ];

        // The middle plan used to be "pro"; keep its row (and any edits) under the new slug.
        if (! Plan::withTrashed()->where('slug', 'standard')->exists()) {
            Plan::withTrashed()->where('slug', 'pro')->update(['slug' => 'standard']);
        }

        foreach ($plans as $data) {
            // Keep modules in the standard order (same as the Super Admin portal does).
            $data['modules'] = array_values(array_intersect(Plan::MODULES, $data['modules']));

            $plan = Plan::withTrashed()->where('slug', $data['slug'])->first();

            if ($plan) {
                $plan->update(collect($data)->only([
                    'name', 'tagline', 'highlights', 'modules', 'sort_order',
                ])->all());
            } else {
                Plan::create($data + ['is_active' => true]);
            }
        }

        $this->command?->info('Plans ready: '.Plan::count());
    }
}
