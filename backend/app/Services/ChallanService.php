<?php

namespace App\Services;

use App\Models\Challan;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class ChallanService
{
    /**
     * Create a challan from submitted form data (draft, no sale required) or
     * from an existing sale when `$sale` is supplied.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $actorId = null, ?string $signatureBy = null, ?Sale $sale = null): Challan
    {
        return DB::transaction(function () use ($data, $actorId, $signatureBy, $sale) {
            $challan = Challan::create([
                'sale_id' => $sale?->id,
                'customer_id' => $data['customer_id'],
                'work_order_id' => $data['work_order_id'] ?? null,
                'concern_company_id' => $data['concern_company_id'] ?? null,
                'challan_number' => $this->nextNumber(),
                'description' => $data['description'] ?? null,
                'subject' => $data['subject'] ?? null,
                'notes' => $data['notes'] ?? null,
                'issue_date' => $data['issue_date'],
                'signature_by' => $signatureBy,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $challan->items()->createMany(
                collect($data['items'])->map(fn (array $item): array => [
                    'product_id' => $item['product_id'] ?? null,
                    'item_name' => empty($item['product_id']) ? ($item['item_name'] ?? null) : null,
                    'description' => $item['description'] ?? null,
                    'qty' => $item['qty'],
                    'unit_id' => $item['unit_id'] ?? null,
                ])->all(),
            );

            return $challan->load(['items.unit', 'customer', 'workOrder', 'concernCompany']);
        });
    }

    /**
     * Snapshot the sale's header and items into a new challan.
     */
    public function createFromSale(Sale $sale, ?int $actorId = null, ?string $signatureBy = null): Challan
    {
        $sale->loadMissing(['items.unit', 'customer', 'workOrder']);

        return $this->create([
            'customer_id' => $sale->customer_id,
            'work_order_id' => $sale->work_order_id,
            'concern_company_id' => $sale->concern_company_id,
            'description' => $sale->description ?: $sale->workOrder?->work_title,
            'subject' => $sale->subject,
            'notes' => $sale->notes,
            'issue_date' => $sale->issue_date->toDateString(),
            'items' => $sale->items->map(fn ($item): array => [
                'product_id' => $item->product_id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'qty' => $item->qty,
                'unit_id' => $item->unit_id,
            ])->all(),
        ], $actorId, $sale->signature_by ?: $signatureBy, $sale);
    }

    /**
     * Allocate CH-YYMM-#### from the per-month counter. Runs inside the
     * caller's transaction, so the row lock is held until the challan commits.
     */
    private function nextNumber(): string
    {
        $period = now()->format('ym');

        DB::table('challan_sequences')->insertOrIgnore([
            'period' => $period,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('challan_sequences')->where('period', $period)->lockForUpdate()->first();
        $next = (int) $sequence->last_number + 1;

        DB::table('challan_sequences')->where('period', $period)->update([
            'last_number' => $next,
            'updated_at' => now(),
        ]);

        return 'CH-'.$period.'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
