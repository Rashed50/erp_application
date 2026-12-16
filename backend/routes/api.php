<?php

use App\Http\Controllers\Api\AccountReportController;
use App\Http\Controllers\Api\AccountTypeController;
use App\Http\Controllers\Api\ApprovalController;
use App\Http\Controllers\Api\Asset\AssetController;
use App\Http\Controllers\Api\Asset\EmployeeInventoryController;
use App\Http\Controllers\Api\Asset\InventoryDisposalController;
use App\Http\Controllers\Api\Asset\InventoryLookupController;
use App\Http\Controllers\Api\Asset\InventoryStockController;
use App\Http\Controllers\Api\Asset\InventoryTransferController;
use App\Http\Controllers\Api\Asset\InventoryUnitController;
use App\Http\Controllers\Api\Asset\InventoryWarehouseController;
use App\Http\Controllers\Api\Asset\ItemCategoryController;
use App\Http\Controllers\Api\Asset\ItemNameController;
use App\Http\Controllers\Api\Asset\ItemSubCategoryController;
use App\Http\Controllers\Api\Asset\MaterialRequestController;
use App\Http\Controllers\Api\Asset\PurchaseOrderController;
use App\Http\Controllers\Api\Attendance\AdmsController;
use App\Http\Controllers\Api\Attendance\AttendanceController;
use App\Http\Controllers\Api\Attendance\AttendanceHolidayController;
use App\Http\Controllers\Api\Attendance\AttendanceLogController;
use App\Http\Controllers\Api\Attendance\AttendancePeriodController;
use App\Http\Controllers\Api\Attendance\AttendanceReportController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashWithdrawController;
use App\Http\Controllers\Api\ChallanController;
use App\Http\Controllers\Api\ChartOfAccountController;
use App\Http\Controllers\Api\CompanySettingController;
use App\Http\Controllers\Api\ConcernCompanyController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CustomerTransactionController;
use App\Http\Controllers\Api\FundTransferController;
use App\Http\Controllers\Api\Hr\DepartmentController;
use App\Http\Controllers\Api\Hr\DesignationController;
use App\Http\Controllers\Api\Hr\EmployeeAdvanceController;
use App\Http\Controllers\Api\Hr\EmployeeController;
use App\Http\Controllers\Api\Hr\EmployeeFileController;
use App\Http\Controllers\Api\Hr\EmployeeWorkController;
use App\Http\Controllers\Api\Hr\HrReportController;
use App\Http\Controllers\Api\Hr\PayrollController;
use App\Http\Controllers\Api\Hr\SalaryDetailController;
use App\Http\Controllers\Api\IncomeExpenseTransactionController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\PermanentDeleteController;
use App\Http\Controllers\Api\PermissionCategoryController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\PurchasePaymentController;
use App\Http\Controllers\Api\QuotationController;
use App\Http\Controllers\Api\QuotationTermController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\SalePaymentController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\SupplierPaymentController;
use App\Http\Controllers\Api\SupplierTransactionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserRoleController;
use App\Http\Controllers\Api\WorkOrderController;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Device endpoint: add a dedicated ADMS authentication middleware before production.
// Route::post('/attendance/adms/cdata', [AdmsController::class, 'cdata']);

Route::middleware('auth:sanctum')->prefix('attendance')->group(function () {
    Route::get('/get-employees-for-attendance-in', [AttendanceController::class, 'getEmployeesForAttendanceIN']);
    Route::get('/get-employees-for-attendance-out', [AttendanceController::class, 'getEmployeesForAttendanceOUT']);

    Route::post('/check-in', [AttendanceController::class, 'checkIn'])->middleware('permission:attendance.check_in');
    Route::post('/check-out/preview', [AttendanceController::class, 'previewCheckOut'])->middleware('permission:attendance.check_out');
    Route::post('/check-out', [AttendanceController::class, 'checkOut'])->middleware('permission:attendance.check_out');

    // Holiday catalog managed from Settings > Other Settings. It lives under
    // /attendance because the data feeds attendance/overtime calculations.
    Route::middleware('permission:settings.update')->group(function () {
        Route::get('/holidays', [AttendanceHolidayController::class, 'index']);
        Route::post('/holidays', [AttendanceHolidayController::class, 'store']);
        Route::post('/holidays/sync/preview', [AttendanceHolidayController::class, 'syncPreview']);
        Route::post('/holidays/sync', [AttendanceHolidayController::class, 'sync']);
        Route::put('/holidays/{attendance_holiday}', [AttendanceHolidayController::class, 'update']);
        Route::delete('/holidays/{attendance_holiday}', [AttendanceHolidayController::class, 'destroy']);
    });

    Route::post('/process-logs', [AttendanceController::class, 'processLogs']);
    Route::get('/logs', [AttendanceLogController::class, 'index']);
    // Route::get('/reports/monthly', [AttendanceReportController::class, 'monthly']);
    Route::get('/periods', [AttendancePeriodController::class, 'index']);
    Route::post('/periods/submit', [AttendancePeriodController::class, 'submit']);
    Route::post('/periods/approve', [AttendancePeriodController::class, 'approve']);
    Route::post('/periods/lock', [AttendancePeriodController::class, 'lock']);
    Route::get('/', [AttendanceController::class, 'index']);
    Route::put('/{id}', [AttendanceController::class, 'update']);
    Route::delete('/{id}', [AttendanceController::class, 'destroy']);
    Route::get('/{dailyAttendance}', [AttendanceController::class, 'show'])->whereNumber('dailyAttendance');
    Route::post('/generate-monthly-records', [AttendanceController::class, 'generateMonthlyRecords'])->middleware('permission:attendance.process');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('quotations', [QuotationController::class, 'index'])->middleware('permission:quotations.view');
    // Same permission as the index it replaces in the work order form's quotation dropdown.
    Route::get('quotations/options', [QuotationController::class, 'options'])->name('quotations.options')->middleware('permission:quotations.view');
    Route::get('quotations/{quotation}', [QuotationController::class, 'show'])->middleware('permission:quotations.view');
    Route::post('quotations', [QuotationController::class, 'store'])->middleware('permission:quotations.create');
    Route::put('quotations/{quotation}', [QuotationController::class, 'update'])->middleware('permission:quotations.update');
    Route::delete('quotations/{quotation}', [QuotationController::class, 'destroy'])->middleware('permission:quotations.delete');
});

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::get('/branding', [CompanySettingController::class, 'branding'])->name('branding');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/user', function (Request $request) {
        return ApiResponse::success(new UserResource($request->user()->load('roles')));
    });

    // The signed-in user's own profile; no permission needed.
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Address dropdowns: any signed-in user may read the location lists.
    Route::prefix('/locations')->name('locations.')->group(function () {
        Route::get('/divisions', [LocationController::class, 'divisions'])->name('divisions');
        Route::get('/districts', [LocationController::class, 'districts'])->name('districts');
        Route::get('/upazilas', [LocationController::class, 'upazilas'])->name('upazilas');

        Route::middleware('permission:locations.create')->group(function () {
            Route::post('/divisions', [LocationController::class, 'storeDivision'])->name('divisions.store');
            Route::post('/districts', [LocationController::class, 'storeDistrict'])->name('districts.store');
            Route::post('/upazilas', [LocationController::class, 'storeUpazila'])->name('upazilas.store');
        });
    });

    // Every signed-in user needs the company branding (sidebar logo); only editing is gated.
    Route::get('/settings', [CompanySettingController::class, 'show'])->name('settings.show');
    Route::post('/settings', [CompanySettingController::class, 'update'])
        ->name('settings.update')
        ->middleware('permission:settings.update');

    // Sub-companies ("Quotation For" options). Reading is open to signed-in
    // users because the quotation form needs the list; managing needs settings.update.
    Route::get('/concern-companies', [ConcernCompanyController::class, 'index'])->name('concern-companies.index');
    Route::middleware('permission:settings.update')->group(function () {
        Route::post('/concern-companies', [ConcernCompanyController::class, 'store'])->name('concern-companies.store');
        Route::put('/concern-companies/{concern_company}', [ConcernCompanyController::class, 'update'])->name('concern-companies.update');
        Route::delete('/concern-companies/{concern_company}', [ConcernCompanyController::class, 'destroy'])->name('concern-companies.destroy');
    });

    // Terms & conditions catalog ("Terms and Conditions" options on quotations).
    // Reading is open to signed-in users because the quotation form needs the
    // active list; managing the catalog needs settings.update.
    Route::get('/quotation-terms', [QuotationTermController::class, 'index'])->name('quotation-terms.index');
    Route::middleware('permission:settings.update')->group(function () {
        Route::post('/quotation-terms', [QuotationTermController::class, 'store'])->name('quotation-terms.store');
        Route::post('/quotation-terms/reorder', [QuotationTermController::class, 'reorder'])->name('quotation-terms.reorder');
        Route::put('/quotation-terms/{quotation_term}', [QuotationTermController::class, 'update'])->name('quotation-terms.update');
        Route::patch('/quotation-terms/{quotation_term}/status', [QuotationTermController::class, 'updateStatus'])->name('quotation-terms.status');
        Route::delete('/quotation-terms/{quotation_term}', [QuotationTermController::class, 'destroy'])->name('quotation-terms.destroy');
    });

    Route::apiResource('users', UserController::class)
        ->middlewareFor(['index', 'show'], 'permission:users.view')
        ->middlewareFor('store', 'permission:users.create')
        ->middlewareFor('update', 'permission:users.update')
        ->middlewareFor('destroy', 'permission:users.delete');

    Route::post('/users/{user}/roles', [UserRoleController::class, 'store'])
        ->name('users.roles.store')
        ->middleware('permission:users.update');
    Route::delete('/users/{user}/roles/{role}', [UserRoleController::class, 'destroy'])
        ->name('users.roles.destroy')
        ->middleware('permission:users.update');

    // Same permission as the index it replaces in the user form's role dropdown.
    Route::get('/roles/options', [RoleController::class, 'options'])
        ->name('roles.options')
        ->middleware('permission:roles.view');

    Route::apiResource('roles', RoleController::class)
        ->middlewareFor(['index', 'show'], 'permission:roles.view')
        ->middlewareFor('store', 'permission:roles.create')
        ->middlewareFor('update', 'permission:roles.update')
        ->middlewareFor('destroy', 'permission:roles.delete');

    Route::get('/permissions', [PermissionController::class, 'index'])
        ->name('permissions.index')
        ->middleware('permission:roles.view');

    // Permissions grouped by category: read by the role screens, managed on the permissions screen.
    Route::get('/permission-categories', [PermissionCategoryController::class, 'index'])
        ->name('permission-categories.index')
        ->middleware('permission:permissions.view|roles.view|roles.create|roles.update');
    Route::post('/permission-categories', [PermissionCategoryController::class, 'store'])
        ->name('permission-categories.store')
        ->middleware('permission:permissions.create');
    Route::put('/permission-categories/{permission_category}', [PermissionCategoryController::class, 'update'])
        ->name('permission-categories.update')
        ->middleware('permission:permissions.update');
    Route::post('/permission-categories/{permission_category}/permissions', [PermissionCategoryController::class, 'storePermission'])
        ->name('permission-categories.permissions.store')
        ->middleware('permission:permissions.create');

    // Same permission as the index it replaces in the customer dropdowns.
    Route::get('/customers/options', [CustomerController::class, 'options'])
        ->name('customers.options')
        ->middleware('permission:customers.view');

    Route::apiResource('customers', CustomerController::class)
        ->middlewareFor(['index', 'show'], 'permission:customers.view')
        ->middlewareFor('store', 'permission:customers.create')
        ->middlewareFor('update', 'permission:customers.update')
        ->middlewareFor('destroy', 'permission:customers.delete');

    // The purchase and income/expense forms tag entries with any work order.
    Route::get('/work-orders/options', [WorkOrderController::class, 'options'])
        ->name('work-orders.options')
        ->middleware('permission:work-orders.view|purchases.create|purchases.update|income-expenses.create|income-expenses.update|account-reports.view|settings.update');

    Route::apiResource('work-orders', WorkOrderController::class)
        ->middlewareFor(['index', 'show'], 'permission:work-orders.view')
        ->middlewareFor('store', 'permission:work-orders.create')
        ->middlewareFor('update', 'permission:work-orders.update')
        ->middlewareFor('destroy', 'permission:work-orders.delete');

    Route::get('/work-orders-list', [WorkOrderController::class, 'getWorkOrderListForDropdownMenu'])->middleware('permission:work-orders.view');

    // The sale form needs a customer's work orders even without work-orders.view.
    Route::get('/customers/{customer}/work-orders', [WorkOrderController::class, 'forCustomer'])
        ->name('customers.work-orders.index')
        ->middleware('permission:work-orders.view|sales.create|sales.update');

    // Same permission as the index it replaces in the product dropdowns.
    Route::get('/products/options', [ProductController::class, 'options'])
        ->name('products.options')
        ->middleware('permission:products.view');

    Route::apiResource('products', ProductController::class)
        ->middlewareFor(['index', 'show'], 'permission:products.view')
        ->middlewareFor('store', 'permission:products.create')
        ->middlewareFor('update', 'permission:products.update')
        ->middlewareFor('destroy', 'permission:products.delete');

    Route::get('/customers/{customer}/transactions', [CustomerTransactionController::class, 'index'])
        ->name('customers.transactions.index')
        ->middleware('permission:customer-transactions.view');
    Route::post('/customers/{customer}/transactions', [CustomerTransactionController::class, 'store'])
        ->name('customers.transactions.store')
        ->middleware('permission:customer-transactions.create');
    Route::delete('/customers/{customer}/transactions/{transaction}', [CustomerTransactionController::class, 'destroy'])
        ->name('customers.transactions.destroy')
        ->middleware('permission:customer-transactions.delete');

    // Same permission as the index it replaces in the supplier dropdowns.
    Route::get('/suppliers/options', [SupplierController::class, 'options'])
        ->name('suppliers.options')
        ->middleware('permission:suppliers.view');

    Route::apiResource('suppliers', SupplierController::class)
        ->middlewareFor(['index', 'show'], 'permission:suppliers.view')
        ->middlewareFor('store', 'permission:suppliers.create')
        ->middlewareFor('update', 'permission:suppliers.update')
        ->middlewareFor('destroy', 'permission:suppliers.delete');

    Route::get('/suppliers/{supplier}/transactions', [SupplierTransactionController::class, 'index'])
        ->name('suppliers.transactions.index')
        ->middleware('permission:supplier-transactions.view');
    Route::post('/suppliers/{supplier}/transactions', [SupplierTransactionController::class, 'store'])
        ->name('suppliers.transactions.store')
        ->middleware('permission:supplier-transactions.create');
    Route::delete('/suppliers/{supplier}/transactions/{transaction}', [SupplierTransactionController::class, 'destroy'])
        ->name('suppliers.transactions.destroy')
        ->middleware('permission:supplier-transactions.delete');

    // Same permission as the purchase index it replaces in the bill payment form.
    Route::get('/suppliers/{supplier}/due-purchases', [PurchaseController::class, 'dueForSupplier'])
        ->name('suppliers.due-purchases.index')
        ->middleware('permission:purchases.view');

    Route::apiResource('purchases', PurchaseController::class)
        ->middlewareFor(['index', 'show'], 'permission:purchases.view')
        ->middlewareFor('store', 'permission:purchases.create')
        ->middlewareFor('update', 'permission:purchases.update')
        ->middlewareFor('destroy', 'permission:purchases.delete');

    // Supplier (purchase bill) payments, at the same URLs as the payroll_software
    // Account module's admin/accounting/purchase/payment/* pages.
    Route::prefix('/accounting/purchase/payment')->name('supplier-payments.')->group(function () {
        Route::get('/list', [SupplierPaymentController::class, 'index'])
            ->name('index')
            ->middleware('permission:supplier-payments.view');
        Route::post('/store', [SupplierPaymentController::class, 'store'])
            ->name('store')
            ->middleware('permission:supplier-payments.create');
        Route::get('/{supplier_payment}', [SupplierPaymentController::class, 'show'])
            ->whereNumber('supplier_payment')
            ->name('show')
            ->middleware('permission:supplier-payments.view');
        Route::delete('/{supplier_payment}', [SupplierPaymentController::class, 'destroy'])
            ->whereNumber('supplier_payment')
            ->name('destroy')
            ->middleware('permission:supplier-payments.delete');
    });

    // Internal fund transfers, at the same URLs as the payroll_software Account
    // module's admin/accounting/internal-fund-transfer* pages.
    Route::prefix('/accounting')->name('fund-transfers.')->group(function () {
        Route::get('/internal-fund-transfer/list', [FundTransferController::class, 'index'])
            ->name('index')
            ->middleware('permission:fund-transfers.view');
        Route::post('/internal-fund-transfer-store', [FundTransferController::class, 'store'])
            ->name('store')
            ->middleware('permission:fund-transfers.create');
        Route::get('/internal-fund-transfer/{fund_transfer}', [FundTransferController::class, 'show'])
            ->whereNumber('fund_transfer')
            ->name('show')
            ->middleware('permission:fund-transfers.view');
        Route::delete('/internal-fund-transfer/{fund_transfer}', [FundTransferController::class, 'destroy'])
            ->whereNumber('fund_transfer')
            ->name('destroy')
            ->middleware('permission:fund-transfers.delete');
    });

    // Cash an employee withdraws into a petty cash account; pending until approved.
    Route::prefix('/accounting/cash-withdraws')->name('cash-withdraws.')->group(function () {
        Route::get('/', [CashWithdrawController::class, 'index'])
            ->name('index')
            ->middleware('permission:cash-withdraws.view');
        Route::get('/report', [CashWithdrawController::class, 'report'])
            ->name('report')
            ->middleware('permission:cash-withdraws.report');
        Route::post('/', [CashWithdrawController::class, 'store'])
            ->name('store')
            ->middleware('permission:cash-withdraws.create');
        Route::get('/{cash_withdraw}', [CashWithdrawController::class, 'show'])
            ->whereNumber('cash_withdraw')
            ->name('show')
            ->middleware('permission:cash-withdraws.view');
        Route::delete('/{cash_withdraw}', [CashWithdrawController::class, 'destroy'])
            ->whereNumber('cash_withdraw')
            ->name('destroy')
            ->middleware('permission:cash-withdraws.delete');
    });

    Route::post('/purchases/{purchase}/payments', [PurchasePaymentController::class, 'store'])
        ->name('purchases.payments.store')
        ->middleware('permission:purchase-payments.create');

    Route::apiResource('sales', SaleController::class)
        ->middlewareFor(['index', 'show'], 'permission:sales.view')
        ->middlewareFor('store', 'permission:sales.create')
        ->middlewareFor('update', 'permission:sales.update')
        ->middlewareFor('destroy', 'permission:sales.delete');

    Route::post('/sales/{sale}/payments', [SalePaymentController::class, 'store'])
        ->name('sales.payments.store')
        ->middleware('permission:sale-payments.create');

    // Delivery challans: a draft from the sale form, or a snapshot of a sale.
    Route::post('/challans', [ChallanController::class, 'store'])
        ->name('challans.store')
        ->middleware('permission:sales.create');
    Route::post('/sales/{sale}/challans', [ChallanController::class, 'storeForSale'])
        ->name('sales.challans.store')
        ->middleware('permission:sales.create');
    Route::middleware('permission:sales.view|sales.create')->group(function () {
        Route::get('/challans', [ChallanController::class, 'index'])->name('challans.index');
        Route::get('/challans/{challan}', [ChallanController::class, 'show'])
            ->whereNumber('challan')
            ->name('challans.show');
    });
    Route::delete('/challans/{challan}', [ChallanController::class, 'destroy'])
        ->whereNumber('challan')
        ->name('challans.destroy')
        ->middleware('permission:sales.delete');

    Route::get('/account-types', [AccountTypeController::class, 'index'])
        ->name('account-types.index')
        ->middleware('permission:ledger-accounts.view');

    // Same permission as the index it replaces in the account dropdowns.
    Route::get('/ledger-accounts/options', [ChartOfAccountController::class, 'options'])
        ->name('ledger-accounts.options')
        ->middleware('permission:ledger-accounts.view');

    Route::get('/ledger-accounts/children', [ChartOfAccountController::class, 'children'])
        ->name('ledger-accounts.children')
        ->middleware('permission:ledger-accounts.create|ledger-accounts.update');

    Route::get('/ledger-accounts/{ledger_account}/next-account-number', [ChartOfAccountController::class, 'nextAccountNumber'])
        ->name('ledger-accounts.next-account-number')
        ->middleware('permission:ledger-accounts.create|ledger-accounts.update');

    Route::apiResource('ledger-accounts', ChartOfAccountController::class)
        ->middlewareFor(['index', 'show'], 'permission:ledger-accounts.view')
        ->middlewareFor('store', 'permission:ledger-accounts.create')
        ->middlewareFor('update', 'permission:ledger-accounts.update')
        ->middlewareFor('destroy', 'permission:ledger-accounts.delete');

    // Ledger reports, computed from the journal as in the payroll_software
    // Account module's admin/accounting/reports/* pages.
    Route::prefix('/accounting/reports')->name('account-reports.')->middleware('permission:account-reports.view')->group(function () {
        Route::get('/dashboard', [AccountReportController::class, 'dashboard'])->name('dashboard');
        Route::get('/dashboard-details', [AccountReportController::class, 'dashboardDetails'])->name('dashboard-details');
        Route::get('/general-ledger', [AccountReportController::class, 'generalLedger'])->name('general-ledger');
        Route::get('/trial-balance', [AccountReportController::class, 'trialBalance'])->name('trial-balance');
        Route::get('/ledger-balances', [AccountReportController::class, 'ledgerBalances'])->name('ledger-balances');
        Route::get('/profit-loss', [AccountReportController::class, 'profitAndLoss'])->name('profit-loss');
        Route::get('/balance-sheet', [AccountReportController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('/balance-sheet-details', [AccountReportController::class, 'balanceSheetDetails'])->name('balance-sheet-details');
        Route::get('/cash-transactions', [AccountReportController::class, 'cashTransactions'])->name('cash-transactions');
        Route::get('/supplier-statement', [AccountReportController::class, 'supplierStatement'])->name('supplier-statement');
        Route::get('/supplier-balances', [AccountReportController::class, 'supplierBalances'])->name('supplier-balances');
        Route::get('/customer-statement', [AccountReportController::class, 'customerStatement'])->name('customer-statement');
        Route::get('/supplier-payments', [AccountReportController::class, 'supplierPayments'])->name('supplier-payments');
        Route::get('/customer-payments', [AccountReportController::class, 'customerPayments'])->name('customer-payments');
        Route::get('/expense-details', [AccountReportController::class, 'expenseDetails'])->name('expense-details');
        Route::get('/sales-purchase-summary', [AccountReportController::class, 'salesPurchaseSummary'])->name('sales-purchase-summary');
        Route::get('/sales', [AccountReportController::class, 'salesRegister'])->name('sales');
        Route::get('/purchases', [AccountReportController::class, 'purchaseRegister'])->name('purchases');
        Route::get('/purchase-items', [AccountReportController::class, 'purchaseItemDetails'])->name('purchase-items');
        Route::get('/sales-dashboard', [AccountReportController::class, 'salesDashboard'])->name('sales-dashboard');
        Route::get('/sales-dashboard-details', [AccountReportController::class, 'salesDashboardDetails'])->name('sales-dashboard-details');
        Route::get('/work-order-collections', [AccountReportController::class, 'workOrderCollections'])->name('work-order-collections');
        Route::get('/work-order-profitability', [AccountReportController::class, 'workOrderProfitability'])->name('work-order-profitability');
        Route::get('/work-order-details', [AccountReportController::class, 'workOrderDetails'])->name('work-order-details');
        Route::get('/customer-collections', [AccountReportController::class, 'customerCollections'])->name('customer-collections');
        Route::get('/bank-reconciliation', [AccountReportController::class, 'bankReconciliation'])->name('bank-reconciliation');
        Route::patch('/bank-reconciliation/cleared', [AccountReportController::class, 'markCleared'])
            ->name('bank-reconciliation.cleared')
            ->middleware('permission:account-reports.reconcile');
    });

    Route::apiResource('income-expenses', IncomeExpenseTransactionController::class)
        ->middlewareFor(['index', 'show'], 'permission:income-expenses.view')
        ->middlewareFor('store', 'permission:income-expenses.create')
        ->middlewareFor('update', 'permission:income-expenses.update')
        ->middlewareFor('destroy', 'permission:income-expenses.delete');
    Route::post('/customers/{customer}/approve', [ApprovalController::class, 'customer'])
        ->name('customers.approve')
        ->middleware('permission:customers.approve');

    Route::post('/work-orders/{work_order}/approve', [ApprovalController::class, 'workOrder'])
        ->name('work-orders.approve')
        ->middleware('permission:work-orders.approve');

    Route::post('/suppliers/{supplier}/approve', [ApprovalController::class, 'supplier'])
        ->name('suppliers.approve')
        ->middleware('permission:suppliers.approve');

    Route::post('/purchases/{purchase}/approve', [ApprovalController::class, 'purchase'])
        ->name('purchases.approve')
        ->middleware('permission:purchases.approve');

    Route::post('/sales/{sale}/approve', [ApprovalController::class, 'sale'])
        ->name('sales.approve')
        ->middleware('permission:sales.approve');

    Route::post('/accounting/internal-fund-transfer/{fund_transfer}/approve', [ApprovalController::class, 'fundTransfer'])
        ->name('fund-transfers.approve')
        ->middleware('permission:fund-transfers.approve');

    Route::post('/accounting/cash-withdraws/{cash_withdraw}/approve', [ApprovalController::class, 'cashWithdraw'])
        ->whereNumber('cash_withdraw')
        ->name('cash-withdraws.approve')
        ->middleware('permission:cash-withdraws.approve');

    Route::post('/accounting/purchase/payment/{supplier_payment}/approve', [ApprovalController::class, 'supplierPayment'])
        ->name('supplier-payments.approve')
        ->middleware('permission:supplier-payments.approve');

    Route::post('/ledger-accounts/{ledger_account}/approve', [ApprovalController::class, 'ledgerAccount'])
        ->name('ledger-accounts.approve')
        ->middleware('permission:ledger-accounts.approve');

    Route::post('/income-expenses/{income_expense}/approve', [ApprovalController::class, 'incomeExpense'])
        ->name('income-expenses.approve')
        ->middleware('permission:income-expenses.approve');

    // Only pending records can be removed for good; approved ones are soft deleted.
    Route::delete('/customers/{customer}/permanent', [PermanentDeleteController::class, 'customer'])
        ->name('customers.permanent-delete')
        ->middleware('permission:customers.delete');

    Route::delete('/work-orders/{work_order}/permanent', [PermanentDeleteController::class, 'workOrder'])
        ->name('work-orders.permanent-delete')
        ->middleware('permission:work-orders.delete');

    Route::delete('/suppliers/{supplier}/permanent', [PermanentDeleteController::class, 'supplier'])
        ->name('suppliers.permanent-delete')
        ->middleware('permission:suppliers.delete');

    Route::delete('/purchases/{purchase}/permanent', [PermanentDeleteController::class, 'purchase'])
        ->name('purchases.permanent-delete')
        ->middleware('permission:purchases.delete');

    Route::delete('/sales/{sale}/permanent', [PermanentDeleteController::class, 'sale'])
        ->name('sales.permanent-delete')
        ->middleware('permission:sales.delete');

    Route::delete('/accounting/internal-fund-transfer/{fund_transfer}/permanent', [PermanentDeleteController::class, 'fundTransfer'])
        ->name('fund-transfers.permanent-delete')
        ->middleware('permission:fund-transfers.delete');

    Route::delete('/accounting/cash-withdraws/{cash_withdraw}/permanent', [PermanentDeleteController::class, 'cashWithdraw'])
        ->name('cash-withdraws.permanent-delete')
        ->middleware('permission:cash-withdraws.delete');

    Route::delete('/accounting/purchase/payment/{supplier_payment}/permanent', [PermanentDeleteController::class, 'supplierPayment'])
        ->name('supplier-payments.permanent-delete')
        ->middleware('permission:supplier-payments.delete');

    Route::delete('/ledger-accounts/{ledger_account}/permanent', [PermanentDeleteController::class, 'ledgerAccount'])
        ->name('ledger-accounts.permanent-delete')
        ->middleware('permission:ledger-accounts.delete');

    Route::delete('/income-expenses/{income_expense}/permanent', [PermanentDeleteController::class, 'incomeExpense'])
        ->name('income-expenses.permanent-delete')
        ->middleware('permission:income-expenses.delete');

    /* ====================== HR & Payroll ====================== */
    Route::prefix('/hr')->name('hr.')->group(function () {
        Route::get('/dashboard', [HrReportController::class, 'dashboard'])
            ->name('dashboard')
            ->middleware('permission:employees.view|payroll.view');

        Route::apiResource('departments', DepartmentController::class)
            ->except('destroy')
            ->middlewareFor(['index', 'show'], 'permission:departments.view')
            ->middlewareFor('store', 'permission:departments.create')
            ->middlewareFor('update', 'permission:departments.update');
        Route::patch('/departments/{department}/status', [DepartmentController::class, 'updateStatus'])
            ->name('departments.status')
            ->middleware('permission:departments.update');

        Route::apiResource('designations', DesignationController::class)
            ->except('destroy')
            ->middlewareFor(['index', 'show'], 'permission:designations.view')
            ->middlewareFor('store', 'permission:designations.create')
            ->middlewareFor('update', 'permission:designations.update');
        Route::patch('/designations/{designation}/status', [DesignationController::class, 'updateStatus'])
            ->name('designations.status')
            ->middleware('permission:designations.update');

        Route::get('/employees/options', [EmployeeController::class, 'options'])
            ->name('employees.options')
            ->middleware('permission:employees.view|employee-works.view|payroll.view|hr-reports.view');

        // Employee pickers on the work, advance, payroll, report, purchase and income/expense
        // screens; same permissions as the index they used to load.
        Route::get('/employees/lookup', [EmployeeController::class, 'lookup'])
            ->name('employees.lookup')
            ->middleware('permission:employees.view|employee-works.view|employee-advances.create|hr-reports.view|purchases.create|purchases.update|income-expenses.create|income-expenses.update');

        Route::get('/employees', [EmployeeController::class, 'index'])
            ->name('employees.index')
            ->middleware('permission:employees.view|employee-works.view|employee-advances.create|hr-reports.view|purchases.create|purchases.update|income-expenses.create|income-expenses.update');
        Route::apiResource('employees', EmployeeController::class)
            ->except('index')
            ->middlewareFor('show', 'permission:employees.view')
            ->middlewareFor('store', 'permission:employees.create')
            ->middlewareFor('update', 'permission:employees.update')
            ->middlewareFor('destroy', 'permission:employees.delete');

        Route::post('/employees/{employee}/files', [EmployeeFileController::class, 'store'])
            ->name('employees.files.store')
            ->middleware('permission:employees.update');
        Route::get('/employee-files/{employee_file}/download', [EmployeeFileController::class, 'download'])
            ->name('employee-files.download')
            ->middleware('permission:employees.view');
        Route::delete('/employee-files/{employee_file}', [EmployeeFileController::class, 'destroy'])
            ->name('employee-files.destroy')
            ->middleware('permission:employees.update');

        Route::get('/employees/{employee}/salary-details', [SalaryDetailController::class, 'index'])
            ->name('employees.salary-details.index')
            ->middleware('permission:salary-configs.view');
        Route::get('/employees/{employee}/salary-detail-logs', [SalaryDetailController::class, 'logs'])
            ->name('employees.salary-detail-logs.index')
            ->middleware('permission:salary-configs.view');
        Route::post('/employees/{employee}/salary-details', [SalaryDetailController::class, 'store'])
            ->name('employees.salary-details.store')
            ->middleware('permission:salary-configs.create');
        Route::put('/salary-details/{salary_detail}', [SalaryDetailController::class, 'update'])
            ->name('salary-details.update')
            ->middleware('permission:salary-configs.update');
        Route::delete('/salary-details/{salary_detail}', [SalaryDetailController::class, 'destroy'])
            ->name('salary-details.destroy')
            ->middleware('permission:salary-configs.delete');

        Route::get('/employee-works/find', [EmployeeWorkController::class, 'find'])
            ->name('employee-works.find')
            ->middleware('permission:employee-works.view');
        Route::get('/employee-works', [EmployeeWorkController::class, 'index'])
            ->name('employee-works.index')
            ->middleware('permission:employee-works.view|hr-reports.view');
        Route::apiResource('employee-works', EmployeeWorkController::class)
            ->only(['store', 'update', 'destroy'])
            ->middlewareFor('store', 'permission:employee-works.create')
            ->middlewareFor('update', 'permission:employee-works.update')
            ->middlewareFor('destroy', 'permission:employee-works.delete');

        // Cash/bank accounts that advances and salaries are paid from (or repaid into).
        Route::get('/payment-accounts', [ChartOfAccountController::class, 'paymentAccounts'])
            ->name('payment-accounts')
            ->middleware('permission:employee-advances.create|employee-advances.update|employee-advances.recover|payroll.pay');

        // Advance salary, recovered by installments at salary generation.
        Route::apiResource('employee-advances', EmployeeAdvanceController::class)
            ->middlewareFor(['index', 'show'], 'permission:employee-advances.view')
            ->middlewareFor('store', 'permission:employee-advances.create')
            ->middlewareFor('update', 'permission:employee-advances.update')
            ->middlewareFor('destroy', 'permission:employee-advances.delete');
        Route::post('/employee-advances/{employee_advance}/recoveries', [EmployeeAdvanceController::class, 'storeRecovery'])
            ->name('employee-advances.recoveries.store')
            ->middleware('permission:employee-advances.recover');
        Route::delete('/advance-recoveries/{advance_recovery}', [EmployeeAdvanceController::class, 'destroyRecovery'])
            ->name('advance-recoveries.destroy')
            ->middleware('permission:employee-advances.recover');

        Route::get('/payroll/preview', [PayrollController::class, 'preview'])
            ->name('payroll.preview')
            ->middleware('permission:payroll.generate');
        Route::post('/payroll/generate', [PayrollController::class, 'generate'])
            ->name('payroll.generate')
            ->middleware('permission:payroll.generate');
        Route::get('/salary-histories', [PayrollController::class, 'index'])
            ->name('salary-histories.index')
            ->middleware('permission:payroll.view|hr-reports.view');
        Route::post('/salary-histories/approve', [PayrollController::class, 'approve'])
            ->name('salary-histories.approve')
            ->middleware('permission:payroll.approve');
        Route::post('/salary-histories/pay', [PayrollController::class, 'pay'])
            ->name('salary-histories.pay')
            ->middleware('permission:payroll.pay');
        Route::post('/salary-histories/{salary_history}/payments', [PayrollController::class, 'storePayment'])
            ->whereNumber('salary_history')
            ->name('salary-histories.payments.store')
            ->middleware('permission:payroll.pay');
        Route::delete('/salary-payments/{salary_payment}', [PayrollController::class, 'destroyPayment'])
            ->name('salary-payments.destroy')
            ->middleware('permission:payroll.pay');
        Route::get('/salary-histories/{salary_history}', [PayrollController::class, 'show'])
            ->whereNumber('salary_history')
            ->name('salary-histories.show')
            ->middleware('permission:payroll.view');
        Route::post('/salary-histories/{salary_history}/cancel', [PayrollController::class, 'cancel'])
            ->whereNumber('salary_history')
            ->name('salary-histories.cancel')
            ->middleware('permission:payroll.cancel');

        Route::get('/reports/department-wise', [HrReportController::class, 'departmentWise'])
            ->name('reports.department-wise')
            ->middleware('permission:hr-reports.view');
        Route::get('/reports/salary-summary', [HrReportController::class, 'salarySummary'])
            ->name('reports.salary-summary')
            ->middleware('permission:hr-reports.view');
        Route::get('/reports/salary-changes', [HrReportController::class, 'salaryChanges'])
            ->name('reports.salary-changes')
            ->middleware('permission:hr-reports.view');
        Route::get('/reports/salary-due', [HrReportController::class, 'salaryDue'])
            ->name('reports.salary-due')
            ->middleware('permission:hr-reports.view|payroll.pay');
    });

    /* ====================== Asset ====================== */
    Route::prefix('/asset')->name('asset.')->group(function () {
        // Dropdowns on the sub category and item forms.
        Route::get('/item-categories/options', [ItemCategoryController::class, 'options'])
            ->name('item-categories.options')
            ->middleware('permission:item-categories.view|item-sub-categories.view|item-sub-categories.create|item-sub-categories.update|item-names.view|item-names.create|item-names.update');
        Route::get('/item-sub-categories/options', [ItemSubCategoryController::class, 'options'])
            ->name('item-sub-categories.options')
            ->middleware('permission:item-sub-categories.view|item-names.view|item-names.create|item-names.update');

        Route::apiResource('item-categories', ItemCategoryController::class)
            ->except('destroy')
            ->middlewareFor(['index', 'show'], 'permission:item-categories.view')
            ->middlewareFor('store', 'permission:item-categories.create')
            ->middlewareFor('update', 'permission:item-categories.update');
        Route::patch('/item-categories/{item_category}/status', [ItemCategoryController::class, 'updateStatus'])
            ->name('item-categories.status')
            ->middleware('permission:item-categories.update');

        Route::apiResource('item-sub-categories', ItemSubCategoryController::class)
            ->except('destroy')
            ->middlewareFor(['index', 'show'], 'permission:item-sub-categories.view')
            ->middlewareFor('store', 'permission:item-sub-categories.create')
            ->middlewareFor('update', 'permission:item-sub-categories.update');
        Route::patch('/item-sub-categories/{item_sub_category}/status', [ItemSubCategoryController::class, 'updateStatus'])
            ->name('item-sub-categories.status')
            ->middleware('permission:item-sub-categories.update');

        Route::apiResource('item-names', ItemNameController::class)
            ->except('destroy')
            ->middlewareFor(['index', 'show'], 'permission:item-names.view')
            ->middlewareFor('store', 'permission:item-names.create')
            ->middlewareFor('update', 'permission:item-names.update');
        Route::patch('/item-names/{item_name}/status', [ItemNameController::class, 'updateStatus'])
            ->name('item-names.status')
            ->middleware('permission:item-names.update');

        Route::get('lookups/inventory-units', [InventoryUnitController::class, 'getInventoryUnit'])
            ->middleware('permission:quotations.create|quotations.update');

        /* ---------- Inventory setup ---------- */
        Route::get('/units/options', [InventoryUnitController::class, 'options'])
            ->name('units.options')
            ->middleware('permission:inventory-units.view|item-names.create|item-names.update|sales.create|sales.update|purchases.create|purchases.update');
        Route::apiResource('units', InventoryUnitController::class)
            ->except('destroy')
            ->parameters(['units' => 'inventory_unit'])
            ->middlewareFor(['index', 'show'], 'permission:inventory-units.view')
            ->middlewareFor('store', 'permission:inventory-units.create')
            ->middlewareFor('update', 'permission:inventory-units.update');

        // Store pickers on every stock movement screen.
        Route::get('/warehouses/options', [InventoryWarehouseController::class, 'options'])
            ->name('warehouses.options')
            ->middleware('permission:warehouses.view|material-requests.create|purchase-orders.receive|inventory-transfers.create|employee-inventory.issue|employee-inventory.return|assets.return|inventory-disposals.create|inventory-stocks.view');
        Route::apiResource('warehouses', InventoryWarehouseController::class)
            ->except('destroy')
            ->middlewareFor(['index', 'show'], 'permission:warehouses.view')
            ->middlewareFor('store', 'permission:warehouses.create')
            ->middlewareFor('update', 'permission:warehouses.update');

        // Dropdowns shared by the procurement, stock, custody and disposal screens.
        Route::middleware('permission:warehouses.view|material-requests.view|material-requests.create|purchase-orders.view|purchase-orders.create|purchase-orders.receive|inventory-transfers.view|inventory-transfers.create|inventory-stocks.view|employee-inventory.view|employee-inventory.issue|assets.view|assets.assign|inventory-disposals.view|inventory-disposals.create')
            ->group(function () {
                Route::get('/lookups', [InventoryLookupController::class, 'index'])->name('lookups');
                Route::get('/lookups/serials', [InventoryLookupController::class, 'serials'])->name('lookups.serials');
            });

        /* ---------- Procurement ---------- */
        // Same permission as the index it replaces in the purchase order form's request picker.
        Route::get('/material-requests/open', [MaterialRequestController::class, 'open'])
            ->name('material-requests.open')
            ->middleware('permission:material-requests.view');
        Route::apiResource('material-requests', MaterialRequestController::class)
            ->only(['index', 'show', 'store'])
            ->middlewareFor(['index', 'show'], 'permission:material-requests.view')
            ->middlewareFor('store', 'permission:material-requests.create');
        Route::post('/material-requests/{material_request}/approve', [MaterialRequestController::class, 'approve'])
            ->name('material-requests.approve')
            ->middleware('permission:material-requests.approve');
        Route::post('/material-requests/{material_request}/reject', [MaterialRequestController::class, 'reject'])
            ->name('material-requests.reject')
            ->middleware('permission:material-requests.approve');

        Route::apiResource('purchase-orders', PurchaseOrderController::class)
            ->only(['index', 'show', 'store'])
            ->middlewareFor(['index', 'show'], 'permission:purchase-orders.view')
            ->middlewareFor('store', 'permission:purchase-orders.create');
        Route::post('/purchase-orders/{purchase_order}/approve', [PurchaseOrderController::class, 'approve'])
            ->name('purchase-orders.approve')
            ->middleware('permission:purchase-orders.approve');
        Route::post('/purchase-orders/{purchase_order}/receive', [PurchaseOrderController::class, 'receive'])
            ->name('purchase-orders.receive')
            ->middleware('permission:purchase-orders.receive');

        /* ---------- Stock movement ---------- */
        Route::apiResource('transfers', InventoryTransferController::class)
            ->only(['index', 'show', 'store'])
            ->middlewareFor(['index', 'show'], 'permission:inventory-transfers.view')
            ->middlewareFor('store', 'permission:inventory-transfers.create');
        Route::post('/transfers/{transfer}/approve', [InventoryTransferController::class, 'approve'])
            ->name('transfers.approve')
            ->middleware('permission:inventory-transfers.approve');
        Route::post('/transfers/{transfer}/dispatch', [InventoryTransferController::class, 'dispatch'])
            ->name('transfers.dispatch')
            ->middleware('permission:inventory-transfers.dispatch');
        Route::post('/transfers/{transfer}/receive', [InventoryTransferController::class, 'receive'])
            ->name('transfers.receive')
            ->middleware('permission:inventory-transfers.receive');

        Route::get('/stocks', [InventoryStockController::class, 'index'])
            ->name('stocks.index')
            ->middleware('permission:inventory-stocks.view');
        Route::get('/stock-transactions', [InventoryStockController::class, 'transactions'])
            ->name('stock-transactions.index')
            ->middleware('permission:inventory-stocks.view');

        Route::get('/employee-inventory', [EmployeeInventoryController::class, 'index'])
            ->name('employee-inventory.index')
            ->middleware('permission:employee-inventory.view');
        Route::post('/employee-inventory/issue', [EmployeeInventoryController::class, 'issue'])
            ->name('employee-inventory.issue')
            ->middleware('permission:employee-inventory.issue');
        Route::get('/employee-inventory/{employee_inventory}', [EmployeeInventoryController::class, 'show'])
            ->whereNumber('employee_inventory')
            ->name('employee-inventory.show')
            ->middleware('permission:employee-inventory.view');
        Route::post('/employee-inventory/{employee_inventory}/return', [EmployeeInventoryController::class, 'returnItem'])
            ->name('employee-inventory.return')
            ->middleware('permission:employee-inventory.return');

        /* ---------- Asset register ---------- */
        Route::get('/assets', [AssetController::class, 'index'])
            ->name('assets.index')
            ->middleware('permission:assets.view');
        Route::get('/assets/{asset}', [AssetController::class, 'show'])
            ->name('assets.show')
            ->middleware('permission:assets.view');
        Route::post('/assets/{asset}/assign', [AssetController::class, 'assign'])
            ->name('assets.assign')
            ->middleware('permission:assets.assign');
        Route::post('/asset-assignments/{asset_assignment}/return', [AssetController::class, 'returnAsset'])
            ->name('asset-assignments.return')
            ->middleware('permission:assets.return');

        /* ---------- Disposal ---------- */
        Route::apiResource('disposals', InventoryDisposalController::class)
            ->only(['index', 'show', 'store'])
            ->middlewareFor(['index', 'show'], 'permission:inventory-disposals.view')
            ->middlewareFor('store', 'permission:inventory-disposals.create');
        Route::post('/disposals/{disposal}/approve', [InventoryDisposalController::class, 'approve'])
            ->name('disposals.approve')
            ->middleware('permission:inventory-disposals.approve');
        Route::post('/disposals/{disposal}/dispose', [InventoryDisposalController::class, 'dispose'])
            ->name('disposals.dispose')
            ->middleware('permission:inventory-disposals.dispose');
    });
});
