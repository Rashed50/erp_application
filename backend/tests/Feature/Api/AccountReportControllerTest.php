<?php

use App\Models\AccountTransactionDetail;
use App\Models\AccountType;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\IncomeExpenseTransaction;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierTransaction;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\LedgerPostingService;
use Database\Seeders\ChartOfAccountSeeder;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->seed(ChartOfAccountSeeder::class);

    $this->cash = ChartOfAccount::query()->where('account_number', '1010')->first();
    $this->bank = ChartOfAccount::query()->where('account_number', '1020')->first();
    $this->rent = ChartOfAccount::query()->where('account_number', '5030')->first();
    $this->revenue = ChartOfAccount::query()->where('account_number', '4010')->first();
    $this->actor = adminUser();
});

/**
 * Posts an income or expense entry through the API.
 */
function postIncomeExpense(User $actor, string $type, ChartOfAccount $account, ChartOfAccount $paymentAccount, float $amount, string $date): void
{
    test()->actingAs($actor, 'sanctum')->postJson('/api/income-expenses', [
        'type' => $type,
        'income_expense_account_id' => $account->id,
        'payment_account_id' => $paymentAccount->id,
        'amount' => $amount,
        'transaction_date' => $date,
    ])->assertStatus(201);
    approvePending();
}

describe('access', function () {
    it('requires the account-reports.view permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/accounting/reports/balance-sheet')
            ->assertStatus(403);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/accounting/reports/dashboard-details?card=sales')
            ->assertStatus(403);
    });
});

describe('general ledger', function () {
    it('brings the balance forward and keeps a running Dr/Cr balance', function () {
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->cash, 1000, '2026-01-10');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->cash, 300, '2026-02-05');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->cash, 900, '2026-02-20');

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/general-ledger?account_id={$this->cash->id}&from_date=2026-02-01&to_date=2026-02-28")
            ->assertOk()
            ->assertJsonPath('data.opening_balance', 1000)
            ->assertJsonPath('data.opening_balance_type', 'Dr')
            ->assertJsonCount(2, 'data.transactions')
            ->assertJsonPath('data.transactions.0.date', '2026-02-05')
            ->assertJsonPath('data.transactions.0.credit', 300)
            ->assertJsonPath('data.transactions.0.balance', 700)
            ->assertJsonPath('data.transactions.0.balance_type', 'Dr')
            ->assertJsonPath('data.transactions.1.balance', 200)
            ->assertJsonPath('data.transactions.1.balance_type', 'Cr')
            ->assertJsonPath('data.total_credit', 1200)
            ->assertJsonPath('data.closing_balance', 200)
            ->assertJsonPath('data.closing_balance_type', 'Cr');
    });

    it('validates the account and dates', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/general-ledger?account_id=999999&from_date=2026-02-10&to_date=2026-02-01')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['account_id', 'to_date']]);
    });
});

describe('trial balance', function () {
    it('balances as of a date', function () {
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->cash, 1000, '2026-01-10');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->bank, 400, '2026-01-15');

        $response = $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/trial-balance?from_date=2026-01-01&to_date=2026-01-31&report_type=as_of_date')
            ->assertOk()
            ->assertJsonPath('data.total_debit', 1400)
            ->assertJsonPath('data.total_credit', 1400);

        $rows = collect($response->json('data.accounts'))->keyBy('account_no');

        expect($rows['1010']['debit'])->toEqual(1000)
            ->and($rows['1020']['credit'])->toEqual(400)
            ->and($rows['4010']['credit'])->toEqual(1000)
            ->and($rows['5030']['debit'])->toEqual(400);
    });

    it('splits a period into opening, movement and closing balances', function () {
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->cash, 1000, '2026-01-10');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->cash, 250, '2026-02-10');

        $response = $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/trial-balance?from_date=2026-02-01&to_date=2026-02-28&report_type=as_of_period')
            ->assertOk();

        $cash = collect($response->json('data.accounts'))->firstWhere('account_no', '1010');

        expect($cash['opening_debit'])->toEqual(1000)
            ->and($cash['credit'])->toEqual(250)
            ->and($cash['closing_debit'])->toEqual(750);
    });
});

describe('ledger balances', function () {
    it('lists only the accounts that hold a balance as of the date', function () {
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->cash, 1000, '2026-01-10');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->cash, 1000, '2026-01-15');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->bank, 300, '2026-02-15');

        $response = $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/ledger-balances?to_date=2026-01-31')
            ->assertOk()
            ->assertJsonPath('data.total_debit', 1000)
            ->assertJsonPath('data.total_credit', 1000);

        $rows = collect($response->json('data.accounts'))->keyBy('account_no');

        // Cash nets to zero and Bank has nothing until February, so neither is listed.
        expect($rows->keys()->sort()->values()->all())->toEqual(['4010', '5030'])
            ->and($rows['4010']['balance_type'])->toBe('Cr')
            ->and($rows['5030']['debit'])->toEqual(1000);
    });

    it('filters by account type', function () {
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->bank, 300, '2026-02-15');

        $response = $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/ledger-balances?account_type_id='.AccountType::EXPENSE)
            ->assertOk();

        expect(collect($response->json('data.accounts'))->pluck('account_no')->all())->toEqual(['5030']);
    });
});

describe('profit and loss', function () {
    it('nets revenue against expenses', function () {
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->cash, 1000, '2026-01-10');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->cash, 400, '2026-01-15');

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/profit-loss')
            ->assertOk()
            ->assertJsonPath('data.total_revenue', 1000)
            ->assertJsonPath('data.total_expense', 400)
            ->assertJsonPath('data.profit_or_loss', 600)
            ->assertJsonPath('data.result', 'Profit: 600.00');
    });

    it('takes product purchases into Inventory as the cost of goods sold, less the closing stock', function () {
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->cash, 200, '2026-01-10');
        $inventory = ChartOfAccount::query()->where('account_number', '1040')->first();
        $payable = ChartOfAccount::query()->where('account_number', '2010')->first();
        $this->actingAs($this->actor);
        app(LedgerPostingService::class)->post($inventory, ['date' => '2026-01-12'], [
            ['account_id' => $inventory->id, 'debit' => 150],
            ['account_id' => $payable->id, 'credit' => 150],
        ]);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/profit-loss?from_date=2026-01-01&to_date=2026-01-31')
            ->assertOk()
            ->assertJsonPath('data.purchases', 150)
            ->assertJsonPath('data.cost_of_goods_sold', 150)
            ->assertJsonPath('data.gross_profit', 50)
            ->assertJsonPath('data.profit_or_loss', 50);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/profit-loss?from_date=2026-01-01&to_date=2026-01-31&opening_stock=30&closing_stock=100')
            ->assertOk()
            ->assertJsonPath('data.cost_of_goods_sold', 80)
            ->assertJsonPath('data.profit_or_loss', 120);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/profit-loss?from_date=2026-02-01&to_date=2026-02-28')
            ->assertJsonPath('data.cost_of_goods_sold', 0);
    });
});

describe('balance sheet', function () {
    it('balances assets against liabilities and equity', function () {
        $this->actingAs($this->actor, 'sanctum')->postJson('/api/customers', [
            'name' => 'Opening Customer',
            'opening_balance' => 500,
        ])->assertStatus(201);
        approvePending();

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/balance-sheet')
            ->assertOk()
            ->assertJsonPath('data.total_assets', 500)
            ->assertJsonPath('data.total_liabilities', 0)
            ->assertJsonPath('data.total_equity', 500)
            ->assertJsonPath('data.is_balanced', true);

        expect(ChartOfAccount::query()->where('account_number', '1030')->first()->balance)->toBe(500.0)
            ->and(Customer::query()->where('name', 'Opening Customer')->first()->current_balance)->toEqual(500.0);
    });

    it('counts the unclosed profit or loss in equity', function () {
        $ledger = app(LedgerPostingService::class);
        $ledger->post(null, ['date' => '2026-03-01'], [
            ['account_id' => $this->bank->id, 'debit' => 100],
            ['account_id' => $this->revenue->id, 'credit' => 100],
        ]);
        $ledger->post(null, ['date' => '2026-03-02'], [
            ['account_id' => $this->rent->id, 'debit' => 30],
            ['account_id' => $this->bank->id, 'credit' => 30],
        ]);
        $ledger->post(null, ['date' => '2026-04-01'], [
            ['account_id' => $this->bank->id, 'debit' => 50],
            ['account_id' => $this->revenue->id, 'credit' => 50],
        ]);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/balance-sheet')
            ->assertOk()
            ->assertJsonPath('data.total_assets', 120)
            ->assertJsonPath('data.owner_equity', 0)
            ->assertJsonPath('data.current_period_profit', 120)
            ->assertJsonPath('data.total_equity', 120)
            ->assertJsonPath('data.is_balanced', true);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/balance-sheet?to_date=2026-03-31')
            ->assertJsonPath('data.total_assets', 70)
            ->assertJsonPath('data.current_period_profit', 70)
            ->assertJsonPath('data.is_balanced', true);
    });

    it('lists the accounts behind each balance sheet figure', function () {
        $payable = ChartOfAccount::query()->where('account_number', LedgerPostingService::ACCOUNTS_PAYABLE_NUMBER)->first();
        $ledger = app(LedgerPostingService::class);
        $ledger->post(null, ['date' => '2026-02-28'], [
            ['account_id' => $this->bank->id, 'debit' => 100],
            ['account_id' => $this->revenue->id, 'credit' => 100],
        ]);
        $ledger->post(null, ['date' => '2026-03-02'], [
            ['account_id' => $this->cash->id, 'debit' => 40],
            ['account_id' => $payable->id, 'credit' => 40],
        ]);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/balance-sheet-details')
            ->assertOk()
            ->assertJsonPath('data.total_assets', 140)
            ->assertJsonPath('data.total_liabilities', 40)
            ->assertJsonPath('data.current_period_profit', 100)
            ->assertJsonPath('data.is_balanced', true)
            ->assertJsonCount(2, 'data.assets')
            ->assertJsonPath('data.assets.0.account_no', '1010')
            ->assertJsonPath('data.assets.0.amount', 40)
            ->assertJsonPath('data.assets.1.account_no', '1020')
            ->assertJsonPath('data.assets.1.amount', 100)
            ->assertJsonPath('data.liabilities.0.account_id', $payable->id)
            ->assertJsonPath('data.liabilities.0.amount', 40)
            ->assertJsonCount(0, 'data.equity');

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/balance-sheet-details?to_date=2026-03-01')
            ->assertJsonCount(1, 'data.assets')
            ->assertJsonCount(0, 'data.liabilities');
    });
});

describe('dashboard', function () {
    it('totals sales and purchases and reads receivable, payable and bank balances from the ledger', function () {
        Sale::factory()->withTotal(1000)->create(['issue_date' => '2026-05-02']);
        Sale::factory()->withTotal(250)->create(['issue_date' => '2026-06-01']);
        Purchase::factory()->withTotal(400)->create(['purchase_date' => '2026-05-03']);

        $this->actingAs($this->actor, 'sanctum')->postJson('/api/customers', ['name' => 'Due Customer', 'opening_balance' => 500])->assertStatus(201);
        approvePending();
        $this->actingAs($this->actor, 'sanctum')->postJson('/api/suppliers', ['name' => 'Due Supplier', 'opening_balance' => 300])->assertStatus(201);
        approvePending();

        $subBank = ChartOfAccount::factory()->create(['parent_id' => $this->bank->id, 'account_type_id' => $this->bank->account_type_id, 'name' => 'City Bank']);
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->bank, 700, '2026-05-05');
        postIncomeExpense($this->actor, 'income', $this->revenue, $subBank, 200, '2026-05-06');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->cash, 50, '2026-05-07');

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_sales', 1250)
            ->assertJsonPath('data.total_purchase', 400)
            ->assertJsonPath('data.total_receivable', 500)
            ->assertJsonPath('data.total_payable', 300)
            ->assertJsonPath('data.bank_balance', 900)
            ->assertJsonCount(2, 'data.banks');

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/dashboard?from_date=2026-05-01&to_date=2026-05-31')
            ->assertOk()
            ->assertJsonPath('data.total_sales', 1000);

        foreach ([
            'sales' => 2,
            'purchase' => 1,
            'receivable' => null,
            'payable' => null,
            'bank_balance' => 2,
        ] as $card => $rowCount) {
            $response = $this->actingAs($this->actor, 'sanctum')
                ->getJson("/api/accounting/reports/dashboard-details?card={$card}")
                ->assertOk()
                ->assertJsonStructure(['data' => ['rows']]);

            if ($rowCount !== null) {
                $response->assertJsonCount($rowCount, 'data.rows');
            }
        }
    });

    it('summarizes expenses, collections, and work orders for today, month, and year', function () {
        IncomeExpenseTransaction::factory()->create([
            'amount' => 120,
            'transaction_date' => today()->toDateString(),
        ]);
        IncomeExpenseTransaction::factory()->create([
            'amount' => 200,
            'transaction_date' => today()->subMonth()->toDateString(),
        ]);
        IncomeExpenseTransaction::factory()->create([
            'amount' => 500,
            'transaction_date' => today()->subYear()->toDateString(),
        ]);

        CustomerTransaction::factory()->payment()->create([
            'credit' => 300,
            'transaction_date' => today()->toDateString(),
        ]);
        CustomerTransaction::factory()->payment()->create([
            'credit' => 150,
            'transaction_date' => today()->subMonth()->toDateString(),
        ]);
        CustomerTransaction::factory()->payment()->create([
            'credit' => 999,
            'transaction_date' => today()->toDateString(),
            'status' => false,
        ]);
        CustomerTransaction::factory()->payment()->create([
            'credit' => 1000,
            'transaction_date' => today()->subYear()->toDateString(),
        ]);

        WorkOrder::factory()->create([
            'issue_date' => today()->toDateString(),
            'total_amount' => 1000,
        ]);
        WorkOrder::factory()->create([
            'issue_date' => today()->subMonth()->toDateString(),
            'total_amount' => 2000,
        ]);
        WorkOrder::factory()->create([
            'issue_date' => today()->subYear()->toDateString(),
            'total_amount' => 4000,
        ]);

        expect(IncomeExpenseTransaction::query()
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [today()->startOfYear()->toDateString(), today()->toDateString()])
            ->sum('amount'))->toBe(320.0);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('data.activity_summary.today.expense', 120)
            ->assertJsonPath('data.activity_summary.today.collection', 300)
            ->assertJsonPath('data.activity_summary.today.work_orders_count', 1)
            ->assertJsonPath('data.activity_summary.today.work_orders_amount', 1000)
            ->assertJsonPath('data.activity_summary.this_month.expense', 320)
            ->assertJsonPath('data.activity_summary.this_month.collection', 450)
            ->assertJsonPath('data.activity_summary.this_month.work_orders_count', 2)
            ->assertJsonPath('data.activity_summary.this_month.work_orders_amount', 3000)
            ->assertJsonPath('data.activity_summary.this_year.expense', 320)
            ->assertJsonPath('data.activity_summary.this_year.collection', 450)
            ->assertJsonPath('data.activity_summary.this_year.work_orders_count', 2)
            ->assertJsonPath('data.activity_summary.this_year.work_orders_amount', 3000);

        foreach (['collection', 'work_orders'] as $card) {
            $this->actingAs($this->actor, 'sanctum')
                ->getJson("/api/accounting/reports/dashboard-details?card={$card}&period=today")
                ->assertOk()
                ->assertJsonCount(1, 'data.rows');
        }
    });

    it('returns dashboard activity details within the requested date range', function () {
        IncomeExpenseTransaction::factory()->create([
            'amount' => 75,
            'transaction_date' => today()->toDateString(),
        ]);
        IncomeExpenseTransaction::factory()->create([
            'amount' => 200,
            'transaction_date' => today()->subDay()->toDateString(),
        ]);
        IncomeExpenseTransaction::factory()->income()->create([
            'amount' => 400,
            'transaction_date' => today()->toDateString(),
        ]);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/dashboard-details?card=expense&from_date='.today()->toDateString().'&to_date='.today()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.amount', 75)
            ->assertJsonPath('data.totals.amount', 75);
    });

    it('returns collection and work-order details for a dashboard period', function () {
        CustomerTransaction::factory()->payment()->create([
            'credit' => 45,
            'transaction_date' => today()->toDateString(),
        ]);
        WorkOrder::factory()->create([
            'issue_date' => today()->toDateString(),
            'total_amount' => 500,
        ]);

        foreach (['collection', 'work_orders'] as $card) {
            $this->actingAs($this->actor, 'sanctum')
                ->getJson("/api/accounting/reports/dashboard-details?card={$card}&period=today")
                ->assertOk()
                ->assertJsonCount(1, 'data.rows');
        }
    });
});

describe('cash transactions', function () {
    it("lists the selected accounts' journal lines in the date range with totals", function () {
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->cash, 1000, '2026-01-10');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->cash, 300, '2026-02-05');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->bank, 50, '2026-02-06');

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/cash-transactions?account_ids[]={$this->cash->id}&from_date=2026-01-01&to_date=2026-02-28")
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.date', '2026-01-10')
            ->assertJsonPath('data.rows.0.ledger_name', $this->cash->name)
            ->assertJsonPath('data.rows.0.debit', 1000)
            ->assertJsonPath('data.rows.1.credit', 300)
            ->assertJsonPath('data.total_debit', 1000)
            ->assertJsonPath('data.total_credit', 300);
    });
});

describe('supplier reports', function () {
    it('brings the balance forward and keeps a running due, skipping reversed entries', function () {
        $supplier = Supplier::factory()->create(['opening_balance' => 100]);
        SupplierTransaction::factory()->for($supplier)->create(['credit' => 400, 'debit' => 0, 'transaction_date' => '2026-01-05']);
        SupplierTransaction::factory()->for($supplier)->create(['credit' => 1000, 'debit' => 0, 'transaction_date' => '2026-02-01']);
        SupplierTransaction::factory()->for($supplier)->create(['credit' => 0, 'debit' => 600, 'transaction_date' => '2026-02-10', 'transaction_type' => 'Bill Payment']);
        SupplierTransaction::factory()->for($supplier)->create(['credit' => 999, 'debit' => 0, 'transaction_date' => '2026-02-11', 'status' => false]);
        SupplierTransaction::factory()->create(['credit' => 50, 'transaction_date' => '2026-02-02']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/supplier-statement?supplier_ids[]={$supplier->id}&from_date=2026-02-01&to_date=2026-02-28")
            ->assertOk()
            ->assertJsonPath('data.previous_balance', 500)
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.party_name', $supplier->name)
            ->assertJsonPath('data.rows.0.amount', 1000)
            ->assertJsonPath('data.rows.0.due', 1500)
            ->assertJsonPath('data.rows.1.paid', 600)
            ->assertJsonPath('data.rows.1.due', 900)
            ->assertJsonPath('data.total_amount', 1000)
            ->assertJsonPath('data.total_paid', 600)
            ->assertJsonPath('data.total_due', 900);
    });

    it("lists active suppliers' current balances", function () {
        $a = Supplier::factory()->create(['name' => 'A Supplier', 'opening_balance' => 100]);
        SupplierTransaction::factory()->for($a)->create(['credit' => 150, 'debit' => 0]);
        $b = Supplier::factory()->create(['name' => 'B Supplier', 'opening_balance' => 0]);
        SupplierTransaction::factory()->for($b)->create(['credit' => 50, 'debit' => 0]);
        Supplier::factory()->create(['active_status' => false, 'opening_balance' => 999]);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/supplier-balances')
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.name', 'A Supplier')
            ->assertJsonPath('data.total_current_balance', 300);
    });

    it('validates the supplier ids', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/supplier-statement?supplier_ids[]=999999')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['supplier_ids.0']]);
    });
});

describe('customer statement', function () {
    it('raises the due with invoices and lowers it with payments', function () {
        $customer = Customer::factory()->create(['opening_balance' => 200]);
        CustomerTransaction::factory()->for($customer)->create(['debit' => 500, 'credit' => 0, 'transaction_date' => '2026-03-01']);
        CustomerTransaction::factory()->for($customer)->create(['debit' => 0, 'credit' => 300, 'transaction_date' => '2026-03-05', 'transaction_type' => 'Payment Received']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/customer-statement?customer_ids[]={$customer->id}")
            ->assertOk()
            ->assertJsonPath('data.previous_balance', 200)
            ->assertJsonPath('data.rows.0.due', 700)
            ->assertJsonPath('data.rows.1.paid', 300)
            ->assertJsonPath('data.total_due', 400);
    });
});

describe('payment history', function () {
    it("lists a customer's payments received in a date range", function () {
        $customer = Customer::factory()->create(['name' => 'Rahim']);
        CustomerTransaction::factory()->for($customer)->create(['debit' => 500, 'credit' => 0, 'transaction_type' => 'Invoice', 'transaction_date' => '2026-03-01']);
        CustomerTransaction::factory()->for($customer)->create(['debit' => 0, 'credit' => 300, 'transaction_type' => 'Payment Received', 'payment_account_id' => $this->cash->id, 'transaction_date' => '2026-03-05']);
        CustomerTransaction::factory()->for($customer)->create(['debit' => 0, 'credit' => 120, 'transaction_type' => 'Payment Received', 'payment_account_id' => $this->bank->id, 'transaction_date' => '2026-03-20']);
        CustomerTransaction::factory()->for($customer)->create(['debit' => 0, 'credit' => 80, 'transaction_type' => 'Payment Received', 'status' => false, 'transaction_date' => '2026-03-10']);
        CustomerTransaction::factory()->for($customer)->create(['debit' => 0, 'credit' => 999, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-04-02']);
        CustomerTransaction::factory()->create(['debit' => 0, 'credit' => 777, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-03-06']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/customer-payments?customer_ids[]={$customer->id}&from_date=2026-03-01&to_date=2026-03-31")
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.party_name', 'Rahim')
            ->assertJsonPath('data.rows.0.amount', 300)
            ->assertJsonPath('data.rows.0.payment_account', $this->cash->name)
            ->assertJsonPath('data.rows.1.payment_account', $this->bank->name)
            ->assertJsonPath('data.total_amount', 420);
    });

    it("lists a supplier's payments with the account each was paid from", function () {
        $supplier = Supplier::factory()->create(['name' => 'Karim Traders']);
        SupplierTransaction::factory()->for($supplier)->create(['debit' => 0, 'credit' => 900, 'transaction_type' => 'Purchase', 'transaction_date' => '2026-05-01']);
        SupplierTransaction::factory()->for($supplier)->create(['debit' => 400, 'credit' => 0, 'transaction_type' => 'Bill Payment', 'payment_account_id' => $this->cash->id, 'transaction_date' => '2026-05-03']);
        $viaPayment = SupplierTransaction::factory()->for($supplier)->create(['debit' => 250, 'credit' => 250, 'transaction_type' => 'Direct Payment', 'transaction_date' => '2026-05-08']);
        SupplierPayment::factory()->for($supplier)->create(['payment_account_id' => $this->bank->id, 'supplier_transaction_id' => $viaPayment->id]);
        SupplierTransaction::factory()->for($supplier)->create(['debit' => 100, 'credit' => 0, 'transaction_type' => 'Bill Payment', 'transaction_date' => '2026-06-01']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/supplier-payments?from_date=2026-05-01&to_date=2026-05-31')
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.party_name', 'Karim Traders')
            ->assertJsonPath('data.rows.0.payment_account', $this->cash->name)
            ->assertJsonPath('data.rows.1.amount', 250)
            ->assertJsonPath('data.rows.1.payment_account', $this->bank->name)
            ->assertJsonPath('data.total_amount', 650);
    });

    it('validates the customer ids', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/customer-payments?customer_ids[]=999999')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['customer_ids.0']]);
    });
});

describe('purchase and sales reports', function () {
    it('lists purchases by credit account with VAT and net totals', function () {
        $payable = ChartOfAccount::query()->where('account_number', '2010')->first();
        Purchase::factory()->withTotal(110, 10)->create(['credit_account_id' => $payable->id, 'purchase_date' => '2026-04-02']);
        Purchase::factory()->withTotal(55, 5)->create(['credit_account_id' => $payable->id, 'purchase_date' => '2026-04-20']);
        Purchase::factory()->create(['credit_account_id' => $this->cash->id, 'purchase_date' => '2026-04-03']);
        Purchase::factory()->create(['credit_account_id' => $payable->id, 'purchase_date' => '2026-05-01']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/expense-details?account_ids[]={$payable->id}&from_date=2026-04-01&to_date=2026-04-30")
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.ledger_name', $payable->name)
            ->assertJsonPath('data.total_vat', 15)
            ->assertJsonPath('data.total_net_amount', 165);
    });

    it('summarises sales against purchases with a running balance', function () {
        Sale::factory()->withTotal(1000)->create(['issue_date' => '2026-05-02']);
        Purchase::factory()->withTotal(400)->create(['purchase_date' => '2026-05-02']);
        Sale::factory()->withTotal(250)->create(['issue_date' => '2026-05-10']);
        Sale::factory()->withTotal(999)->create(['issue_date' => '2026-06-01']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/sales-purchase-summary?from_date=2026-05-01&to_date=2026-05-31')
            ->assertOk()
            ->assertJsonCount(3, 'data.rows')
            ->assertJsonPath('data.rows.0.type', 'Purchase')
            ->assertJsonPath('data.rows.0.balance', -400)
            ->assertJsonPath('data.rows.1.balance', 600)
            ->assertJsonPath('data.rows.2.balance', 850)
            ->assertJsonPath('data.total_sales', 1250)
            ->assertJsonPath('data.total_purchase', 400)
            ->assertJsonPath('data.balance', 850);
    });

    it('requires the summary date range', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/sales-purchase-summary')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['from_date', 'to_date']]);
    });

    it("lists a customer's sales with paid and due totals", function () {
        $customer = Customer::factory()->create();
        $paid = Sale::factory()->for($customer)->withTotal(1000)->create(['issue_date' => '2026-06-01']);
        CustomerTransaction::factory()->for($customer)->create(['transaction_type' => 'Payment Received', 'invoice_no' => $paid->invoice_number, 'debit' => 0, 'credit' => 400]);
        Sale::factory()->for($customer)->withTotal(500)->create(['issue_date' => '2026-06-15']);
        Sale::factory()->create(['issue_date' => '2026-06-10']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/sales?customer_id={$customer->id}&from_date=2026-06-01&to_date=2026-06-30")
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.due_amount', 600)
            ->assertJsonPath('data.totals.net_total', 1500)
            ->assertJsonPath('data.totals.paid_amount', 400)
            ->assertJsonPath('data.totals.due_amount', 1100);
    });

    it("lists the chosen suppliers' approved purchases invoice by invoice with approved payments", function () {
        $first = Supplier::factory()->create();
        $second = Supplier::factory()->create();
        $paid = Purchase::factory()->for($first)->withTotal(1000)->create(['purchase_date' => '2026-06-01']);
        SupplierPayment::factory()->for($first)->create(['purchase_id' => $paid->id, 'bill_amount' => 400]);
        SupplierPayment::factory()->for($first)->pending()->create(['purchase_id' => $paid->id, 'bill_amount' => 100]);
        Purchase::factory()->for($second)->withTotal(500)->create(['purchase_date' => '2026-06-15']);
        Purchase::factory()->for($first)->pending()->withTotal(700)->create(['purchase_date' => '2026-06-10']);
        Purchase::factory()->for($first)->withTotal(800)->create(['purchase_date' => '2026-07-01']);
        Purchase::factory()->withTotal(900)->create(['purchase_date' => '2026-06-05']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/purchases?supplier_ids[]={$first->id}&supplier_ids[]={$second->id}&from_date=2026-06-01&to_date=2026-06-30")
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.invoice_number', $paid->invoice_number)
            ->assertJsonPath('data.rows.0.paid_amount', 400)
            ->assertJsonPath('data.rows.0.due_amount', 600)
            ->assertJsonPath('data.totals.net_total', 1500)
            ->assertJsonPath('data.totals.paid_amount', 400)
            ->assertJsonPath('data.totals.due_amount', 1100);
    });

    it('filters the purchase register by work order', function () {
        $firstWorkOrder = WorkOrder::factory()->create();
        $secondWorkOrder = WorkOrder::factory()->create();
        $matching = Purchase::factory()->withTotal(1000)->create([
            'purchase_date' => '2026-06-01',
            'work_order_id' => $firstWorkOrder->id,
        ]);
        Purchase::factory()->withTotal(500)->create([
            'purchase_date' => '2026-06-05',
            'work_order_id' => $secondWorkOrder->id,
        ]);
        Purchase::factory()->withTotal(300)->create(['purchase_date' => '2026-06-06']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/purchases?work_order_id={$firstWorkOrder->id}&from_date=2026-06-01&to_date=2026-06-30")
            ->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.invoice_number', $matching->invoice_number)
            ->assertJsonPath('data.totals.net_total', 1000);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/purchases?work_order_id=999999')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['work_order_id']]);
    });

    it("lists the line items of the chosen suppliers' approved purchases", function () {
        $supplier = Supplier::factory()->create();
        $purchase = Purchase::factory()->for($supplier)
            ->has(PurchaseItem::factory()->state(['item_name' => 'Cement', 'qty' => 50, 'unit_price' => 520, 'discount' => 0, 'vat' => 0]), 'items')
            ->has(PurchaseItem::factory()->state(['item_name' => 'Rod', 'qty' => 2, 'unit_price' => 1000, 'discount' => 100, 'vat' => 50]), 'items')
            ->create(['purchase_date' => '2026-06-01']);
        Purchase::factory()->for($supplier)->pending()->withTotal(700)->create(['purchase_date' => '2026-06-10']);
        Purchase::factory()->withTotal(900)->create(['purchase_date' => '2026-06-05']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/purchase-items?supplier_ids[]={$supplier->id}&from_date=2026-06-01&to_date=2026-06-30")
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.item_name', 'Cement')
            ->assertJsonPath('data.rows.0.invoice_number', $purchase->invoice_number)
            ->assertJsonPath('data.rows.0.total_amount', 26000)
            ->assertJsonPath('data.rows.1.total_amount', 1950)
            ->assertJsonPath('data.totals.total_amount', 27950);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/purchase-items?supplier_ids[]=999999')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['supplier_ids.0']]);
    });

    it('filters the purchase item details by work order', function () {
        $firstWorkOrder = WorkOrder::factory()->create();
        $secondWorkOrder = WorkOrder::factory()->create();
        $matching = Purchase::factory()
            ->has(PurchaseItem::factory()->state(['item_name' => 'Cement', 'qty' => 2, 'unit_price' => 500, 'discount' => 0, 'vat' => 0]), 'items')
            ->create(['purchase_date' => '2026-06-01', 'work_order_id' => $firstWorkOrder->id]);
        Purchase::factory()
            ->has(PurchaseItem::factory()->state(['item_name' => 'Rod', 'qty' => 1, 'unit_price' => 1000, 'discount' => 0, 'vat' => 0]), 'items')
            ->create(['purchase_date' => '2026-06-02', 'work_order_id' => $secondWorkOrder->id]);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/purchase-items?work_order_id={$firstWorkOrder->id}&from_date=2026-06-01&to_date=2026-06-30")
            ->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.invoice_number', $matching->invoice_number)
            ->assertJsonPath('data.rows.0.item_name', 'Cement')
            ->assertJsonPath('data.totals.total_amount', 1000);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/purchase-items?work_order_id=999999')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['work_order_id']]);
    });

    it('filters the purchase item details by product', function () {
        $product = Product::factory()->create(['name' => 'Cement']);
        $otherProduct = Product::factory()->create(['name' => 'Rod']);
        $matching = Purchase::factory()
            ->has(PurchaseItem::factory()->state(['product_id' => $product->id, 'item_name' => 'Cement', 'qty' => 2, 'unit_price' => 500, 'discount' => 0, 'vat' => 0]), 'items')
            ->create(['purchase_date' => '2026-06-01']);
        Purchase::factory()
            ->has(PurchaseItem::factory()->state(['product_id' => $otherProduct->id, 'item_name' => 'Rod', 'qty' => 1, 'unit_price' => 1000, 'discount' => 0, 'vat' => 0]), 'items')
            ->create(['purchase_date' => '2026-06-02']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/purchase-items?product_id={$product->id}&from_date=2026-06-01&to_date=2026-06-30")
            ->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.invoice_number', $matching->invoice_number)
            ->assertJsonPath('data.rows.0.item_name', 'Cement')
            ->assertJsonPath('data.totals.total_amount', 1000);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/purchase-items?product_id=999999')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['product_id']]);
    });

    it('filters the purchase item details to custom items', function () {
        $product = Product::factory()->create(['name' => 'Cement']);
        Purchase::factory()
            ->has(PurchaseItem::factory()->state(['product_id' => $product->id, 'item_name' => 'Cement', 'qty' => 1, 'unit_price' => 1000, 'discount' => 0, 'vat' => 0]), 'items')
            ->create(['purchase_date' => '2026-06-01']);
        $custom = Purchase::factory()
            ->has(PurchaseItem::factory()->state(['product_id' => null, 'item_name' => 'Custom Labour', 'qty' => 2, 'unit_price' => 500, 'discount' => 0, 'vat' => 0]), 'items')
            ->create(['purchase_date' => '2026-06-02']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/purchase-items?custom_only=1&from_date=2026-06-01&to_date=2026-06-30')
            ->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.invoice_number', $custom->invoice_number)
            ->assertJsonPath('data.rows.0.item_name', 'Custom Labour')
            ->assertJsonPath('data.totals.total_amount', 1000);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/purchase-items?custom_only=not-a-boolean')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['custom_only']]);
    });
});

describe('bank reconciliation', function () {
    beforeEach(function () {
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->bank, 5000, '2026-03-01');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->bank, 1200, '2026-03-10');
        postIncomeExpense($this->actor, 'income', $this->revenue, $this->bank, 800, '2026-03-30');
        postIncomeExpense($this->actor, 'expense', $this->rent, $this->bank, 300, '2026-03-31');

        $this->bankLines = AccountTransactionDetail::query()
            ->where('chart_of_account_id', $this->bank->id)
            ->orderBy('id')
            ->get();
    });

    it('adjusts the book balance by the deposits and payments not yet cleared', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->patchJson('/api/accounting/reports/bank-reconciliation/cleared', [
                'account_id' => $this->bank->id,
                'line_ids' => $this->bankLines->take(2)->pluck('id')->all(),
                'cleared_date' => '2026-03-15',
            ])
            ->assertOk()
            ->assertJsonPath('data.updated', 2);
        approvePending();

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/bank-reconciliation?account_id={$this->bank->id}&from_date=2026-03-01&to_date=2026-03-31&statement_balance=3800")
            ->assertOk()
            ->assertJsonCount(4, 'data.transactions')
            ->assertJsonPath('data.transactions.0.is_cleared', true)
            ->assertJsonPath('data.transactions.2.is_cleared', false)
            ->assertJsonPath('data.book_balance', 4300)
            ->assertJsonPath('data.outstanding_deposits', 800)
            ->assertJsonPath('data.outstanding_payments', 300)
            ->assertJsonPath('data.adjusted_balance', 3800)
            ->assertJsonPath('data.difference', 0)
            ->assertJsonPath('data.is_reconciled', true);
    });

    it('treats a line cleared after the statement date as outstanding and keeps older outstanding lines', function () {
        $this->bankLines[0]->update(['cleared_date' => '2026-04-02']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/bank-reconciliation?account_id={$this->bank->id}&from_date=2026-03-20&to_date=2026-03-31&statement_balance=1000")
            ->assertOk()
            ->assertJsonCount(4, 'data.transactions')
            ->assertJsonPath('data.transactions.0.is_cleared', false)
            ->assertJsonPath('data.outstanding_deposits', 5800)
            ->assertJsonPath('data.outstanding_payments', 1500)
            ->assertJsonPath('data.adjusted_balance', 0)
            ->assertJsonPath('data.difference', 1000)
            ->assertJsonPath('data.is_reconciled', false);
    });

    it('leaves the difference out without a statement balance', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/bank-reconciliation?account_id={$this->bank->id}&to_date=2026-03-31")
            ->assertOk()
            ->assertJsonPath('data.statement_balance', null)
            ->assertJsonPath('data.difference', null)
            ->assertJsonPath('data.is_reconciled', null);
    });

    it('unticks cleared lines when no date is sent', function () {
        $this->bankLines[0]->update(['cleared_date' => '2026-03-02']);

        $this->actingAs($this->actor, 'sanctum')
            ->patchJson('/api/accounting/reports/bank-reconciliation/cleared', [
                'account_id' => $this->bank->id,
                'line_ids' => [$this->bankLines[0]->id],
                'cleared_date' => null,
            ])
            ->assertOk();
        approvePending();

        expect($this->bankLines[0]->fresh()->cleared_date)->toBeNull();
    });

    it('rejects lines of another account or a cleared date before the entry', function () {
        $revenueLine = AccountTransactionDetail::query()->where('chart_of_account_id', $this->revenue->id)->first();

        $this->actingAs($this->actor, 'sanctum')
            ->patchJson('/api/accounting/reports/bank-reconciliation/cleared', [
                'account_id' => $this->bank->id,
                'line_ids' => [$revenueLine->id],
                'cleared_date' => '2026-03-31',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['line_ids']]);

        $this->actingAs($this->actor, 'sanctum')
            ->patchJson('/api/accounting/reports/bank-reconciliation/cleared', [
                'account_id' => $this->bank->id,
                'line_ids' => [$this->bankLines[3]->id],
                'cleared_date' => '2026-03-15',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['cleared_date']]);
    });

    it('only reconciles asset accounts', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/bank-reconciliation?account_id={$this->revenue->id}&to_date=2026-03-31")
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['account_id']]);
    });

    it('requires the account-reports.reconcile permission to tick lines off', function () {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('account-reports.view', 'web'));

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/accounting/reports/bank-reconciliation?account_id={$this->bank->id}&to_date=2026-03-31")
            ->assertOk();

        $this->actingAs($viewer, 'sanctum')
            ->patchJson('/api/accounting/reports/bank-reconciliation/cleared', [
                'account_id' => $this->bank->id,
                'line_ids' => [$this->bankLines[0]->id],
                'cleared_date' => '2026-03-31',
            ])
            ->assertStatus(403);
    });
});

describe('work order collections', function () {
    it("lists each work order's billed, collected and due amounts", function () {
        $customer = Customer::factory()->create(['name' => 'WO Customer']);
        $workOrder = WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-05-02', 'total_amount' => 10000, 'retention_percent' => 10, 'status' => 'In Progress']);
        CustomerTransaction::factory()->for($customer)->create(['work_order_id' => $workOrder->id, 'debit' => 6000, 'credit' => 0, 'transaction_date' => '2026-05-05']);
        CustomerTransaction::factory()->for($customer)->create(['work_order_id' => $workOrder->id, 'debit' => 0, 'credit' => 2500, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-05-10']);
        CustomerTransaction::factory()->for($customer)->create(['work_order_id' => $workOrder->id, 'debit' => 0, 'credit' => 900, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-05-11', 'status' => false]);
        WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-07-01']);
        WorkOrder::factory()->create(['issue_date' => '2026-05-03']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/work-order-collections?customer_id={$customer->id}&from_date=2026-05-01&to_date=2026-05-31")
            ->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.work_order_no', $workOrder->work_order_no)
            ->assertJsonPath('data.rows.0.customer_name', 'WO Customer')
            ->assertJsonPath('data.rows.0.retention_amount', 1000)
            ->assertJsonPath('data.rows.0.billed_amount', 6000)
            ->assertJsonPath('data.rows.0.collected_amount', 2500)
            ->assertJsonPath('data.rows.0.due_amount', 7500)
            ->assertJsonPath('data.totals.due_amount', 7500);
    });

    it('filters by status and validates it', function () {
        WorkOrder::factory()->create(['status' => 'Completed']);
        WorkOrder::factory()->create(['status' => 'Pending']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/work-order-collections?status=Completed')
            ->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.status', 'Completed');

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/work-order-collections?status=Unknown')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['status']]);
    });
});

describe('sales dashboard', function () {
    it('summarises work orders by status and lists completed work orders still owing money', function () {
        $customer = Customer::factory()->create(['name' => 'Dash Customer']);
        $completed = WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-05-02', 'total_amount' => 10000, 'status' => 'Completed']);
        $settled = WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-05-03', 'total_amount' => 4000, 'status' => 'Completed']);
        WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-05-04', 'total_amount' => 3000, 'status' => 'In Progress']);
        WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-07-04', 'total_amount' => 9999, 'status' => 'Pending']);
        CustomerTransaction::factory()->for($customer)->create(['work_order_id' => $completed->id, 'debit' => 0, 'credit' => 2500, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-05-10']);
        CustomerTransaction::factory()->for($customer)->create(['work_order_id' => $completed->id, 'debit' => 0, 'credit' => 900, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-05-11', 'status' => false]);
        CustomerTransaction::factory()->for($customer)->create(['work_order_id' => $settled->id, 'debit' => 0, 'credit' => 4000, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-05-12']);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/sales-dashboard?from_date=2026-05-01&to_date=2026-05-31')
            ->assertOk()
            ->assertJsonPath('data.work_orders.count', 3)
            ->assertJsonPath('data.work_orders.total_amount', 17000)
            ->assertJsonPath('data.completed.count', 2)
            ->assertJsonPath('data.completed.total_amount', 14000)
            ->assertJsonPath('data.outstanding_due.count', 1)
            ->assertJsonPath('data.outstanding_due.amount', 7500)
            ->assertJsonCount(1, 'data.due_rows')
            ->assertJsonPath('data.due_rows.0.customer_name', 'Dash Customer')
            ->assertJsonPath('data.due_rows.0.paid_amount', 2500)
            ->assertJsonPath('data.due_rows.0.due_amount', 7500)
            ->assertJsonPath('data.status_overview.0.status', 'Pending')
            ->assertJsonPath('data.status_overview.0.count', 0);
    });

    it('narrows the work order totals by status and validates it', function () {
        WorkOrder::factory()->create(['status' => 'Pending', 'total_amount' => 100]);
        WorkOrder::factory()->create(['status' => 'Completed', 'total_amount' => 200]);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/sales-dashboard?status=Pending')
            ->assertOk()
            ->assertJsonPath('data.work_orders.count', 1)
            ->assertJsonPath('data.work_orders.total_amount', 100)
            ->assertJsonCount(1, 'data.status_overview');

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/sales-dashboard?status=Unknown')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['status']]);
    });

    it('lists the work orders behind each work order value, adding up to it', function () {
        $customer = Customer::factory()->create();
        $completed = WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-05-02', 'total_amount' => 10000, 'status' => 'Completed']);
        $settled = WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-05-03', 'total_amount' => 4000, 'status' => 'Completed']);
        WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-05-04', 'total_amount' => 3000, 'status' => 'Pending']);
        WorkOrder::factory()->for($customer)->create(['issue_date' => '2026-07-04', 'total_amount' => 9999, 'status' => 'Pending']);
        CustomerTransaction::factory()->for($customer)->create(['work_order_id' => $completed->id, 'debit' => 0, 'credit' => 2500, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-05-10']);
        CustomerTransaction::factory()->for($customer)->create(['work_order_id' => $settled->id, 'debit' => 0, 'credit' => 4000, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-05-12']);

        $details = fn (string $query) => $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/sales-dashboard-details?from_date=2026-05-01&to_date=2026-05-31&{$query}")
            ->assertOk();

        $details('card=work_orders')
            ->assertJsonCount(3, 'data.rows')
            ->assertJsonPath('data.totals.total_amount', 17000);
        $details('card=work_orders&status=Pending')
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.totals.total_amount', 3000);
        $details('card=completed')
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.totals.total_amount', 14000);
        $details('card=outstanding_due')
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.id', $completed->id)
            ->assertJsonPath('data.totals.due_amount', 7500);
    });

    it('lists the invoices behind each sales value and validates the card', function () {
        $customer = Customer::factory()->create();
        $paid = Sale::factory()->for($customer)->withTotal(1000)->create(['issue_date' => '2026-05-02']);
        Sale::factory()->for($customer)->withTotal(600)->create(['issue_date' => '2026-05-03']);
        CustomerTransaction::factory()->for($customer)->create(['invoice_no' => $paid->invoice_number, 'debit' => 0, 'credit' => 1000, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-05-10']);

        $details = fn (string $card) => $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/sales-dashboard-details?card={$card}")
            ->assertOk();

        $details('sales')->assertJsonCount(2, 'data.rows')->assertJsonPath('data.totals.net_total', 1600);
        $details('received')->assertJsonCount(1, 'data.rows')->assertJsonPath('data.totals.paid_amount', 1000);
        $details('outstanding')->assertJsonCount(1, 'data.rows')->assertJsonPath('data.totals.outstanding_amount', 600);
        $details('largest')->assertJsonCount(1, 'data.rows')->assertJsonPath('data.rows.0.id', $paid->id);

        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/sales-dashboard-details?card=unknown')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['card']]);
    });
});

describe('customer collections', function () {
    beforeEach(function () {
        $this->customer = Customer::factory()->create(['name' => 'Monthly Customer', 'opening_balance' => 100]);
        CustomerTransaction::factory()->for($this->customer)->create(['debit' => 400, 'credit' => 0, 'transaction_date' => '2025-12-20']);
        CustomerTransaction::factory()->for($this->customer)->create(['debit' => 1000, 'credit' => 0, 'transaction_date' => '2026-01-05']);
        CustomerTransaction::factory()->for($this->customer)->create(['debit' => 0, 'credit' => 700, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-01-25']);
        CustomerTransaction::factory()->for($this->customer)->create(['debit' => 0, 'credit' => 300, 'transaction_type' => 'Payment Received', 'transaction_date' => '2026-03-31']);
        CustomerTransaction::factory()->for($this->customer)->create(['debit' => 0, 'credit' => 999, 'transaction_date' => '2026-03-15', 'status' => false]);
    });

    it("summarises each customer's billing, collection and running due per month", function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/customer-collections?period=monthly&customer_ids[]={$this->customer->id}&from_date=2026-01-01&to_date=2026-03-31")
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.period', '2026-01')
            ->assertJsonPath('data.rows.0.customer_name', 'Monthly Customer')
            ->assertJsonPath('data.rows.0.billed_amount', 1000)
            ->assertJsonPath('data.rows.0.collected_amount', 700)
            ->assertJsonPath('data.rows.0.due_amount', 800)
            ->assertJsonPath('data.rows.1.period', '2026-03')
            ->assertJsonPath('data.rows.1.collected_amount', 300)
            ->assertJsonPath('data.rows.1.due_amount', 500)
            ->assertJsonPath('data.total_collected', 1000)
            ->assertJsonPath('data.total_due', 500);
    });

    it('groups the same entries per year', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/customer-collections?period=yearly&customer_ids[]={$this->customer->id}&from_date=2025-01-01&to_date=2026-12-31")
            ->assertOk()
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.period', '2025')
            ->assertJsonPath('data.rows.0.due_amount', 500)
            ->assertJsonPath('data.rows.1.period', '2026')
            ->assertJsonPath('data.rows.1.billed_amount', 1000)
            ->assertJsonPath('data.rows.1.collected_amount', 1000)
            ->assertJsonPath('data.rows.1.due_amount', 500);
    });

    it('requires the period and date range', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/customer-collections?period=weekly')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['period', 'from_date', 'to_date']]);
    });
});

describe('work order profitability', function () {
    beforeEach(function () {
        $this->workOrder = WorkOrder::factory()->create(['work_order_no' => 'WO-PL-1', 'issue_date' => '2026-05-01', 'total_amount' => 20000]);
        Sale::factory()->withTotal(12000)->create(['customer_id' => $this->workOrder->customer_id, 'work_order_id' => $this->workOrder->id, 'issue_date' => '2026-05-10']);
        Purchase::factory()->withTotal(4000)->create(['work_order_id' => $this->workOrder->id, 'purchase_date' => '2026-05-05']);
        Purchase::factory()->withTotal(999)->create(['work_order_id' => $this->workOrder->id, 'purchase_date' => '2026-07-05']);
        IncomeExpenseTransaction::factory()->create(['work_order_id' => $this->workOrder->id, 'transaction_date' => '2026-05-06', 'amount' => 1500]);
        IncomeExpenseTransaction::factory()->income()->create(['work_order_id' => $this->workOrder->id, 'transaction_date' => '2026-05-07', 'amount' => 500]);
        Purchase::factory()->withTotal(7777)->create(['purchase_date' => '2026-05-05']);
    });

    it("sums each work order's sales, purchases and expenses in the range", function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/work-order-profitability?from_date=2026-05-01&to_date=2026-05-31')
            ->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.work_order_no', 'WO-PL-1')
            ->assertJsonPath('data.rows.0.sales_amount', 12000)
            ->assertJsonPath('data.rows.0.other_income_amount', 500)
            ->assertJsonPath('data.rows.0.purchase_amount', 4000)
            ->assertJsonPath('data.rows.0.expense_amount', 1500)
            ->assertJsonPath('data.rows.0.total_cost', 5500)
            ->assertJsonPath('data.rows.0.profit_amount', 7000)
            ->assertJsonPath('data.totals.profit_amount', 7000);
    });

    it('lists one work order\'s sales, purchases and expenses in date order', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/accounting/reports/work-order-details?work_order_id={$this->workOrder->id}&from_date=2026-05-01&to_date=2026-05-31")
            ->assertOk()
            ->assertJsonPath('data.work_order.work_order_no', 'WO-PL-1')
            ->assertJsonCount(4, 'data.rows')
            ->assertJsonPath('data.rows.0.type', 'Purchase')
            ->assertJsonPath('data.rows.1.type', 'Expense')
            ->assertJsonPath('data.rows.2.type', 'Income')
            ->assertJsonPath('data.rows.3.type', 'Sale')
            ->assertJsonPath('data.total_income', 12500)
            ->assertJsonPath('data.total_cost', 5500)
            ->assertJsonPath('data.profit_amount', 7000);
    });

    it('requires a work order for the details', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->getJson('/api/accounting/reports/work-order-details')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['work_order_id']]);
    });
});
