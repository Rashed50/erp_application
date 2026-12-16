<?php

use App\Http\Controllers\Controller;
use App\Models\Customer;

dataset('list endpoints', [
    '/api/accounting/cash-withdraws',
    '/api/accounting/internal-fund-transfer/list',
    '/api/accounting/purchase/payment/list',
    '/api/asset/assets',
    '/api/asset/disposals',
    '/api/asset/employee-inventory',
    '/api/asset/item-categories',
    '/api/asset/item-names',
    '/api/asset/item-sub-categories',
    '/api/asset/material-requests',
    '/api/asset/purchase-orders',
    '/api/asset/stock-transactions',
    '/api/asset/stocks',
    '/api/asset/transfers',
    '/api/asset/units',
    '/api/asset/warehouses',
    '/api/customers',
    '/api/hr/departments',
    '/api/hr/designations',
    '/api/hr/employee-advances',
    '/api/hr/employee-works',
    '/api/hr/employees',
    '/api/hr/salary-histories',
    '/api/income-expenses',
    '/api/ledger-accounts',
    '/api/products',
    '/api/purchases',
    '/api/quotations',
    '/api/roles',
    '/api/sales',
    '/api/suppliers',
    '/api/users',
    '/api/work-orders',
]);

it('never returns more than the maximum page size', function (string $url) {
    $this->actingAs(adminUser(), 'sanctum')
        ->getJson("{$url}?per_page=1000000")
        ->assertOk()
        ->assertJsonPath('data.meta.per_page', Controller::MAX_PER_PAGE);
})->with('list endpoints');

it('keeps a page size within the limit as asked', function () {
    $this->actingAs(adminUser(), 'sanctum')
        ->getJson('/api/customers?per_page=50')
        ->assertOk()
        ->assertJsonPath('data.meta.per_page', 50);
});

it('serves the rows beyond the first page on the following pages', function () {
    Customer::factory()->count(Controller::MAX_PER_PAGE + 5)->create();

    $this->actingAs(adminUser(), 'sanctum')
        ->getJson('/api/customers?per_page=1000000&page=2')
        ->assertOk()
        ->assertJsonCount(5, 'data.customers')
        ->assertJsonPath('data.meta.last_page', 2)
        ->assertJsonPath('data.meta.total', Controller::MAX_PER_PAGE + 5);
});

it('treats a page size below one as one', function () {
    $this->actingAs(adminUser(), 'sanctum')
        ->getJson('/api/customers?per_page=0')
        ->assertOk()
        ->assertJsonPath('data.meta.per_page', 1);
});
