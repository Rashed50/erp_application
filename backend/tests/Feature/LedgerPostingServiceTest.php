<?php

use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\Supplier;
use App\Services\ApprovalService;
use App\Services\LedgerPostingService;
use App\Services\SupplierService;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(ChartOfAccountSeeder::class);

    $this->cash = ChartOfAccount::query()->where('account_number', '1010')->first();
    $this->bank = ChartOfAccount::query()->where('account_number', '1020')->first();
    $this->ledger = app(LedgerPostingService::class);
});

it('records a header with its debit and credit lines', function () {
    $entry = $this->ledger->post(null, ['tr_no' => 'TR-1', 'date' => '2026-03-01', 'general_particular' => 'Deposit'], [
        ['account_id' => $this->bank->id, 'debit' => 250],
        ['account_id' => $this->cash->id, 'credit' => 250],
    ]);

    expect((float) $entry->total_amount)->toBe(250.0)
        ->and($entry->details)->toHaveCount(2)
        ->and($this->bank->balance)->toBe(250.0)
        ->and($this->cash->balance)->toBe(-250.0);
});

it('refuses an entry whose debits and credits differ', function () {
    $this->ledger->post(null, ['date' => '2026-03-01'], [
        ['account_id' => $this->bank->id, 'debit' => 250],
        ['account_id' => $this->cash->id, 'credit' => 200],
    ]);
})->throws(LogicException::class);

it('skips zero-amount lines', function () {
    $entry = $this->ledger->post(null, ['date' => '2026-03-01'], [
        ['account_id' => $this->bank->id, 'debit' => 100],
        ['account_id' => $this->cash->id, 'credit' => 100],
        ['account_id' => $this->cash->id, 'debit' => 0],
    ]);

    expect($entry->details)->toHaveCount(2);
});

it('cancels every entry a record posted without destroying its history', function () {
    $supplier = Supplier::factory()->create();
    $lines = [['account_id' => $this->bank->id, 'debit' => 10], ['account_id' => $this->cash->id, 'credit' => 10]];
    $this->ledger->post($supplier, ['date' => '2026-03-01'], $lines);
    $this->ledger->post($supplier, ['date' => '2026-03-02'], $lines);

    $this->ledger->reverse($supplier);

    expect(AccountTransaction::count())->toBe(4)
        ->and(AccountTransaction::whereNotNull('reversal_of_id')->count())->toBe(2)
        ->and($this->bank->balance)->toBe(0.0)
        ->and($this->ledger->activeEntryFor($supplier))->toBeNull();
});

it('cancels a record\'s entries with mirror-image reversal entries, only once', function () {
    $supplier = Supplier::factory()->create();
    $lines = [['account_id' => $this->bank->id, 'debit' => 10], ['account_id' => $this->cash->id, 'credit' => 10]];
    $original = $this->ledger->post($supplier, ['tr_no' => 'TR-9', 'date' => '2026-03-01'], $lines);

    $this->ledger->postReversal($supplier, 'Reversal', '2026-03-05');
    $this->ledger->postReversal($supplier, 'Reversal', '2026-03-05');

    $reversal = AccountTransaction::query()->where('reversal_of_id', $original->id)->with('details')->sole();

    expect(AccountTransaction::count())->toBe(2)
        ->and($reversal->tr_no)->toBe('TR-9')
        ->and($reversal->date->toDateString())->toBe('2026-03-05')
        ->and((float) $reversal->details->firstWhere('chart_of_account_id', $this->bank->id)->credit)->toBe(10.0)
        ->and($this->bank->balance)->toBe(0.0)
        ->and($this->cash->balance)->toBe(0.0)
        ->and($this->ledger->entryFor($supplier)->id)->toBe($original->id);
});

it('posts a supplier opening balance against the Assets group account', function () {
    $suppliers = app(SupplierService::class);
    $supplier = $suppliers->create(['name' => 'Opening Supplier', 'opening_balance' => 700]);
    $suppliers->approve($supplier);

    $entry = $this->ledger->entryFor($supplier);
    $assets = ChartOfAccount::query()->where('account_number', '1000')->first();
    $payable = ChartOfAccount::query()->where('account_number', '2010')->first();

    expect($entry->general_particular)->toBe('initialize supplier account')
        ->and($assets->balance)->toBe(700.0)
        ->and($payable->balance)->toBe(700.0);
});

it('refuses negative amounts and lines that are both a debit and a credit', function (array $lines) {
    $this->ledger->post(null, ['date' => '2026-03-01'], $lines);
})->with([
    'negative debit' => [[
        ['account_id' => 1, 'debit' => -10],
        ['account_id' => 2, 'credit' => -10],
    ]],
    'both sides' => [[
        ['account_id' => 1, 'debit' => 10, 'credit' => 10],
        ['account_id' => 2, 'credit' => 0],
    ]],
])->throws(LogicException::class);

it('keeps sub-cent amounts out of the ledger', function () {
    $this->ledger->post(null, ['date' => '2026-03-01'], [
        ['account_id' => $this->bank->id, 'debit' => 10.004],
        ['account_id' => $this->cash->id, 'credit' => 10.00],
    ]);
})->throws(LogicException::class);

it('refuses to rewrite an entry after it has been reversed', function () {
    $supplier = Supplier::factory()->create();
    $original = $this->ledger->post($supplier, ['date' => '2026-03-01'], [
        ['account_id' => $this->bank->id, 'debit' => 10],
        ['account_id' => $this->cash->id, 'credit' => 10],
    ]);
    $this->ledger->postReversal($supplier, 'Cancelled', '2026-03-02');

    $this->ledger->repost($original, ['date' => '2026-03-01'], [
        ['account_id' => $this->bank->id, 'debit' => 20],
        ['account_id' => $this->cash->id, 'credit' => 20],
    ]);
})->throws(LogicException::class);

it('refuses to approve the same record twice', function () {
    $supplier = Supplier::factory()->pending()->create();
    $approval = app(ApprovalService::class);

    $approval->approve($supplier);

    $approval->approve($supplier);
})->throws(ValidationException::class);
