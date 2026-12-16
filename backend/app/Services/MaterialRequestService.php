<?php

namespace App\Services;

use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialRequestService
{
    /**
     * @param  array{status?: ?string, warehouse_id?: ?int, work_order_id?: ?int}  $filters
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return MaterialRequest::query()
            ->with(['warehouse', 'workOrder', 'requester', 'approver', 'items' => fn ($query) => $query->withOrderedQuantity(), 'items.item'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['warehouse_id'] ?? null, fn ($query, int $id) => $query->where('warehouse_id', $id))
            ->when($filters['work_order_id'] ?? null, fn ($query, int $id) => $query->where('work_order_id', $id))
            ->latest()
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Approved and partially purchased requests (approved first, then newest),
     * for the purchase order form's request picker: the request number, plus
     * each line's item and approved / already ordered quantity so the form
     * can fill in what is still left to order.
     *
     * @return Collection<int, array{id: int, request_no: string, items: array<int, array{item_id: int, approved_qty: float, purchased_qty: float}>}>
     */
    public function openForOrdering(): Collection
    {
        return MaterialRequest::query()
            ->select(['id', 'request_no'])
            ->with(['items' => fn ($query) => $query
                ->select(['material_request_items.id', 'material_request_items.material_request_id', 'material_request_items.item_id', 'material_request_items.approved_qty'])
                ->withOrderedQuantity()])
            ->whereIn('status', [MaterialRequest::STATUS_APPROVED, MaterialRequest::STATUS_PARTIALLY_PURCHASED])
            ->orderByRaw('case when status = ? then 0 else 1 end', [MaterialRequest::STATUS_APPROVED])
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (MaterialRequest $request) => [
                'id' => $request->id,
                'request_no' => $request->request_no,
                'items' => $request->items->map(fn (MaterialRequestItem $line) => [
                    'item_id' => $line->item_id,
                    'approved_qty' => (float) $line->approved_qty,
                    'purchased_qty' => (float) $line->purchased_qty,
                ])->all(),
            ]);
    }

    /**
     * @param  array{warehouse_id: int, work_order_id?: ?int, request_date?: ?string, required_date?: ?string, priority: string, remarks?: ?string, items: array<int, array{item_id: int, requested_qty: float, remarks?: ?string}>}  $data
     */
    public function create(array $data): MaterialRequest
    {
        return DB::transaction(function () use ($data) {
            $materialRequest = MaterialRequest::create([
                'request_no' => InventoryStockService::documentNumber('MR'),
                'warehouse_id' => $data['warehouse_id'],
                'work_order_id' => $data['work_order_id'] ?? null,
                'request_date' => $data['request_date'] ?? now()->toDateString(),
                'required_date' => $data['required_date'] ?? null,
                'priority' => $data['priority'],
                'status' => MaterialRequest::STATUS_SUBMITTED,
                'remarks' => $data['remarks'] ?? null,
                'requested_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $line) {
                $materialRequest->items()->create([
                    'item_id' => $line['item_id'],
                    'requested_qty' => $line['requested_qty'],
                    'remarks' => $line['remarks'] ?? null,
                ]);
            }

            return $materialRequest->load(['warehouse', 'workOrder', 'items.item']);
        });
    }

    /**
     * @param  array<int, array{id: int, approved_qty: float}>  $lines
     */
    public function approve(MaterialRequest $materialRequest, array $lines): MaterialRequest
    {
        return DB::transaction(function () use ($materialRequest, $lines) {
            $this->ensureSubmitted($materialRequest);

            $items = $materialRequest->items()->get()->keyBy('id');

            foreach ($lines as $line) {
                $requestItem = $items->get($line['id']);

                if (! $requestItem) {
                    throw ValidationException::withMessages([
                        'items' => __('An approved line does not belong to this material request.'),
                    ]);
                }

                if ((float) $line['approved_qty'] > (float) $requestItem->requested_qty) {
                    throw ValidationException::withMessages([
                        'items' => __('Approved quantity cannot exceed the requested quantity.'),
                    ]);
                }

                $requestItem->update(['approved_qty' => $line['approved_qty']]);
            }

            $materialRequest->update([
                'status' => MaterialRequest::STATUS_APPROVED,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            return $materialRequest->load(['warehouse', 'workOrder', 'items.item', 'approver']);
        });
    }

    public function reject(MaterialRequest $materialRequest, ?string $remarks = null): MaterialRequest
    {
        $this->ensureSubmitted($materialRequest);

        $materialRequest->update([
            'status' => MaterialRequest::STATUS_REJECTED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'remarks' => $remarks ?? $materialRequest->remarks,
        ]);

        return $materialRequest->load(['warehouse', 'workOrder', 'items.item', 'approver']);
    }

    /**
     * Move the request to (partially) purchased once a purchase order was
     * raised against it. What each line has purchased comes from the
     * request's purchase orders.
     */
    public function recordPurchase(MaterialRequest $materialRequest): void
    {
        $fullyPurchased = $materialRequest->items()->withOrderedQuantity()->get()
            ->every(fn ($item) => $item->purchased_qty >= (float) $item->approved_qty);

        $materialRequest->update([
            'status' => $fullyPurchased ? MaterialRequest::STATUS_PURCHASED : MaterialRequest::STATUS_PARTIALLY_PURCHASED,
        ]);
    }

    private function ensureSubmitted(MaterialRequest $materialRequest): void
    {
        if ($materialRequest->status !== MaterialRequest::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => __('Only a submitted material request can be approved or rejected.'),
            ]);
        }
    }
}
