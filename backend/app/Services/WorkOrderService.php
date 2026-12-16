<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\WorkOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;

class WorkOrderService
{
    public function __construct(private readonly AttachmentService $attachmentService) {}

    public function paginate(int $perPage = 15, ?string $search = null, ?int $customerId = null, ?string $status = null, ?bool $approved = null): LengthAwarePaginator
    {
        return WorkOrder::query()
            ->with(['customer:id,name', 'concernCompany:id,name', 'creator:id,name', 'approver:id,name'])
            ->withPaymentTotals()
            ->when($search, fn ($query) => $query->search($search))
            ->when($customerId, fn ($query) => $query->where('customer_id', $customerId))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->approvalStatus($approved)
            ->latest('issue_date')
            ->latest('id')
            ->paginate($perPage);
    }

    public function find(WorkOrder $workOrder): WorkOrder
    {
        return $workOrder
            ->load(['customer', 'concernCompany', 'creator:id,name', 'approver:id,name', 'quotation:id,invoice_number'])
            ->loadPaymentTotals();
    }

    /**
     * Every approved work order of a customer with its paid and outstanding
     * amounts, for picking one on a sale. Only the fields the picker shows.
     *
     * @return SupportCollection<int, array{id: int, work_order_no: string, work_title: string, total_amount: float, paid_amount: float, outstanding_amount: float, payments_count: int, status: string}>
     */
    public function forCustomer(Customer $customer): SupportCollection
    {
        return $customer->workOrders()
            ->select(['work_orders.id', 'work_orders.work_order_no', 'work_orders.work_title', 'work_orders.total_amount', 'work_orders.status'])
            ->approved()
            ->with('concernCompany:id,name')
            ->withPaymentTotals()
            ->latest('issue_date')
            ->latest('id')
            ->get()
            ->map(fn (WorkOrder $workOrder) => [
                'id' => $workOrder->id,
                'work_order_no' => $workOrder->work_order_no,
                'work_title' => $workOrder->work_title,
                'total_amount' => (float) $workOrder->total_amount,
                'paid_amount' => (float) $workOrder->paid_amount,
                'outstanding_amount' => round((float) $workOrder->total_amount - (float) $workOrder->paid_amount, 2),
                'payments_count' => (int) $workOrder->payments_count,
                'status' => $workOrder->status,
            ]);
    }

    /**
     * Every work order, newest first, for tagging a purchase or an expense
     * with the work order it was spent on. Only the fields the picker shows.
     *
     * @return SupportCollection<int, array{id: int, work_order_no: string, work_title: string, customer_name: ?string}>
     */
    public function options(?bool $approved = null): SupportCollection
    {
        return WorkOrder::query()
            ->with('customer:id,name')
            ->approvalStatus($approved)
            ->latest('issue_date')
            ->latest('id')
            ->get(['id', 'customer_id', 'work_order_no', 'work_title'])
            ->map(fn (WorkOrder $workOrder) => [
                'id' => $workOrder->id,
                'work_order_no' => $workOrder->work_order_no,
                'work_title' => $workOrder->work_title,
                'customer_name' => $workOrder->customer?->name,
            ]);
    }

    /**
     * @param  array{customer_id: int, work_title: string, work_order_no: string, issue_date: string, total_amount: float, retention_percent?: ?float, deliver_date?: ?string, status?: ?string, attachment?: ?UploadedFile}  $data
     */
    public function create(array $data): WorkOrder
    {
        $workOrder = WorkOrder::create([
            ...collect($data)->except('attachment')->all(),
            'retention_percent' => $data['retention_percent'] ?? 0,
            'status' => $data['status'] ?? 'Pending',
            'attachment' => $this->attachmentService->store($data['attachment'] ?? null, 'work-orders'),
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return $workOrder->load(['customer', 'concernCompany:id,name'])->loadPaymentTotals();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(WorkOrder $workOrder, array $data): WorkOrder
    {
        $workOrder->fill(collect($data)->except(AttachmentService::FIELDS)->all());
        $this->attachmentService->sync($workOrder, $data, 'work-orders');

        // Any change sends the work order back for approval.
        if ($workOrder->isDirty()) {
            $workOrder->resetApproval();
        }

        $workOrder->updated_by = Auth::id();
        $workOrder->save();

        return $workOrder->load(['customer', 'concernCompany:id,name'])->loadPaymentTotals();
    }

    public function delete(WorkOrder $workOrder): void
    {
        $workOrder->delete();
    }
}
