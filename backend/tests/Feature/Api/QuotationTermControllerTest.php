<?php

use App\Models\QuotationTerm;
use App\Models\User;

describe('index', function () {
    it('returns 401 when no token is provided', function () {
        $this->getJson('/api/quotation-terms')->assertStatus(401);
    });

    it('lists every term in display order for the settings screen', function () {
        QuotationTerm::factory()->create(['text' => 'Second term', 'sort_order' => 2]);
        QuotationTerm::factory()->inactive()->create(['text' => 'First term', 'sort_order' => 1]);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/quotation-terms')
            ->assertOk()
            ->assertJsonCount(2, 'data.terms')
            ->assertJsonPath('data.terms.0.text', 'First term')
            ->assertJsonPath('data.terms.0.is_active', false)
            ->assertJsonPath('data.terms.1.text', 'Second term');
    });

    it('returns only active terms when the quotation form asks for them', function () {
        QuotationTerm::factory()->create(['text' => 'Active term']);
        QuotationTerm::factory()->inactive()->create(['text' => 'Hidden term']);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/quotation-terms?active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data.terms')
            ->assertJsonPath('data.terms.0.text', 'Active term');
    });

    it('does not list soft-deleted terms', function () {
        QuotationTerm::factory()->create(['text' => 'Visible term']);
        QuotationTerm::factory()->create(['text' => 'Deleted term'])->delete();

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/quotation-terms')
            ->assertOk()
            ->assertJsonCount(1, 'data.terms')
            ->assertJsonPath('data.terms.0.text', 'Visible term');
    });
});

describe('store', function () {
    it('returns 403 for a user without the settings.update permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/quotation-terms', ['text' => 'Payment is due within 30 days.'])
            ->assertStatus(403);
    });

    it('requires the term text', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/quotation-terms', ['text' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['text'], 'data');
    });

    it('rejects a term that already exists', function () {
        QuotationTerm::factory()->create(['text' => 'Payment is due within 30 days.']);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/quotation-terms', ['text' => 'Payment is due within 30 days.'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['text'], 'data');
    });

    it('creates the term as active with the next display order', function () {
        QuotationTerm::factory()->create(['sort_order' => 4]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/quotation-terms', ['text' => 'Warranty is valid for one year.'])
            ->assertStatus(201)
            ->assertJsonPath('data.text', 'Warranty is valid for one year.')
            ->assertJsonPath('data.sort_order', 5)
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('quotation_terms', [
            'text' => 'Warranty is valid for one year.',
            'sort_order' => 5,
            'is_active' => true,
        ]);
    });
});

describe('update', function () {
    it('returns 403 for a user without the settings.update permission', function () {
        $term = QuotationTerm::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson("/api/quotation-terms/{$term->id}", ['text' => 'Updated term'])
            ->assertStatus(403);
    });

    it('rejects renaming a term to another term that already exists', function () {
        QuotationTerm::factory()->create(['text' => 'Existing term']);
        $term = QuotationTerm::factory()->create(['text' => 'Original term']);

        $this->actingAs(adminUser(), 'sanctum')
            ->putJson("/api/quotation-terms/{$term->id}", ['text' => 'Existing term'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['text'], 'data');
    });

    it('updates the text while ignoring the term own unique value', function () {
        $term = QuotationTerm::factory()->create(['text' => 'Original term']);

        $this->actingAs(adminUser(), 'sanctum')
            ->putJson("/api/quotation-terms/{$term->id}", ['text' => 'Original term'])
            ->assertOk()
            ->assertJsonPath('data.text', 'Original term');

        expect($term->fresh()->text)->toBe('Original term');
    });

    it('updates the terms display order and status', function () {
        $term = QuotationTerm::factory()->create(['sort_order' => 1, 'is_active' => true]);

        $this->actingAs(adminUser(), 'sanctum')
            ->putJson("/api/quotation-terms/{$term->id}", ['sort_order' => 9, 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.sort_order', 9)
            ->assertJsonPath('data.is_active', false);

        expect($term->fresh())
            ->sort_order->toBe(9)
            ->is_active->toBeFalse();
    });
});

describe('status', function () {
    it('deactivates a term so the quotation form no longer offers it', function () {
        $term = QuotationTerm::factory()->create(['is_active' => true]);

        $this->actingAs(adminUser(), 'sanctum')
            ->patchJson("/api/quotation-terms/{$term->id}/status", ['status' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        expect($term->fresh()->is_active)->toBeFalse();
    });

    it('requires a status', function () {
        $term = QuotationTerm::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->patchJson("/api/quotation-terms/{$term->id}/status", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status'], 'data');
    });
});

describe('reorder', function () {
    it('saves the complete order sent by the settings screen', function () {
        $first = QuotationTerm::factory()->create(['text' => 'First', 'sort_order' => 1]);
        $second = QuotationTerm::factory()->create(['text' => 'Second', 'sort_order' => 2]);
        $third = QuotationTerm::factory()->create(['text' => 'Third', 'sort_order' => 3]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/quotation-terms/reorder', [
                'ordered_ids' => [$third->id, $first->id, $second->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.terms.0.text', 'Third')
            ->assertJsonPath('data.terms.1.text', 'First')
            ->assertJsonPath('data.terms.2.text', 'Second');

        expect($third->fresh()->sort_order)->toBe(1)
            ->and($first->fresh()->sort_order)->toBe(2)
            ->and($second->fresh()->sort_order)->toBe(3);
    });

    it('rejects a partial order so no term keeps a stale position', function () {
        $first = QuotationTerm::factory()->create(['sort_order' => 1]);
        QuotationTerm::factory()->create(['sort_order' => 2]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/quotation-terms/reorder', ['ordered_ids' => [$first->id]])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ordered_ids'], 'data');
    });

    it('returns 403 for a user without the settings.update permission', function () {
        $term = QuotationTerm::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/quotation-terms/reorder', ['ordered_ids' => [$term->id]])
            ->assertStatus(403);
    });
});

describe('destroy', function () {
    it('soft deletes the term so historical quotations can still print it', function () {
        $term = QuotationTerm::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->deleteJson("/api/quotation-terms/{$term->id}")
            ->assertOk();

        $this->assertSoftDeleted($term);
    });

    it('returns 403 for a user without the settings.update permission', function () {
        $term = QuotationTerm::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->deleteJson("/api/quotation-terms/{$term->id}")
            ->assertStatus(403);

        $this->assertNotSoftDeleted($term);
    });
});
