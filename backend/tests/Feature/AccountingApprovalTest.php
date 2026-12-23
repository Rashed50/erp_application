<?php

use App\Models\ChartOfAccount;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\LedgerPostingService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Database\Seeders\ChartOfAccountSeeder;

beforeEach(function () {
    $this->seed(ChartOfAccountSeeder::class);

    $this->accounts = ChartOfAccount::query()->pluck('id', 'account_number');
    $this->ledger = app(LedgerPostingService::class);
});

it('books an approved sale as a receivable and revenue', function () {
    $sale = Sale::factory()->pending()->withTotal(120, 20)->create([
        'debit_account_id' => $this->accounts['1030'],
        'credit_account_id' => $this->accounts['4010'],
    ]);

    app(SaleService::class)->approve($sale);

    $entry = $this->ledger->activeEntryFor($sale)->load('details.account');
    expect($entry->details->mapWithKeys(fn ($line) => [
        $line->account->account_number => [(float) $line->debit, (float) $line->credit],
    ])->all())->toBe([
        '1030' => [120.0, 0.0],
        '4010' => [0.0, 120.0],
    ]);
});

it('books an approved purchase as an expense and a payable', function () {
    $purchase = Purchase::factory()->pending()->create([
        'debit_account_id' => $this->accounts['5010'],
        'credit_account_id' => $this->accounts['2010'],
        'net_total' => 80,
    ]);

    app(PurchaseService::class)->approve($purchase);

    $entry = $this->ledger->activeEntryFor($purchase)->load('details.account');
    expect($entry->details->mapWithKeys(fn ($line) => [
        $line->account->account_number => [(float) $line->debit, (float) $line->credit],
    ])->all())->toBe([
        '5010' => [80.0, 0.0],
        '2010' => [0.0, 80.0],
    ]);
});
