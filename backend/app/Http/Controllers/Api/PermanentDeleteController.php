<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\CashWithdraw;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\FundTransfer;
use App\Models\IncomeExpenseTransaction;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\WorkOrder;
use App\Services\PermanentDeleteService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

/**
 * Permanently deletes a record that is still pending approval. Once a record
 * is approved it can only be soft deleted.
 */
class PermanentDeleteController extends Controller
{
    public function __construct(private readonly PermanentDeleteService $permanentDeleteService) {}

    public function customer(Customer $customer): JsonResponse
    {
        return $this->delete($customer);
    }

    public function workOrder(WorkOrder $work_order): JsonResponse
    {
        return $this->delete($work_order);
    }

    public function supplier(Supplier $supplier): JsonResponse
    {
        return $this->delete($supplier);
    }

    public function purchase(Purchase $purchase): JsonResponse
    {
        return $this->delete($purchase, $this->dropReversedLedgerTransaction($purchase));
    }

    public function sale(Sale $sale): JsonResponse
    {
        return $this->delete($sale, $this->dropReversedLedgerTransaction($sale));
    }

    public function ledgerAccount(ChartOfAccount $ledger_account): JsonResponse
    {
        return $this->delete($ledger_account);
    }

    public function incomeExpense(IncomeExpenseTransaction $income_expense): JsonResponse
    {
        return $this->delete($income_expense);
    }

    public function fundTransfer(FundTransfer $fund_transfer): JsonResponse
    {
        return $this->delete($fund_transfer);
    }

    public function cashWithdraw(CashWithdraw $cash_withdraw): JsonResponse
    {
        return $this->delete($cash_withdraw);
    }

    public function supplierPayment(SupplierPayment $supplier_payment): JsonResponse
    {
        return $this->delete($supplier_payment, $this->dropReversedLedgerTransaction($supplier_payment));
    }

    /**
     * A pending sale, purchase or payment keeps its customer/supplier
     * transaction only as a reversed (inactive) row; it goes with the record.
     *
     * @return Closure(): void
     */
    private function dropReversedLedgerTransaction(Sale|Purchase|SupplierPayment $model): Closure
    {
        $transaction = $model->ledgerTransaction;

        return function () use ($transaction): void {
            if ($transaction && ! $transaction->status) {
                $transaction->delete();
            }
        };
    }

    /**
     * @param  (Closure(): void)|null  $cleanup
     */
    private function delete(Model $model, ?Closure $cleanup = null): JsonResponse
    {
        $this->permanentDeleteService->delete($model, $cleanup);

        return ApiResponse::success(message: __('Record permanently deleted.'));
    }
}
