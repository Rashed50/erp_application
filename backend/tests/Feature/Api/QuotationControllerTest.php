<?php

use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;

function makeQuotation(Customer $customer, array $overrides = []): Quotation
{
    return Quotation::query()->create([
        'customer_id' => $customer->id,
        'invoice_number' => 'QUO-'.fake()->unique()->numerify('#####'),
        'issue_date' => '2026-09-01',
        'description' => 'Supply and installation',
        'notes' => 'Valid for 30 days',
        'total_amount' => 1000,
        'net_total' => 1000,
        ...$overrides,
    ]);
}

describe('options', function () {
    it('returns 401 when no token is provided', function () {
        $this->getJson('/api/quotations/options')->assertStatus(401);
    });

    it('returns 403 without the quotations.view permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/quotations/options')
            ->assertForbidden();
    });

    it('returns every quotation, latest issue date first, with only the invoice number and customer', function () {
        $customer = Customer::factory()->create(['name' => 'Acme Corporation']);
        foreach (range(1, 20) as $number) {
            makeQuotation($customer);
        }
        $latest = makeQuotation($customer, ['invoice_number' => 'QUO-LATEST', 'issue_date' => '2026-12-01']);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/quotations/options')
            ->assertOk()
            ->assertJsonCount(21, 'data')
            ->assertExactJsonStructure(['success', 'message', 'code', 'data' => ['*' => ['id', 'invoice_number', 'customer_id', 'customer_name']]])
            ->assertJsonPath('data.0', [
                'id' => $latest->id,
                'invoice_number' => 'QUO-LATEST',
                'customer_id' => $customer->id,
                'customer_name' => 'Acme Corporation',
            ]);
    });

    it('applies the same filters as the index', function () {
        $customer = Customer::factory()->create();
        $wanted = makeQuotation($customer, ['invoice_number' => 'QUO-AC-001']);
        makeQuotation($customer, ['invoice_number' => 'QUO-GX-002']);
        makeQuotation(Customer::factory()->create(), ['invoice_number' => 'QUO-AC-003']);
        makeQuotation($customer, ['invoice_number' => 'QUO-AC-004'])->delete();

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson("/api/quotations/options?search=QUO-AC&customer_id={$customer->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $wanted->id);
    });
});
