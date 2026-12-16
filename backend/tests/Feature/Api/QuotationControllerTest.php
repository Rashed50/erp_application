<?php

use App\Models\ConcernCompany;
use App\Models\Customer;
use App\Models\InventoryUnit;
use App\Models\Quotation;

describe('quotations', function () {
    it('creates, lists, shows, updates, and deletes a quotation with its line items', function () {
        $actor = adminUser();
        $customer = Customer::factory()->create(['name' => 'Acme Traders']);
        $concernCompany = ConcernCompany::create(['name' => 'Acme Division']);
        $unit = InventoryUnit::factory()->create(['name' => 'Pieces', 'short_name' => 'pcs']);

        $createResponse = $this->actingAs($actor, 'sanctum')
            ->postJson('/api/quotations', [
                'customer_id' => $customer->id,
                'concern_company_id' => $concernCompany->id,
                'signature_by' => 'MD. Sohel Rana',
                'invoice_number' => 'QTN-TEST-0001',
                'description' => 'Tank supply',
                'issue_date' => '2026-12-16',
                'discount_amount' => 10,
                'vat_amount' => 5,
                'items' => [[
                    'item_name' => 'Water tank',
                    'unit_id' => $unit->id,
                    'qty' => 2,
                    'unit_price' => 100,
                ]],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.invoice_number', 'QTN-TEST-0001')
            ->assertJsonPath('data.concern_company_name', 'Acme Division')
            ->assertJsonPath('data.items.0.unit_id', (string) $unit->id)
            ->assertJsonPath('data.items.0.unit_short_name', 'pcs')
            ->assertJsonPath('data.net_total', 195);

        $quotationId = $createResponse->json('data.id');

        $this->actingAs($actor, 'sanctum')
            ->getJson('/api/quotations')
            ->assertOk()
            ->assertJsonPath('data.quotations.0.id', $quotationId);

        $this->actingAs($actor, 'sanctum')
            ->getJson("/api/quotations/{$quotationId}")
            ->assertOk()
            ->assertJsonPath('data.customer_name', 'Acme Traders')
            ->assertJsonPath('data.items.0.item_name', 'Water tank')
            ->assertJsonPath('data.items.0.unit_short_name', 'pcs');

        $this->actingAs($actor, 'sanctum')
            ->putJson("/api/quotations/{$quotationId}", [
                'description' => 'Updated tank supply',
                'items' => [[
                    'item_name' => 'Water tank',
                    'unit_id' => $unit->id,
                    'qty' => 3,
                    'unit_price' => 100,
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.description', 'Updated tank supply')
            ->assertJsonPath('data.items.0.qty', 3)
            ->assertJsonPath('data.net_total', 295);

        $this->actingAs($actor, 'sanctum')
            ->deleteJson("/api/quotations/{$quotationId}")
            ->assertOk();

        expect(Quotation::find($quotationId))->toBeNull();
    });
});
