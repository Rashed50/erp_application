<?php

use App\Models\ChartOfAccount;
use App\Models\ConcernCompany;
use App\Models\Customer;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

function workOrderPayload(int $customerId, array $overrides = []): array
{
    return array_merge([
        'customer_id' => $customerId,
        'work_title' => 'Office renovation',
        'work_order_no' => 'WO-'.fake()->unique()->numerify('#####'),
        'issue_date' => '2026-09-01',
        'total_amount' => 25000,
        'retention_percent' => 10,
        'deliver_date' => '2026-10-15',
        'status' => 'Pending',
    ], $overrides);
}

function workOrderSalePayload(WorkOrder $workOrder, array $overrides = []): array
{
    return array_merge([
        'customer_id' => $workOrder->customer_id,
        'work_order_id' => $workOrder->id,
        'invoice_number' => 'SINV-'.fake()->unique()->numerify('#####'),
        'issue_date' => now()->toDateString(),
        'items' => [['item_name' => 'Phase 1', 'qty' => 1, 'unit_price' => 600]],
    ], $overrides);
}

describe('index', function () {
    it('returns 401 when no token is provided', function () {
        $this->getJson('/api/work-orders')->assertStatus(401);
    });

    it('is forbidden without the view permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/work-orders')
            ->assertForbidden();
    });

    it('returns a paginated list of work orders', function () {
        WorkOrder::factory()->count(3)->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/work-orders')
            ->assertOk()
            ->assertJsonCount(3, 'data.work_orders')
            ->assertJsonPath('data.meta.total', 3);
    });

    it('filters by customer, status, and search term', function () {
        $customer = Customer::factory()->create();
        WorkOrder::factory()->for($customer)->create(['work_order_no' => 'WO-ALPHA', 'status' => 'Completed']);
        WorkOrder::factory()->for($customer)->create(['status' => 'Pending']);
        WorkOrder::factory()->create(['status' => 'Completed']);
        $actor = adminUser();

        $this->actingAs($actor, 'sanctum')
            ->getJson("/api/work-orders?customer_id={$customer->id}")
            ->assertJsonCount(2, 'data.work_orders');

        $this->actingAs($actor, 'sanctum')
            ->getJson('/api/work-orders?status=Completed')
            ->assertJsonCount(2, 'data.work_orders');

        $this->actingAs($actor, 'sanctum')
            ->getJson('/api/work-orders?search=ALPHA')
            ->assertJsonCount(1, 'data.work_orders')
            ->assertJsonPath('data.work_orders.0.work_order_no', 'WO-ALPHA');
    });
});

describe('store', function () {
    it('requires customer_id, work_title, work_order_no, issue_date, and total_amount', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/work-orders', [])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['customer_id', 'work_title', 'work_order_no', 'issue_date', 'total_amount']]);
    });

    it('creates a work order and records the creator', function () {
        $actor = adminUser();
        $customer = Customer::factory()->create();

        $this->actingAs($actor, 'sanctum')
            ->postJson('/api/work-orders', workOrderPayload($customer->id))
            ->assertStatus(201)
            ->assertJsonPath('data.customer_name', $customer->name)
            ->assertJsonPath('data.total_amount', 25000)
            ->assertJsonPath('data.retention_amount', 2500)
            ->assertJsonPath('data.status', 'Pending')
            ->assertJsonPath('data.created_by', $actor->id)
            ->assertJsonPath('data.approved_by', null);
        approvePending();
    });

    it('stores the concern company', function () {
        $customer = Customer::factory()->create();
        $company = ConcernCompany::create([
            'name' => 'SN Engineering Works',
            'is_active' => true,
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/work-orders', workOrderPayload($customer->id, [
                'concern_company_id' => $company->id,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.concern_company_id', $company->id)
            ->assertJsonPath('data.concern_company_name', 'SN Engineering Works');
        approvePending();

        $this->assertDatabaseHas('work_orders', ['concern_company_id' => $company->id]);
    });

    it('links an optional quotation to the work order', function () {
        $customer = Customer::factory()->create();
        $quotation = Quotation::query()->create([
            'customer_id' => $customer->id,
            'invoice_number' => 'QUO-'.fake()->unique()->numerify('#####'),
            'issue_date' => '2026-09-01',
            'total_amount' => 1000,
            'net_total' => 1000,
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/work-orders', workOrderPayload($customer->id, ['quotation_id' => $quotation->id]))
            ->assertCreated()
            ->assertJsonPath('data.quotation_id', $quotation->id);
        approvePending();

        $this->assertDatabaseHas('work_orders', ['quotation_id' => $quotation->id]);
    });

    it('stores an optional attachment', function () {
        $customer = Customer::factory()->create();
        $disk = config('filesystems.uploads.public_disk');
        Storage::fake($disk);

        $response = $this->actingAs(adminUser(), 'sanctum')
            ->post('/api/work-orders', workOrderPayload($customer->id, [
                'attachment' => UploadedFile::fake()->create('scope.pdf', 100, 'application/pdf'),
            ]))
            ->assertCreated();

        $path = WorkOrder::query()->latest('id')->value('attachment');
        expect($path)->not->toBeNull();
        Storage::disk($disk)->assertExists($path);
        $response->assertJsonPath('data.attachment_url', Storage::disk($disk)->url($path));
    });

    it('defaults status to Pending and retention to zero', function () {
        $customer = Customer::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/work-orders', workOrderPayload($customer->id, ['status' => null, 'retention_percent' => null]))
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'Pending')
            ->assertJsonPath('data.retention_percent', 0);
        approvePending();
    });

    it('rejects a duplicate work_order_no', function () {
        $existing = WorkOrder::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/work-orders', workOrderPayload($existing->customer_id, ['work_order_no' => $existing->work_order_no]))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['work_order_no']]);
    });

    it('rejects an invalid status, retention over 100, and a deliver date before issue', function () {
        $customer = Customer::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/work-orders', workOrderPayload($customer->id, [
                'status' => 'Unknown',
                'retention_percent' => 120,
                'deliver_date' => '2026-08-01',
            ]))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['status', 'retention_percent', 'deliver_date']]);
    });
});

describe('show', function () {
    it('returns work order details including its quotation and attachment', function () {
        $workOrder = WorkOrder::factory()->create();
        $quotation = Quotation::query()->create([
            'customer_id' => $workOrder->customer_id,
            'invoice_number' => 'QUO-'.fake()->unique()->numerify('#####'),
            'issue_date' => '2026-09-01',
            'total_amount' => 1000,
            'net_total' => 1000,
        ]);
        $disk = config('filesystems.uploads.public_disk');
        Storage::fake($disk);
        $attachmentPath = 'work-orders/details.pdf';
        Storage::disk($disk)->put($attachmentPath, 'sample');
        $workOrder->update([
            'quotation_id' => $quotation->id,
            'attachment' => $attachmentPath,
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson("/api/work-orders/{$workOrder->id}")
            ->assertOk()
            ->assertJsonPath('data.work_order_no', $workOrder->work_order_no)
            ->assertJsonPath('data.quotation_number', $quotation->invoice_number)
            ->assertJsonPath('data.attachment_url', Storage::disk($disk)->url($attachmentPath));
    });
});

describe('update', function () {
    it('updates a work order and records the updater', function () {
        $actor = adminUser();
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs($actor, 'sanctum')
            ->putJson("/api/work-orders/{$workOrder->id}", ['status' => 'In Progress', 'work_title' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('data.status', 'In Progress')
            ->assertJsonPath('data.work_title', 'Updated')
            ->assertJsonPath('data.updated_by', $actor->id);
        approvePending();
    });

    it('allows keeping its own work_order_no', function () {
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->putJson("/api/work-orders/{$workOrder->id}", ['work_order_no' => $workOrder->work_order_no])
            ->assertOk();
        approvePending();
    });

    it('replaces an attachment and deletes the previous file', function () {
        $disk = config('filesystems.uploads.public_disk');
        Storage::fake($disk);
        $workOrder = WorkOrder::factory()->create([
            'attachment' => UploadedFile::fake()->create('old.pdf', 100, 'application/pdf')->store('work-orders', $disk),
        ]);
        $oldPath = $workOrder->attachment;

        $response = $this->actingAs(adminUser(), 'sanctum')
            ->post("/api/work-orders/{$workOrder->id}", [
                '_method' => 'PUT',
                'attachment' => UploadedFile::fake()->create('new.pdf', 100, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $newPath = $workOrder->fresh()->attachment;
        expect($newPath)->not->toBe($oldPath);
        Storage::disk($disk)->assertMissing($oldPath);
        Storage::disk($disk)->assertExists($newPath);
        $response->assertJsonPath('data.attachment_url', Storage::disk($disk)->url($newPath));
    });

    it('keeps an existing attachment unless explicitly removed', function () {
        $disk = config('filesystems.uploads.public_disk');
        Storage::fake($disk);
        $path = 'work-orders/keep.pdf';
        Storage::disk($disk)->put($path, 'existing file');
        $workOrder = WorkOrder::factory()->create(['attachment' => $path]);
        $actor = adminUser();

        $this->actingAs($actor, 'sanctum')
            ->putJson("/api/work-orders/{$workOrder->id}", ['work_title' => 'Updated title'])
            ->assertOk()
            ->assertJsonPath('data.attachment_url', Storage::disk($disk)->url($path));
        Storage::disk($disk)->assertExists($path);

        $this->actingAs($actor, 'sanctum')
            ->putJson("/api/work-orders/{$workOrder->id}", ['remove_attachment' => true])
            ->assertOk()
            ->assertJsonPath('data.attachment_url', null);
        Storage::disk($disk)->assertMissing($path);
    });
});

describe('payment tracking', function () {
    beforeEach(function () {
        (new ChartOfAccountSeeder)->run();
        $this->cashAccountId = ChartOfAccount::query()->where('account_number', '1010')->value('id');
        $this->actor = adminUser();
        $this->workOrder = WorkOrder::factory()->create(['total_amount' => 1000]);
    });

    it('tags the sale invoice and its payments with the work order', function () {
        $saleId = $this->actingAs($this->actor, 'sanctum')
            ->postJson('/api/sales', workOrderSalePayload($this->workOrder))
            ->assertStatus(201)
            ->assertJsonPath('data.work_order_id', $this->workOrder->id)
            ->assertJsonPath('data.work_order_no', $this->workOrder->work_order_no)
            ->json('data.id');
        approvePending();

        $this->actingAs($this->actor, 'sanctum')
            ->postJson("/api/sales/{$saleId}/payments", ['payment_account_id' => $this->cashAccountId, 'amount' => 250, 'payment_date' => now()->toDateString()])
            ->assertStatus(201);
        approvePending();

        $this->assertDatabaseHas('customer_transactions', ['work_order_id' => $this->workOrder->id, 'transaction_type' => 'Invoice', 'debit' => 600]);
        $this->assertDatabaseHas('customer_transactions', ['work_order_id' => $this->workOrder->id, 'transaction_type' => 'Payment Received', 'credit' => 250]);
    });

    it('lists a customer\'s work orders with paid and outstanding amounts', function () {
        $saleId = $this->actingAs($this->actor, 'sanctum')
            ->postJson('/api/sales', workOrderSalePayload($this->workOrder))
            ->json('data.id');
        approvePending();

        foreach ([100, 150] as $amount) {
            $this->actingAs($this->actor, 'sanctum')
                ->postJson("/api/sales/{$saleId}/payments", ['payment_account_id' => $this->cashAccountId, 'amount' => $amount, 'payment_date' => now()->toDateString()])
                ->assertStatus(201);
            approvePending();
        }
        WorkOrder::factory()->create();

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/customers/{$this->workOrder->customer_id}/work-orders")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.paid_amount', 250)
            ->assertJsonPath('data.0.outstanding_amount', 750)
            ->assertJsonPath('data.0.payments_count', 2);
    });

    it('returns only the fields the sale form\'s work order picker shows', function () {
        WorkOrder::factory()->for($this->workOrder->customer)->pending()->create();

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/customers/{$this->workOrder->customer_id}/work-orders")
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Success',
                'code' => 200,
                'data' => [[
                    'id' => $this->workOrder->id,
                    'work_order_no' => $this->workOrder->work_order_no,
                    'work_title' => $this->workOrder->work_title,
                    'total_amount' => 1000,
                    'paid_amount' => 0,
                    'outstanding_amount' => 1000,
                    'payments_count' => 0,
                    'status' => $this->workOrder->status,
                ]],
            ]);
    });

    it('excludes reversed payments from the paid amount', function () {
        $saleId = $this->actingAs($this->actor, 'sanctum')
            ->postJson('/api/sales', workOrderSalePayload($this->workOrder))
            ->json('data.id');
        approvePending();
        $this->actingAs($this->actor, 'sanctum')
            ->postJson("/api/sales/{$saleId}/payments", ['payment_account_id' => $this->cashAccountId, 'amount' => 200, 'payment_date' => now()->toDateString()]);
        approvePending();

        $paymentId = $this->workOrder->transactions()->where('transaction_type', 'Payment Received')->value('id');
        $this->actingAs($this->actor, 'sanctum')
            ->deleteJson("/api/customers/{$this->workOrder->customer_id}/transactions/{$paymentId}")
            ->assertOk();

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/work-orders/{$this->workOrder->id}")
            ->assertJsonPath('data.paid_amount', 0)
            ->assertJsonPath('data.outstanding_amount', 1000)
            ->assertJsonPath('data.payments_count', 0);
    });

    it('counts a Payment Received entered from the customer ledger', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->postJson("/api/customers/{$this->workOrder->customer_id}/transactions", [
                'transaction_type' => 'Payment Received',
                'work_order_id' => $this->workOrder->id,
                'credit' => 300,
                'payment_account_id' => $this->cashAccountId,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.work_order_id', $this->workOrder->id);
        approvePending();

        $this->actingAs($this->actor, 'sanctum')
            ->getJson("/api/work-orders/{$this->workOrder->id}")
            ->assertJsonPath('data.paid_amount', 300)
            ->assertJsonPath('data.outstanding_amount', 700);
    });

    it('rejects a work order that belongs to another customer', function () {
        $otherCustomer = Customer::factory()->create();

        $this->actingAs($this->actor, 'sanctum')
            ->postJson('/api/sales', workOrderSalePayload($this->workOrder, ['customer_id' => $otherCustomer->id]))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['work_order_id']]);

        $this->actingAs($this->actor, 'sanctum')
            ->postJson("/api/customers/{$otherCustomer->id}/transactions", [
                'transaction_type' => 'Payment Received',
                'work_order_id' => $this->workOrder->id,
                'credit' => 10,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['work_order_id']]);
    });

    it('allows changing the sale work order only until a payment is received', function () {
        $otherWorkOrder = WorkOrder::factory()->create(['customer_id' => $this->workOrder->customer_id]);
        $saleId = $this->actingAs($this->actor, 'sanctum')
            ->postJson('/api/sales', workOrderSalePayload($this->workOrder))
            ->json('data.id');
        approvePending();

        $this->actingAs($this->actor, 'sanctum')
            ->putJson("/api/sales/{$saleId}", ['work_order_id' => $otherWorkOrder->id])
            ->assertOk();
        approvePending();
        $this->assertDatabaseHas('customer_transactions', ['work_order_id' => $otherWorkOrder->id, 'transaction_type' => 'Invoice']);

        $this->actingAs($this->actor, 'sanctum')
            ->postJson("/api/sales/{$saleId}/payments", ['payment_account_id' => $this->cashAccountId, 'amount' => 50, 'payment_date' => now()->toDateString()]);
        approvePending();

        $this->actingAs($this->actor, 'sanctum')
            ->putJson("/api/sales/{$saleId}", ['work_order_id' => $this->workOrder->id])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['work_order_id']]);
    });

    it('blocks deleting a work order that has sales', function () {
        $this->actingAs($this->actor, 'sanctum')
            ->postJson('/api/sales', workOrderSalePayload($this->workOrder))
            ->assertStatus(201);
        approvePending();

        $this->actingAs($this->actor, 'sanctum')
            ->deleteJson("/api/work-orders/{$this->workOrder->id}")
            ->assertStatus(422);
    });
});

describe('customer deletion', function () {
    it('blocks deleting a customer that has work orders', function () {
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->deleteJson("/api/customers/{$workOrder->customer_id}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'This customer has work orders and cannot be deleted.');

        $this->assertNotSoftDeleted('customers', ['id' => $workOrder->customer_id]);
    });

    it('allows deleting the customer once its work orders are deleted', function () {
        $workOrder = WorkOrder::factory()->create();
        $workOrder->delete();

        $this->actingAs(adminUser(), 'sanctum')
            ->deleteJson("/api/customers/{$workOrder->customer_id}")
            ->assertOk();
    });
});

describe('destroy', function () {
    it('soft deletes a work order and records who deleted it', function () {
        $actor = adminUser();
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs($actor, 'sanctum')
            ->deleteJson("/api/work-orders/{$workOrder->id}")
            ->assertOk();

        $this->assertSoftDeleted('work_orders', ['id' => $workOrder->id]);
        expect(WorkOrder::withTrashed()->find($workOrder->id)->deleted_by)->toBe($actor->id);
    });
});

describe('options', function () {
    it('lists every work order for a user who can create purchases', function () {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('purchases.create', 'web'));
        WorkOrder::factory()->count(2)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/work-orders/options')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    });

    it('is forbidden without a related permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/work-orders/options')
            ->assertStatus(403);
    });

    it('returns only the number, title and customer name, newest first, filtered by approval', function () {
        $customer = Customer::factory()->create(['name' => 'Acme Corporation']);
        $older = WorkOrder::factory()->for($customer)->create(['work_order_no' => 'WO-OLD', 'work_title' => 'Old job', 'issue_date' => '2026-01-01']);
        $newer = WorkOrder::factory()->for($customer)->create(['work_order_no' => 'WO-NEW', 'work_title' => 'New job', 'issue_date' => '2026-02-01']);
        WorkOrder::factory()->for($customer)->pending()->create(['issue_date' => '2026-03-01']);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/work-orders/options?approved=1')
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Success',
                'code' => 200,
                'data' => [
                    ['id' => $newer->id, 'work_order_no' => 'WO-NEW', 'work_title' => 'New job', 'customer_name' => 'Acme Corporation'],
                    ['id' => $older->id, 'work_order_no' => 'WO-OLD', 'work_title' => 'Old job', 'customer_name' => 'Acme Corporation'],
                ],
            ]);
    });
});

describe('destroy with costs', function () {
    it('refuses to delete a work order that has purchases', function () {
        $workOrder = WorkOrder::factory()->create();
        Purchase::factory()->create(['work_order_id' => $workOrder->id]);

        $this->actingAs(adminUser(), 'sanctum')
            ->deleteJson("/api/work-orders/{$workOrder->id}")
            ->assertStatus(422);

        $this->assertNotSoftDeleted('work_orders', ['id' => $workOrder->id]);
    });
});
