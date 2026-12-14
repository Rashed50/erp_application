<?php

use App\Models\AccountTransaction;
use App\Models\Challan;
use App\Models\ChallanItem;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\Sale;
use App\Models\User;

/**
 * @return array<string, mixed>
 */
function challanPayload(Customer $customer, array $overrides = []): array
{
    return [
        'customer_id' => $customer->id,
        'work_order_id' => null,
        'description' => 'Mixing SS Tank Supply.',
        'issue_date' => '2026-12-15',
        'items' => [
            ['item_name' => 'Motor - 2.2KW', 'description' => null, 'qty' => 1, 'unit_id' => null],
            ['item_name' => 'VFD - 4 KW', 'description' => null, 'qty' => 2, 'unit_id' => null],
        ],
        ...$overrides,
    ];
}

describe('draft challan', function () {
    it('returns 403 without the sales.create permission', function () {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/challans', challanPayload($customer))
            ->assertStatus(403);
    });

    it('requires a customer and at least one item', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/challans', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id', 'issue_date', 'items'], 'data');
    });

    it('rejects an unapproved customer', function () {
        $customer = Customer::factory()->pending()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/challans', challanPayload($customer))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id'], 'data');
    });

    it('stores a draft with a monthly number and the user signature', function () {
        $this->travelTo('2026-12-15 10:00:00');

        $user = adminUser();
        $customer = Customer::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/challans', challanPayload($customer))
            ->assertStatus(201)
            ->assertJsonPath('data.challan_number', 'CH-2612-0001')
            ->assertJsonPath('data.sale_id', null)
            ->assertJsonPath('data.signature_by', $user->name)
            ->assertJsonPath('data.customer_name', $customer->name)
            ->assertJsonCount(2, 'data.items');

        $challan = Challan::query()->first();

        expect($challan)->not->toBeNull()
            ->and($challan->challan_number)->toBe('CH-2612-0001')
            ->and($challan->sale_id)->toBeNull()
            ->and(ChallanItem::query()->where('challan_id', $challan->id)->count())->toBe(2);
    });

    it('increments the number and resets in a new month', function () {
        $this->travelTo('2026-12-15 10:00:00');

        $user = adminUser();
        $customer = Customer::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/challans', challanPayload($customer))
            ->assertStatus(201);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/challans', challanPayload($customer))
            ->assertStatus(201)
            ->assertJsonPath('data.challan_number', 'CH-2612-0002');

        $this->travelTo('2027-01-05 10:00:00');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/challans', challanPayload($customer, ['issue_date' => '2027-01-05']))
            ->assertStatus(201)
            ->assertJsonPath('data.challan_number', 'CH-2701-0001');
    });
});

describe('challan from sale', function () {
    it('snapshots the sale and allows multiple challans', function () {
        $this->travelTo('2026-12-15 10:00:00');

        $sale = Sale::factory()->create();
        $user = adminUser();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/sales/{$sale->id}/challans")
            ->assertStatus(201)
            ->assertJsonPath('data.sale_id', $sale->id)
            ->assertJsonPath('data.customer_id', $sale->customer_id)
            ->assertJsonPath('data.challan_number', 'CH-2612-0001')
            ->assertJsonCount(1, 'data.items');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/sales/{$sale->id}/challans")
            ->assertStatus(201)
            ->assertJsonPath('data.challan_number', 'CH-2612-0002');

        expect(Challan::query()->where('sale_id', $sale->id)->count())->toBe(2);
    });

    it('does not post to the ledger or customer transactions', function () {
        $sale = Sale::factory()->create();
        $accountCount = AccountTransaction::query()->count();
        $customerCount = CustomerTransaction::query()->count();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson("/api/sales/{$sale->id}/challans")
            ->assertStatus(201);

        expect(AccountTransaction::query()->count())->toBe($accountCount)
            ->and(CustomerTransaction::query()->count())->toBe($customerCount);
    });
});
