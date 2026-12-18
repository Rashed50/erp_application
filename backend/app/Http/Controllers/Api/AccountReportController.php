<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AccountType;
use App\Models\ChartOfAccount;
use App\Models\WorkOrder;
use App\Services\AccountReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * The payroll_software Account module's ledger reports, as JSON.
 */
class AccountReportController extends Controller
{
    public function __construct(private readonly AccountReportService $reportService) {}

    public function generalLedger(Request $request): JsonResponse
    {
        $request->validate([
            'account_id' => ['required', Rule::exists('chart_of_accounts', 'id')],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
        ]);

        return ApiResponse::success($this->reportService->generalLedger(
            ChartOfAccount::withTrashed()->findOrFail($request->integer('account_id')),
            $request->date('from_date')->toDateString(),
            $request->date('to_date')->toDateString(),
        ));
    }

    public function bankReconciliation(Request $request): JsonResponse
    {
        $request->validate([
            'account_id' => ['required', $this->cashOrBankAccountRule()],
            'from_date' => ['nullable', 'date', 'before_or_equal:to_date'],
            'to_date' => ['required', 'date'],
            'statement_balance' => ['nullable', 'numeric'],
        ]);

        return ApiResponse::success($this->reportService->bankReconciliation(
            ChartOfAccount::withTrashed()->findOrFail($request->integer('account_id')),
            $request->date('from_date')?->toDateString(),
            $request->date('to_date')->toDateString(),
            $request->filled('statement_balance') ? $request->float('statement_balance') : null,
        ));
    }

    /**
     * Ticks the given lines off as cleared on the bank statement (or unticks
     * them when no cleared date is sent).
     */
    public function markCleared(Request $request): JsonResponse
    {
        $request->validate([
            'account_id' => ['required', $this->cashOrBankAccountRule()],
            'line_ids' => ['required', 'array', 'min:1'],
            'line_ids.*' => ['integer', 'distinct'],
            'cleared_date' => ['nullable', 'date'],
        ]);

        $updated = $this->reportService->markCleared(
            ChartOfAccount::withTrashed()->findOrFail($request->integer('account_id')),
            $this->ids($request, 'line_ids'),
            $request->date('cleared_date')?->toDateString(),
        );

        return ApiResponse::success(['updated' => $updated], __('Reconciliation updated.'));
    }

    public function trialBalance(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'report_type' => ['required', Rule::in(['as_of_date', 'as_of_period'])],
        ]);

        return ApiResponse::success($this->reportService->trialBalance(
            $request->date('from_date')->toDateString(),
            $request->date('to_date')->toDateString(),
            $request->string('report_type')->value(),
        ));
    }

    public function ledgerBalances(Request $request): JsonResponse
    {
        $request->validate([
            'to_date' => ['nullable', 'date'],
            'account_type_id' => ['nullable', 'integer', Rule::exists('account_types', 'id')],
        ]);

        return ApiResponse::success($this->reportService->ledgerBalances(
            $request->date('to_date')?->toDateString(),
            $request->filled('account_type_id') ? $request->integer('account_type_id') : null,
        ));
    }

    public function profitAndLoss(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            // Counted stock values for the cost of goods sold.
            'opening_stock' => ['nullable', 'numeric', 'min:0'],
            'closing_stock' => ['nullable', 'numeric', 'min:0'],
        ]);

        return ApiResponse::success($this->reportService->profitAndLoss(
            $request->date('from_date')?->toDateString(),
            $request->date('to_date')?->toDateString(),
            (float) $request->input('opening_stock', 0),
            (float) $request->input('closing_stock', 0),
        ));
    }

    public function dashboard(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        return ApiResponse::success($this->reportService->dashboardSummary(
            $request->date('from_date')?->toDateString(),
            $request->date('to_date')?->toDateString(),
        ));
    }

    public function dashboardDetails(Request $request): JsonResponse
    {
        $request->validate([
            'card' => ['required', Rule::in([
                'sales',
                'purchase',
                'receivable',
                'payable',
                'bank_balance',
                'expense',
                'collection',
                'work_orders',
            ])],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'period' => ['nullable', Rule::in(['today', 'this_month', 'this_year'])],
        ]);

        return ApiResponse::success($this->reportService->dashboardDetails(
            $request->string('card')->value(),
            $request->date('from_date')?->toDateString(),
            $request->date('to_date')?->toDateString(),
            $request->string('period')->value() ?: null,
        ));
    }

    public function balanceSheet(Request $request): JsonResponse
    {
        $request->validate(['to_date' => ['nullable', 'date']]);

        return ApiResponse::success($this->reportService->balanceSheet($request->date('to_date')?->toDateString()));
    }

    public function balanceSheetDetails(Request $request): JsonResponse
    {
        $request->validate(['to_date' => ['nullable', 'date']]);

        return ApiResponse::success($this->reportService->balanceSheetDetails($request->date('to_date')?->toDateString()));
    }

    public function supplierStatement(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'supplier_ids' => ['nullable', 'array'],
            'supplier_ids.*' => ['integer', Rule::exists('suppliers', 'id')],
        ]);

        return ApiResponse::success($this->reportService->supplierStatement(
            $this->ids($request, 'supplier_ids'),
            ...$this->dateRange($request),
        ));
    }

    public function supplierBalances(): JsonResponse
    {
        return ApiResponse::success($this->reportService->supplierBalances());
    }

    public function customerStatement(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'customer_ids' => ['nullable', 'array'],
            'customer_ids.*' => ['integer', Rule::exists('customers', 'id')],
        ]);

        return ApiResponse::success($this->reportService->customerStatement(
            $this->ids($request, 'customer_ids'),
            ...$this->dateRange($request),
        ));
    }

    public function supplierPayments(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'supplier_ids' => ['nullable', 'array'],
            'supplier_ids.*' => ['integer', Rule::exists('suppliers', 'id')],
        ]);

        return ApiResponse::success($this->reportService->supplierPayments(
            $this->ids($request, 'supplier_ids'),
            ...$this->dateRange($request),
        ));
    }

    public function customerPayments(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'customer_ids' => ['nullable', 'array'],
            'customer_ids.*' => ['integer', Rule::exists('customers', 'id')],
        ]);

        return ApiResponse::success($this->reportService->customerPayments(
            $this->ids($request, 'customer_ids'),
            ...$this->dateRange($request),
        ));
    }

    public function cashTransactions(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'account_ids' => ['nullable', 'array'],
            'account_ids.*' => ['integer', Rule::exists('chart_of_accounts', 'id')],
        ]);

        return ApiResponse::success($this->reportService->cashTransactions(
            $this->ids($request, 'account_ids'),
            ...$this->dateRange($request),
        ));
    }

    public function expenseDetails(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'account_ids' => ['nullable', 'array'],
            'account_ids.*' => ['integer', Rule::exists('chart_of_accounts', 'id')],
        ]);

        return ApiResponse::success($this->reportService->expenseDetails(
            $this->ids($request, 'account_ids'),
            ...$this->dateRange($request),
        ));
    }

    public function salesPurchaseSummary(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
        ]);

        return ApiResponse::success($this->reportService->salesPurchaseSummary(
            $request->date('from_date')->toDateString(),
            $request->date('to_date')->toDateString(),
        ));
    }

    public function salesRegister(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
        ]);

        return ApiResponse::success($this->reportService->salesRegister(
            $request->integer('customer_id') ?: null,
            ...$this->dateRange($request),
        ));
    }

    public function workOrderCollections(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'status' => ['nullable', Rule::in(WorkOrder::STATUSES)],
        ]);

        return ApiResponse::success($this->reportService->workOrderCollections(
            $request->integer('customer_id') ?: null,
            $request->string('status')->value() ?: null,
            ...$this->dateRange($request),
        ));
    }

    public function salesDashboard(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'status' => ['nullable', Rule::in(WorkOrder::STATUSES)],
        ]);

        return ApiResponse::success($this->reportService->salesDashboard(
            $request->string('status')->value() ?: null,
            ...$this->dateRange($request),
        ));
    }

    public function purchaseRegister(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->supplierRangeRules(),
            'work_order_id' => ['nullable', 'integer', Rule::exists('work_orders', 'id')],
        ]);

        [$fromDate, $toDate] = $this->dateRange($request);

        return ApiResponse::success($this->reportService->purchaseRegister(
            $this->ids($request, 'supplier_ids'),
            $fromDate,
            $toDate,
            $request->filled('work_order_id') ? $request->integer('work_order_id') : null,
        ));
    }

    public function purchaseItemDetails(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->supplierRangeRules(),
            'work_order_id' => ['nullable', 'integer', Rule::exists('work_orders', 'id')],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'custom_only' => ['nullable', 'boolean'],
        ]);

        [$fromDate, $toDate] = $this->dateRange($request);

        return ApiResponse::success($this->reportService->purchaseItemDetails(
            $this->ids($request, 'supplier_ids'),
            $fromDate,
            $toDate,
            $request->filled('work_order_id') ? $request->integer('work_order_id') : null,
            $request->filled('product_id') ? $request->integer('product_id') : null,
            $request->boolean('custom_only'),
        ));
    }

    public function salesDashboardDetails(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'card' => ['required', Rule::in(['work_orders', 'completed', 'outstanding_due', 'sales', 'received', 'outstanding', 'largest'])],
            'status' => ['nullable', Rule::in(WorkOrder::STATUSES)],
        ]);

        return ApiResponse::success($this->reportService->salesDashboardDetails(
            $request->string('card')->value(),
            $request->string('status')->value() ?: null,
            ...$this->dateRange($request),
        ));
    }

    public function workOrderProfitability(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'status' => ['nullable', Rule::in(WorkOrder::STATUSES)],
        ]);

        return ApiResponse::success($this->reportService->workOrderProfitability(
            $request->integer('customer_id') ?: null,
            $request->string('status')->value() ?: null,
            ...$this->dateRange($request),
        ));
    }

    public function workOrderDetails(Request $request): JsonResponse
    {
        $request->validate([
            ...$this->dateRangeRules(),
            'work_order_id' => ['required', 'integer', Rule::exists('work_orders', 'id')],
        ]);

        return ApiResponse::success($this->reportService->workOrderDetails(
            WorkOrder::withTrashed()->findOrFail($request->integer('work_order_id')),
            ...$this->dateRange($request),
        ));
    }

    public function customerCollections(Request $request): JsonResponse
    {
        $request->validate([
            'period' => ['required', Rule::in(['monthly', 'yearly'])],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'customer_ids' => ['nullable', 'array'],
            'customer_ids.*' => ['integer', Rule::exists('customers', 'id')],
        ]);

        return ApiResponse::success($this->reportService->customerCollections(
            $this->ids($request, 'customer_ids'),
            $request->string('period')->value(),
            $request->date('from_date')->toDateString(),
            $request->date('to_date')->toDateString(),
        ));
    }

    /**
     * Only asset (cash/bank) accounts are reconciled against a bank statement.
     */
    private function cashOrBankAccountRule(): Exists
    {
        return Rule::exists('chart_of_accounts', 'id')->where('account_type_id', AccountType::ASSET);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function supplierRangeRules(): array
    {
        return [
            ...$this->dateRangeRules(),
            'supplier_ids' => ['nullable', 'array'],
            'supplier_ids.*' => ['integer', Rule::exists('suppliers', 'id')],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function dateRangeRules(): array
    {
        return [
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function dateRange(Request $request): array
    {
        return [$request->date('from_date')?->toDateString(), $request->date('to_date')?->toDateString()];
    }

    /**
     * @return array<int, int>
     */
    private function ids(Request $request, string $key): array
    {
        return array_map('intval', array_filter((array) $request->input($key, [])));
    }
}
