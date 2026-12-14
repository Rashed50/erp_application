<?php

use App\Models\AccountTransaction;
use App\Models\Challan;
use App\Models\ChallanItem;
use App\Models\ConcernCompany;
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

    it('stores the concern company, subject, notes and selected signer', function () {
        $this->travelTo('2026-12-15 10:00:00');

        $customer = Customer::factory()->create();
        $concern = ConcernCompany::create([
            'name' => 'SN Engineering Works',
            'address' => 'Gazipur',
            'email' => 'info@example.test',
            'phone' => '01700000000',
            'is_active' => true,
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/challans', challanPayload($customer, [
                'concern_company_id' => $concern->id,
                'signature_by' => 'MD. Sohel Rana',
                'subject' => 'Tank supply',
                'notes' => 'Deliver before 5 PM.',
            ]))
            ->assertStatus(201)
            ->assertJsonPath('data.challan_number', 'CH-2612-0001')
            ->assertJsonPath('data.concern_company_id', $concern->id)
            ->assertJsonPath('data.concern_company_name', 'SN Engineering Works')
            ->assertJsonPath('data.subject', 'Tank supply')
            ->assertJsonPath('data.notes', 'Deliver before 5 PM.')
            ->assertJsonPath('data.signature_by', 'MD. Sohel Rana');

        $this->assertDatabaseHas('challans', [
            'customer_id' => $customer->id,
            'concern_company_id' => $concern->id,
            'subject' => 'Tank supply',
            'notes' => 'Deliver before 5 PM.',
            'signature_by' => 'MD. Sohel Rana',
        ]);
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

describe('history', function () {
    it('lists challans newest first and searches', function () {
        $alpha = Customer::factory()->create(['name' => 'Alpha Traders']);
        $beta = Customer::factory()->create(['name' => 'Beta Ltd']);

        Challan::factory()->create([
            'customer_id' => $alpha->id,
            'challan_number' => 'CH-2612-0001',
            'issue_date' => '2026-12-10',
        ]);
        Challan::factory()->create([
            'customer_id' => $beta->id,
            'challan_number' => 'CH-2612-0002',
            'issue_date' => '2026-12-15',
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/challans')
            ->assertOk()
            ->assertJsonCount(2, 'data.challans')
            ->assertJsonPath('data.challans.0.challan_number', 'CH-2612-0002')
            ->assertJsonPath('data.meta.total', 2);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/challans?search=Alpha')
            ->assertOk()
            ->assertJsonCount(1, 'data.challans')
            ->assertJsonPath('data.challans.0.challan_number', 'CH-2612-0001');

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/challans?search=0002')
            ->assertOk()
            ->assertJsonCount(1, 'data.challans')
            ->assertJsonPath('data.challans.0.challan_number', 'CH-2612-0002');
    });

    it('returns 403 without sales.view or sales.create', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/challans')
            ->assertStatus(403);
    });

    it('shows a challan with its items', function () {
        $challan = Challan::factory()->create();
        ChallanItem::factory()->create(['challan_id' => $challan->id, 'item_name' => 'Motor']);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson("/api/challans/{$challan->id}")
            ->assertOk()
            ->assertJsonPath('data.challan_number', $challan->challan_number)
            ->assertJsonCount(1, 'data.items');
    });

    it('returns 404 for a missing challan', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/challans/9999')
            ->assertNotFound();
    });

    it('permanently deletes a challan and its items', function () {
        $challan = Challan::factory()->create();
        $item = ChallanItem::factory()->create(['challan_id' => $challan->id]);

        $this->actingAs(adminUser(), 'sanctum')
            ->deleteJson("/api/challans/{$challan->id}")
            ->assertOk();

        $this->assertDatabaseMissing('challans', ['id' => $challan->id]);
        $this->assertDatabaseMissing('challan_items', ['id' => $item->id]);
    });

    it('returns 403 when deleting without sales.delete', function () {
        $challan = Challan::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->deleteJson("/api/challans/{$challan->id}")
            ->assertStatus(403);
    });
});

describe('challan from sale', function () {
    it('snapshots the sale and allows multiple challans', function () {
        $this->travelTo('2026-12-15 10:00:00');

        $concern = ConcernCompany::create([
            'name' => 'SN Engineering Works',
            'address' => 'Gazipur',
            'is_active' => true,
        ]);

        $sale = Sale::factory()->create([
            'concern_company_id' => $concern->id,
            'subject' => 'Tank supply',
            'signature_by' => 'MD. Sohel Rana',
            'notes' => 'Deliver early.',
        ]);
        $user = adminUser();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/sales/{$sale->id}/challans")
            ->assertStatus(201)
            ->assertJsonPath('data.sale_id', $sale->id)
            ->assertJsonPath('data.customer_id', $sale->customer_id)
            ->assertJsonPath('data.concern_company_id', $concern->id)
            ->assertJsonPath('data.subject', 'Tank supply')
            ->assertJsonPath('data.notes', 'Deliver early.')
            ->assertJsonPath('data.signature_by', 'MD. Sohel Rana')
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
