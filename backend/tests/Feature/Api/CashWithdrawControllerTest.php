<?php

use App\Models\AccountType;
use App\Models\CashWithdraw;
use App\Models\ChartOfAccount;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\ChartOfAccountSeeder;

beforeEach(function () {
    $this->seed(ChartOfAccountSeeder::class);

    $this->pettyCash = ChartOfAccount::query()->where('account_number', '1010')->first();
    $this->bank = ChartOfAccount::query()->where('account_number', '1020')->first();
    $this->employee = Employee::factory()->create();
});

/**
 * @return array<string, mixed>
 */
function cashWithdrawPayload(ChartOfAccount $from, ChartOfAccount $pettyCash, Employee $employee, array $overrides = []): array
{
    return [
        'credit_account_id' => $from->id,
        'debit_account_id' => $pettyCash->id,
        'withdraw_by_emp_id' => $employee->id,
        'withdraw_date' => today()->toDateString(),
        'amount' => 1500,
        'purpose' => 'Office petty expenses',
        ...$overrides,
    ];
}

describe('index', function () {
    it('returns 401 when no token is provided', function () {
        $this->getJson('/api/accounting/cash-withdraws')->assertStatus(401);
    });

    it('is forbidden without the view permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/accounting/cash-withdraws')
            ->assertForbidden();
    });

    it('lists withdrawals and filters them by employee', function () {
        CashWithdraw::factory()->create(['withdraw_by_emp_id' => $this->employee->id]);
        CashWithdraw::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson("/api/accounting/cash-withdraws?employee_id={$this->employee->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.withdraws')
            ->assertJsonPath('data.withdraws.0.withdraw_by_name', $this->employee->name);
    });
});

describe('store', function () {
    it('validates the required fields', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/accounting/cash-withdraws', [])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['credit_account_id', 'debit_account_id', 'withdraw_by_emp_id', 'withdraw_date', 'amount']]);
    });

    it('saves the withdrawal as pending without touching the ledger', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/accounting/cash-withdraws', cashWithdrawPayload($this->bank, $this->pettyCash, $this->employee))
            ->assertStatus(201)
            ->assertJsonPath('data.approved_at', null)
            ->assertJsonPath('data.amount', 1500);

        expect((float) $this->bank->fresh()->balance)->toBe(0.0)
            ->and((float) $this->pettyCash->fresh()->balance)->toBe(0.0);
    });

    it('rejects withdrawing into the same account', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/accounting/cash-withdraws', cashWithdrawPayload($this->bank, $this->bank, $this->employee))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['credit_account_id']]);
    });

    it('rejects accounts that are not assets on either side', function () {
        $expense = ChartOfAccount::factory()->create(['account_type_id' => AccountType::EXPENSE, 'is_transaction' => true]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/accounting/cash-withdraws', cashWithdrawPayload($expense, $this->pettyCash, $this->employee))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['credit_account_id']]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/accounting/cash-withdraws', cashWithdrawPayload($this->bank, $expense, $this->employee))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['debit_account_id']]);
    });

    it('rejects a future withdraw date', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/accounting/cash-withdraws', cashWithdrawPayload($this->bank, $this->pettyCash, $this->employee, [
                'withdraw_date' => today()->addDay()->toDateString(),
            ]))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['withdraw_date']]);
    });
});

describe('approve', function () {
    it('credits the source account and debits petty cash on approval', function () {
        $withdraw = CashWithdraw::factory()->pending()->create([
            'credit_account_id' => $this->bank->id,
            'debit_account_id' => $this->pettyCash->id,
            'amount' => 1500,
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson("/api/accounting/cash-withdraws/{$withdraw->id}/approve")
            ->assertOk();

        expect($withdraw->fresh()->isApproved())->toBeTrue()
            ->and((float) $this->bank->fresh()->balance)->toBe(-1500.0)
            ->and((float) $this->pettyCash->fresh()->balance)->toBe(1500.0);
    });

    it('refuses to approve twice', function () {
        $withdraw = CashWithdraw::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson("/api/accounting/cash-withdraws/{$withdraw->id}/approve")
            ->assertStatus(422);
    });
});

describe('report', function () {
    it('returns approved withdrawals in the date range for a petty cash account', function () {
        CashWithdraw::factory()->create(['debit_account_id' => $this->pettyCash->id, 'withdraw_date' => '2026-11-10', 'amount' => 100]);
        CashWithdraw::factory()->create(['debit_account_id' => $this->pettyCash->id, 'withdraw_date' => '2026-11-20', 'amount' => 250]);
        CashWithdraw::factory()->create(['debit_account_id' => $this->pettyCash->id, 'withdraw_date' => '2026-10-01']);
        CashWithdraw::factory()->pending()->create(['debit_account_id' => $this->pettyCash->id, 'withdraw_date' => '2026-11-15']);
        CashWithdraw::factory()->create(['withdraw_date' => '2026-11-15']);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson("/api/accounting/cash-withdraws/report?from_date=2026-11-01&to_date=2026-11-30&debit_account_id={$this->pettyCash->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.withdraws')
            ->assertJsonPath('data.withdraws.0.withdraw_date', '2026-11-10')
            ->assertJsonPath('data.total_amount', 350);
    });

    it('requires a date range', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/accounting/cash-withdraws/report')
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['from_date', 'to_date']]);
    });
});

describe('destroy', function () {
    it('reverses the postings and soft deletes the withdrawal', function () {
        $withdraw = CashWithdraw::factory()->pending()->create([
            'credit_account_id' => $this->bank->id,
            'debit_account_id' => $this->pettyCash->id,
            'amount' => 500,
        ]);
        approvePending(CashWithdraw::class);

        $this->actingAs(adminUser(), 'sanctum')
            ->deleteJson("/api/accounting/cash-withdraws/{$withdraw->id}")
            ->assertOk();

        $this->assertSoftDeleted($withdraw);
        expect((float) $this->bank->fresh()->balance)->toBe(0.0)
            ->and((float) $this->pettyCash->fresh()->balance)->toBe(0.0);
    });
});
