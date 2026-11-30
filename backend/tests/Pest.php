<?php

use App\Models\AccountTransactionDetail;
use App\Models\CashWithdraw;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\FundTransfer;
use App\Models\IncomeExpenseTransaction;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\ApprovalService;
use App\Services\CashWithdrawService;
use App\Services\ChartOfAccountService;
use App\Services\CustomerService;
use App\Services\FundTransferService;
use App\Services\IncomeExpenseTransactionService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\SupplierPaymentService;
use App\Services\SupplierService;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Create a user with the "Super Admin" role, which bypasses every permission
 * check via the Gate::before hook in AppServiceProvider. Shared across
 * feature tests that need an authenticated, fully-privileged actor.
 */
function adminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Super Admin', 'web'));

    return $user;
}

/**
 * Seed the predefined chart of accounts (idempotent) and return the Cash in
 * Hand account id, for tests that pay money from or into a cash account.
 */
function cashInHandAccountId(): int
{
    (new ChartOfAccountSeeder)->run();

    return ChartOfAccount::query()->where('account_number', '1010')->value('id');
}

/**
 * Debits minus credits posted to an account, from its journal lines.
 */
function ledgerBalance(string $accountNumber): float
{
    $lines = AccountTransactionDetail::query()
        ->whereHas('account', fn ($query) => $query->where('account_number', $accountNumber));

    return round((float) (clone $lines)->sum('debit') - (float) $lines->sum('credit'), 2);
}

/**
 * Approve every pending record of the given approvable models (all of them
 * when none are given) the way the approve endpoints do, so records created
 * through the API reach the ledger. Approves as the signed-in user.
 *
 * @param  class-string<Model>  ...$modelClasses
 */
function approvePending(string ...$modelClasses): void
{
    $approvers = [
        Customer::class => fn (Customer $record) => app(CustomerService::class)->approve($record),
        Supplier::class => fn (Supplier $record) => app(SupplierService::class)->approve($record),
        ChartOfAccount::class => fn (ChartOfAccount $record) => app(ChartOfAccountService::class)->approve($record),
        WorkOrder::class => fn (WorkOrder $record) => app(ApprovalService::class)->approve($record),
        Sale::class => fn (Sale $record) => app(SaleService::class)->approve($record),
        Purchase::class => fn (Purchase $record) => app(PurchaseService::class)->approve($record),
        IncomeExpenseTransaction::class => fn (IncomeExpenseTransaction $record) => app(IncomeExpenseTransactionService::class)->approve($record),
        FundTransfer::class => fn (FundTransfer $record) => app(FundTransferService::class)->approve($record),
        SupplierPayment::class => fn (SupplierPayment $record) => app(SupplierPaymentService::class)->approve($record),
        CashWithdraw::class => fn (CashWithdraw $record) => app(CashWithdrawService::class)->approve($record),
    ];

    foreach ($modelClasses ?: array_keys($approvers) as $modelClass) {
        $modelClass::query()->pendingApproval()->orderBy('id')->get()->each($approvers[$modelClass]);
    }
}
