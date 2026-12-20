<?php

use App\Models\ChartOfAccount;
use App\Models\Employee;
use App\Models\EmployeeWork;
use App\Models\SalaryDetail;
use App\Models\SalaryHistory;
use App\Models\SalaryPayment;
use Database\Seeders\HrDemoDataSeeder;
use Illuminate\Support\Carbon;

it('seeds employees, work records and payroll at every stage, and can be run twice', function () {
    Carbon::setTestNow('2026-09-26');
    adminUser();

    $this->seed(HrDemoDataSeeder::class);
    $this->seed(HrDemoDataSeeder::class);

    $statuses = SalaryHistory::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

    expect(Employee::count())->toBe(10)
        ->and(SalaryDetail::count())->toBe(12)
        ->and(EmployeeWork::whereDate('salary_month', '2026-09-01')->count())->toBe(6)
        // Eight employees are on each month's payroll; two have no September record yet.
        ->and($statuses['Paid'])->toBe(16)
        ->and($statuses['Approved'])->toBe(8)
        ->and($statuses['Generated'])->toBe(6)
        // The employee who left on 20 August is prorated for August.
        ->and(SalaryHistory::whereRelation('employee', 'employee_code', 'EMP-1009')->whereDate('salary_month', '2026-08-01')->value('employed_days'))->toBe(20)
        // The raise from August does not touch the paid June salary
        // (45,000 basic, paid for 25 of 26 working days after one absence).
        ->and((float) SalaryHistory::whereRelation('employee', 'employee_code', 'EMP-1001')->whereDate('salary_month', '2026-06-01')->value('basic_salary'))->toBe(43269.23)
        ->and((float) SalaryHistory::whereRelation('employee', 'employee_code', 'EMP-1001')->whereDate('salary_month', '2026-08-01')->value('basic_salary'))->toBe(50000.0)
        ->and(ChartOfAccount::where('account_number', '1010')->first()->balance)->toBe(round(2000000 - (float) SalaryPayment::sum('amount'), 2))
        ->and(ChartOfAccount::where('account_number', '3010')->first()->balance)->toBe(2000000.0);
});
