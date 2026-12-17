<template>
    <!-- Menu Bar -->
    <v-navigation-drawer v-model="drawer" class="navigation__drawer">
        <div class="sidebar__header">
            <img :src="settings.company?.logo_url || logoPlaceholder" :data-placeholder="logoPlaceholder"
                alt="Company Logo" />
            <div class="identity">
                <p class="company-name">{{ settings.company?.company_name || 'SN' }}</p>
                <!-- <p><span class="badge rounded-pill bg-success">{{ auth?.user?.roles?.[0] }}</span></p> -->
            </div>
        </div>
        <!-- sidebar body -->
        <v-list dense open-strategy="single">
            <!-- menu start -->

            <v-list-item class="">
                <router-link :to="{ name: 'admin_dashboard' }" class="custom_router_link">
                    <span class="sidebar-menu-icon">
                        <i class="fa-solid fa-house"></i>
                    </span>
                    {{ $t('nav.dashboard') }}
                </router-link>
            </v-list-item>

            <!-- User Menu START -->
            <v-list-item class="" v-if="can(['users.view'])">
                <router-link :to="{ name: 'admin_users' }" class="custom_router_link">
                    <span class="sidebar-menu-icon">
                        <i class="fa-solid fa-address-card"></i>
                    </span>
                    {{ $t('nav.user') }}
                </router-link>
            </v-list-item>
            <!-- User Menu END -->

            <!-- Accounts Menu START -->
            <!-- Grouped and named like the payroll_software Accounting sidebar. -->
            <v-list-group value="accounts" v-if="canAny([
                'ledger-accounts.view', 'supplier-payments.view', 'supplier-payments.create',
                'fund-transfers.view', 'fund-transfers.create', 'customers.view', 'work-orders.view', 'products.view', 'sales.view',
                'sales.create', 'purchases.view', 'purchases.create', 'income-expenses.view',
                'income-expenses.create', 'suppliers.view', 'suppliers.create', 'account-reports.view',
                'cash-withdraws.view', 'cash-withdraws.create', 'cash-withdraws.report',
            ])">
                <template v-slot:activator="{ props }">
                    <v-list-item v-bind="props">
                        <div class="custom_dropdown_router_link custom_mb_10">
                            <span class="sidebar-menu-icon">
                                <i class="fa-solid fa-wallet"></i>
                            </span>
                            {{ $t('nav.accounting') }}
                        </div>
                    </v-list-item>
                </template>

                <!-- Account Setting -->
                <v-list-group value="accounts-setting" v-if="canAny(['ledger-accounts.view'])">
                    <template v-slot:activator="{ props }">
                        <v-list-item v-bind="props">
                            <div class="custom_dropdown_router_link custom_mb_10 ml-3">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-diagram-project"></i>
                                </span>
                                {{ $t('nav.accountSetting') }}
                            </div>
                        </v-list-item>
                    </template>
                    <div>
                        <router-link :to="{ name: 'admin_ledger_accounts_list' }" class="custom_router_sub_link"
                            v-if="can(['ledger-accounts.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.generalLedger') }}
                            </span>
                        </router-link>
                    </div>
                </v-list-group>

                <!-- Payment -->
                <v-list-group value="accounts-payment" v-if="canAny([
                    'supplier-payments.view', 'supplier-payments.create', 'fund-transfers.view', 'fund-transfers.create',
                ])">
                    <template v-slot:activator="{ props }">
                        <v-list-item v-bind="props">
                            <div class="custom_dropdown_router_link custom_mb_10 ml-3">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-money-bill-transfer"></i>
                                </span>
                                {{ $t('nav.payment') }}
                            </div>
                        </v-list-item>
                    </template>
                    <div>
                        <router-link :to="{ name: 'admin_supplier_payment_add' }" class="custom_router_sub_link"
                            v-if="can(['supplier-payments.create'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.supplierPayment') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_supplier_payments_list' }" class="custom_router_sub_link"
                            v-if="can(['supplier-payments.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.supplierPaymentList') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_fund_transfer_add' }" class="custom_router_sub_link"
                            v-if="can(['fund-transfers.create'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.internalTransfer') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_fund_transfers_list' }" class="custom_router_sub_link"
                            v-if="can(['fund-transfers.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.internalTransferList') }}
                            </span>
                        </router-link>
                    </div>
                </v-list-group>

                <!-- Cash Withdraw -->
                <v-list-group value="accounts-cash-withdraw"
                    v-if="canAny(['cash-withdraws.view', 'cash-withdraws.create', 'cash-withdraws.report'])">
                    <template v-slot:activator="{ props }">
                        <v-list-item v-bind="props">
                            <div class="custom_dropdown_router_link custom_mb_10 ml-3">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                </span>
                                {{ $t('nav.cashWithdraw') }}
                            </div>
                        </v-list-item>
                    </template>
                    <div>
                        <router-link :to="{ name: 'admin_cash_withdraw_add' }" class="custom_router_sub_link"
                            v-if="can(['cash-withdraws.create'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.cashWithdraw') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_cash_withdraws_list' }" class="custom_router_sub_link"
                            v-if="can(['cash-withdraws.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.cashWithdrawList') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_cash_withdraw_report' }" class="custom_router_sub_link"
                            v-if="can(['cash-withdraws.report'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.cashWithdrawReport') }}
                            </span>
                        </router-link>
                    </div>
                </v-list-group>

                <!-- Sales -->
                <v-list-group value="accounts-sales"
                    v-if="canAny(['customers.view', 'work-orders.view', 'products.view', 'sales.create', 'sales.view', 'account-reports.view'])">
                    <template v-slot:activator="{ props }">
                        <v-list-item v-bind="props">
                            <div class="custom_dropdown_router_link custom_mb_10 ml-3">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-money-bill"></i>
                                </span>
                                {{ $t('nav.sales') }}
                            </div>
                        </v-list-item>
                    </template>
                    <div>
                        <router-link :to="{ name: 'admin_sales_dashboard' }" class="custom_router_sub_link"
                            v-if="can(['account-reports.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.salesDashboard') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_customers_list' }" class="custom_router_sub_link"
                            v-if="can(['customers.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.customers') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_work_orders_list' }" class="custom_router_sub_link"
                            v-if="can(['work-orders.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.workOrder') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_products_list' }" class="custom_router_sub_link"
                            v-if="can(['products.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.products') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_sale_add' }" class="custom_router_sub_link"
                            v-if="can(['sales.create'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.newSales') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_sales_list' }" class="custom_router_sub_link"
                            v-if="can(['sales.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.searchSales') }}
                            </span>
                        </router-link>
                    </div>
                </v-list-group>

                <!-- Purchase -->
                <v-list-group value="accounts-purchase" v-if="canAny(['purchases.create', 'purchases.view'])">
                    <template v-slot:activator="{ props }">
                        <v-list-item v-bind="props">
                            <div class="custom_dropdown_router_link custom_mb_10 ml-3">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-cart-shopping"></i>
                                </span>
                                {{ $t('nav.purchase') }}
                            </div>
                        </v-list-item>
                    </template>
                    <div>
                        <router-link :to="{ name: 'admin_purchase_add' }" class="custom_router_sub_link"
                            v-if="can(['purchases.create'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.newPurchase') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_purchases_list' }" class="custom_router_sub_link"
                            v-if="can(['purchases.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.purchaseList') }}
                            </span>
                        </router-link>
                    </div>
                </v-list-group>

                <!-- Daily Expense -->
                <v-list-group value="accounts-daily-expense"
                    v-if="canAny(['income-expenses.create', 'income-expenses.view'])">
                    <template v-slot:activator="{ props }">
                        <v-list-item v-bind="props">
                            <div class="custom_dropdown_router_link custom_mb_10 ml-3">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-receipt"></i>
                                </span>
                                {{ $t('nav.dailyExpense') }}
                            </div>
                        </v-list-item>
                    </template>
                    <div>
                        <router-link :to="{ name: 'admin_income_expense_add' }" class="custom_router_sub_link"
                            v-if="can(['income-expenses.create'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.addNewExpense') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_income_expenses_list' }" class="custom_router_sub_link"
                            v-if="can(['income-expenses.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.searchExpense') }}
                            </span>
                        </router-link>
                    </div>
                </v-list-group>

                <!-- Suppliers -->
                <v-list-group value="accounts-suppliers" v-if="canAny(['suppliers.view', 'suppliers.create'])">
                    <template v-slot:activator="{ props }">
                        <v-list-item v-bind="props">
                            <div class="custom_dropdown_router_link custom_mb_10 ml-3">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-truck-field"></i>
                                </span>
                                {{ $t('nav.suppliers') }}
                            </div>
                        </v-list-item>
                    </template>
                    <div>
                        <router-link :to="{ name: 'admin_suppliers_list' }" class="custom_router_sub_link"
                            v-if="can(['suppliers.view'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.list') }}
                            </span>
                        </router-link>
                        <router-link :to="{ name: 'admin_supplier_add' }" class="custom_router_sub_link"
                            v-if="can(['suppliers.create'])">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t('nav.add') }}
                            </span>
                        </router-link>
                    </div>
                </v-list-group>
                <!-- Reports -->
                <v-list-group value="accounts-reports" v-if="can(['account-reports.view'])">
                    <template v-slot:activator="{ props }">
                        <v-list-item v-bind="props">
                            <div class="custom_dropdown_router_link custom_mb_10 ml-3">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-chart-line"></i>
                                </span>
                                {{ $t('nav.reports') }}
                            </div>
                        </v-list-item>
                    </template>
                    <div>
                        <!-- Vue Router ignores query when matching, so active state is set per report key -->
                        <router-link v-for="item in accountReportLinks" :key="item.report"
                            :to="{ name: 'admin_account_reports', query: { report: item.report } }"
                            class="custom_router_sub_link" active-class="" exact-active-class=""
                            :class="{ 'router-link-active router-link-exact-active': isAccountReportActive(item.report) }">
                            <span class="ml-5">
                                <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                                {{ $t(item.label) }}
                            </span>
                        </router-link>
                    </div>
                </v-list-group>
            </v-list-group>
            <!-- Accounts Menu END -->

            <!-- HR Menu START -->
            <v-list-group value="hr" v-if="canAny([
                'employees.view', 'employees.create', 'payroll.view', 'departments.view', 'designations.view',
            ])">
                <template v-slot:activator="{ props }">
                    <v-list-item v-bind="props">
                        <div class="custom_dropdown_router_link custom_mb_10">
                            <span class="sidebar-menu-icon">
                                <i class="fa-solid fa-people-group"></i>
                            </span>
                            {{ $t('nav.hr') }}
                        </div>
                    </v-list-item>
                </template>
                <div>
                    <router-link :to="{ name: 'admin_hr_dashboard' }" class="custom_router_sub_link"
                        v-if="canAny(['employees.view', 'payroll.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.hrDashboard') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_departments' }" class="custom_router_sub_link"
                        v-if="can(['departments.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.departments') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_designations' }" class="custom_router_sub_link"
                        v-if="can(['designations.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.designations') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_employees_list' }" class="custom_router_sub_link"
                        v-if="can(['employees.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.employees') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_employee_add' }" class="custom_router_sub_link"
                        v-if="can(['employees.create'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.addEmployee') }}
                        </span>
                    </router-link>
                </div>
            </v-list-group>
            <!-- HR Menu END -->



            <!-- Payroll Menu START -->
            <v-list-group value="payroll" v-if="canAny([
                'employee-works.view', 'employee-works.create', 'employee-works.update',
                'employee-advances.view', 'payroll.view', 'payroll.generate', 'hr-reports.view',
                'attendance.view', 'attendance.create', 'attendance.update', 'attendance.delete',
                'attendance.process', 'attendance.check_in', 'attendance.check_out'
            ])">
                <template v-slot:activator="{ props }">
                    <v-list-item v-bind="props">
                        <div class="custom_dropdown_router_link custom_mb_10">
                            <span class="sidebar-menu-icon">
                                <i class="fa-solid fa-money-check-dollar"></i>
                            </span>
                            {{ $t('nav.payroll') }}
                        </div>
                    </v-list-item>
                </template>
                <div>
                    <router-link :to="{ name: 'admin_hr_works_entry' }" class="custom_router_sub_link"
                        v-if="canAny(['employee-works.create', 'employee-works.update'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.monthlyWorkEntry') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_works_list' }" class="custom_router_sub_link"
                        v-if="can(['employee-works.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.workHistory') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_advances' }" class="custom_router_sub_link"
                        v-if="can(['employee-advances.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.advanceSalary') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_payroll_generate' }" class="custom_router_sub_link"
                        v-if="can(['payroll.generate'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.generateSalary') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_salary_sheet' }" class="custom_router_sub_link"
                        v-if="can(['payroll.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.salarySheet') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_reports' }" class="custom_router_sub_link"
                        v-if="can(['hr-reports.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.reports') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_hr_attendance' }" class="custom_router_sub_link"
                        v-if="can(['attendance.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.attendance') }}
                        </span>
                    </router-link>
                </div>
            </v-list-group>
            <!-- Payroll Menu END -->
            <!-- Quotation Start -->

            <v-list-group value="quotation" v-if="canAny([
                'quotation.view', 'quotation.create', 'quotation.update','quotation.delete'
            ])">
                <template v-slot:activator="{ props }">
                    <v-list-item v-bind="props">
                        <div class="custom_dropdown_router_link custom_mb_10">
                            <span class="sidebar-menu-icon">
                                <i class="fa-solid fa-money-check-dollar"></i>
                            </span>
                            {{ $t('nav.quotation') }}
                        </div>
                    </v-list-item>
                </template>
                <div>
                    <router-link :to="{ name: 'admin_quotation' }" class="custom_router_sub_link"
                        v-if="can(['quotation.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.quotationCreate') }}
                        </span>
                    </router-link> 
                    <!-- <router-link :to="{ name: 'admin_quotation' }" class="custom_router_sub_link"
                        v-if="can(['quotation.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.quotationList') }}
                        </span>
                    </router-link> -->

                </div>
            </v-list-group>
            <!-- Quotation Menu END -->

            <!-- Asset Menu START -->
            <v-list-group value="asset" v-if="canAny(assetMenuPermissions)">
                <template v-slot:activator="{ props }">
                    <v-list-item v-bind="props">
                        <div class="custom_dropdown_router_link custom_mb_10">
                            <span class="sidebar-menu-icon">
                                <i class="fa-solid fa-boxes-stacked"></i>
                            </span>
                            {{ $t('nav.asset') }}
                        </div>
                    </v-list-item>
                </template>
                <div>
                    <router-link :to="{ name: 'admin_asset_item_categories' }" class="custom_router_sub_link"
                        v-if="can(['item-categories.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.itemCategory') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_asset_item_sub_categories' }" class="custom_router_sub_link"
                        v-if="can(['item-sub-categories.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.itemSubCategory') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_asset_item_names' }" class="custom_router_sub_link"
                        v-if="can(['item-names.view'])">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.itemName') }}
                        </span>
                    </router-link>
                    <router-link v-for="link in visibleAssetMenuLinks" :key="link.name" :to="{ name: link.name }"
                        class="custom_router_sub_link">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t(link.title) }}
                        </span>
                    </router-link>
                </div>
            </v-list-group>
            <!-- Asset Menu END -->

            <!-- Settings Menu START -->
            <v-list-group value="settings" v-if="can(['settings.update'])">
                <template v-slot:activator="{ props }">
                    <v-list-item v-bind="props">
                        <div class="custom_dropdown_router_link custom_mb_10">
                            <span class="sidebar-menu-icon">
                                <i class="fa-solid fa-gear"></i>
                            </span>
                            {{ $t('nav.settings') ?? 'Settings' }}
                        </div>
                    </v-list-item>
                </template>
                <div>
                    <router-link :to="{ name: 'admin_settings' }" class="custom_router_sub_link">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.defaultSettings') }}
                        </span>
                    </router-link>
                    <router-link :to="{ name: 'admin_other_settings' }" class="custom_router_sub_link">
                        <span class="ml-5">
                            <span class="dot_list"><i class="fa-solid fa-circle"></i></span>
                            {{ $t('nav.otherSettings') }}
                        </span>
                    </router-link>
                </div>
            </v-list-group>
            <!-- Settings Menu END -->


            <v-list-item class="">
                <button type="button" @click="logoutAccount" class="custom_router_link">
                    <span class="sidebar-menu-icon">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </span>
                    {{ $t('nav.logout') }}
                </button>
            </v-list-item>


            <!-- menu end -->
        </v-list>
        <!-- sidebar body -->
    </v-navigation-drawer>

    <!-- =========================================== header part =========================================== -->
    <v-app-bar>
        <div class="header_toggle_icon">
            <i class="fa-solid fa-bars" @click="toggleDrawer"></i>
        </div>

        <div class="header_right_side_wrapper">

            <div class="custom_header_top_language_content">
                <LanguageSwitcher />
            </div>

            <div class="custom_header_top_company_content">

                <v-menu>
                    <template v-slot:activator="{ props }">
                        <div class="app-bar-menu-icon">
                            <span v-bind="props">
                                <div class="d-flex justify-center">

                                    <div class="mt-2 mr-2">
                                        {{ auth?.user?.name }}
                                    </div>


                                    <img :src="auth?.user?.image_url || userPlaceholder"
                                        :data-placeholder="userPlaceholder" alt="Profile" />

                                </div>
                            </span>
                        </div>
                    </template>

                    <div class="menu-list">
                        <ul>
                            <li>
                                <router-link :to="{ name: 'admin_profile' }">{{ $t('nav.profile') }}</router-link>
                            </li>
                            <li>
                                <button type="button" @click="logoutAccount">{{ $t('nav.logout') }}</button>
                            </li>
                        </ul>
                    </div>
                </v-menu>
            </div>
        </div>
    </v-app-bar>
    <!-- =========================================== header part =========================================== -->


</template>

<script setup>
import { usePermission } from '@/composables/usePermission';
import { setToast } from "@/helpers/toast";
import { useAuthStore } from '@/stores/auth';
import { useSettingStore } from '@/stores/settings';
import { logoPlaceholder, userPlaceholder } from '@/helpers/imagePlaceholder';
import { useRoute, useRouter } from 'vue-router';
import LanguageSwitcher from '@/components/common/LanguageSwitcher.vue';
import { t } from '@/i18n';
const route = useRoute();
const { can } = usePermission()
const canAny = (perms) => perms.some((p) => can([p]))

// Asset menu entries after the setup screens (categories, sub categories, items).
const assetMenuLinks = [
    { name: 'admin_asset_units', title: 'Units', permission: 'inventory-units.view' },
    // { name: 'admin_asset_warehouses', title: 'Warehouses', permission: 'warehouses.view' },
    // { name: 'admin_asset_material_requests', title: 'Material Requests', permission: 'material-requests.view' },
    // { name: 'admin_asset_purchase_orders', title: 'Purchase Orders', permission: 'purchase-orders.view' },
    // { name: 'admin_asset_transfers', title: 'Store Transfers', permission: 'inventory-transfers.view' },
    // { name: 'admin_asset_stocks', title: 'Inventory Stock', permission: 'inventory-stocks.view' },
    // { name: 'admin_asset_register', title: 'Asset Register', permission: 'assets.view' },
    // { name: 'admin_asset_employee_issues', title: 'Employee Issues', permission: 'employee-inventory.view' },
    // { name: 'admin_asset_disposals', title: 'Disposals', permission: 'inventory-disposals.view' },
]
const visibleAssetMenuLinks = computed(() => assetMenuLinks.filter((link) => can([link.permission])))
const assetMenuPermissions = ['item-categories.view', 'item-sub-categories.view', 'item-names.view', ...assetMenuLinks.map((link) => link.permission)]

const accountReportLinks = [
    { report: 'general_ledger', label: 'nav.generalLedgerReport' },
    { report: 'trial_balance', label: 'nav.trialBalance' },
    { report: 'ledger_balances', label: 'nav.ledgerBalances' },
    { report: 'profit_loss', label: 'nav.profitLoss' },
    { report: 'balance_sheet', label: 'nav.balanceSheet' },
    { report: 'balance_sheet_details', label: 'nav.balanceSheetDetails' },
    { report: 'bank_reconciliation', label: 'nav.bankReconciliation' },
    { report: 'work_order_collections', label: 'nav.workOrderCollections' },
    { report: 'work_order_profitability', label: 'nav.workOrderProfitability' },
    { report: 'work_order_details', label: 'nav.workOrderDetails' },
    { report: 'customer_collections', label: 'nav.customerCollections' },
    { report: 'customer_payments', label: 'nav.customerPaymentHistory' },
    { report: 'supplier_statement', label: 'nav.supplierTransactionHistory' },
    { report: 'purchase_register', label: 'nav.purchaseReportInvoiceWise' },
    { report: 'purchase_items', label: 'nav.purchaseReportProductDetails' },
    { report: 'supplier_payments', label: 'nav.supplierPaymentHistory' },
    { report: 'supplier_balances', label: 'nav.supplierBalances' },
    { report: 'cash_transactions', label: 'nav.otherReports' },
]

// Missing ?report opens general_ledger; reports without their own link belong under "Other Reports"
const isAccountReportActive = (report) => {
    if (route.name !== 'admin_account_reports') return false
    const current = route.query.report || 'general_ledger'
    const hasOwnLink = accountReportLinks.some((l) => l.report === current)
    return hasOwnLink ? current === report : report === 'cash_transactions'
}

// drawer state — remember the user's choice across refreshes/navigation;
// default open on desktop and closed on mobile widths.
const SIDEBAR_STORAGE_KEY = 'sidebar_open'
const hiddenRoutes = ['admin_prescription', 'admin_profile']
const storedSidebarState = localStorage.getItem(SIDEBAR_STORAGE_KEY)
const drawer = ref(
    storedSidebarState !== null
        ? storedSidebarState === 'true'
        : window.matchMedia('(min-width: 1280px)').matches
)
const drawerBeforeHiddenRoute = ref(null)
const isHiddenRoute = computed(() => hiddenRoutes.includes(route.name))
const { static_image_path } = usePaths();

const auth = useAuthStore()
const router = useRouter()
const settings = useSettingStore()

onMounted(() => {
    if (!settings.companyLoaded) {
        settings.fetchCompany()
    }
})

const logoutAccount = async () => {
    try {
        await auth.logout()
        setToast('success', t('auth.logoutSuccess'))
        router.push({ name: 'admin_login' })
    } catch (err) {
        setToast('error', err)
        console.log(err);
    }
}

watch(drawer, (open) => {
    if (!isHiddenRoute.value && open !== null) {
        localStorage.setItem(SIDEBAR_STORAGE_KEY, String(!!open))
    }
})

watch(
    () => route.name,
    (newRoute) => {
        if (hiddenRoutes.includes(newRoute)) {
            if (drawerBeforeHiddenRoute.value === null) {
                drawerBeforeHiddenRoute.value = drawer.value
            }
            drawer.value = false
        } else if (drawerBeforeHiddenRoute.value !== null) {
            drawer.value = drawerBeforeHiddenRoute.value
            drawerBeforeHiddenRoute.value = null
        }
    },
    { immediate: true }
);


const toggleDrawer = () => {
    drawer.value = !drawer.value;
};

</script>

<style scoped>
.header_right_side_wrapper {
    display: flex;
    align-items: center;
}

.custom_header_top_language_content {
    padding-right: 15px;
}

.custom_header_top_company_content {
    border-left: 1px solid #dddddd;
    text-align: center;
    padding-left: 15px;
}

p.custom-divider {
    color: #fff;
    border-bottom: 1px solid;
    margin: 7px 0;
    padding: 7px 0 7px 10px;
}

a.router-link-active.router-link-exact-active {
    background: #000;
}
</style>
