<?php

use App\Models\AccountTransaction;
use App\Models\Customer;
use App\Models\FundTransfer;
use App\Models\IncomeExpenseTransaction;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Database\Seeders\DemoDataSeeder;

it('seeds demo data for every accounting module and can be run twice', function () {
    adminUser();

    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(Product::count())->toBe(10)
        ->and(Customer::count())->toBe(6)
        ->and(Supplier::count())->toBe(5)
        ->and(Sale::count())->toBe(4)
        ->and(Purchase::count())->toBe(3)
        ->and(SupplierPayment::count())->toBe(2)
        ->and(FundTransfer::count())->toBe(1)
        ->and(IncomeExpenseTransaction::count())->toBe(3)
        ->and(SaleItem::whereNotNull('product_id')->count())->toBe(SaleItem::count())
        ->and(PurchaseItem::whereNotNull('product_id')->count())->toBe(PurchaseItem::count())
        ->and(Sale::whereNull('approved_at')->count())->toBe(0)
        ->and(Purchase::whereNull('approved_at')->count())->toBe(0)
        ->and(SupplierPayment::whereNull('approved_at')->count())->toBe(0)
        ->and(FundTransfer::whereNull('approved_at')->count())->toBe(0)
        ->and(IncomeExpenseTransaction::whereNull('approved_at')->count())->toBe(0)
        ->and(AccountTransaction::query()->whereMorphedTo('source', Sale::first())->exists())->toBeTrue()
        ->and(AccountTransaction::query()->whereMorphedTo('source', Purchase::first())->exists())->toBeTrue()
        ->and(AccountTransaction::query()->whereMorphedTo('source', FundTransfer::first())->exists())->toBeTrue()
        ->and(AccountTransaction::query()->whereMorphedTo('source', IncomeExpenseTransaction::first())->exists())->toBeTrue();
});
