<template lang="html">
    <Breadcrumb title="Account Reports" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">
            <v-card style="padding: 15px; margin-top: 15px;">
                <div class="row align-items-end g-2">
                    <div class="col-md-3">
                        <label>{{ $t('Report:') }}</label>
                        <select class="form-select" v-model="reportKey">
                            <option v-for="(item, key) in reports" :key="key" :value="key">{{ $t(item.title) }}</option>
                        </select>
                    </div>
                    <div class="col-md-2" v-if="has('period')">
                        <label>{{ $t('Period:') }}</label>
                        <select class="form-select" v-model="filters.period">
                            <option value="monthly">{{ $t('Monthly') }}</option>
                            <option value="yearly">{{ $t('Yearly') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2" v-if="has('reportType')">
                        <label>{{ $t('Type:') }}</label>
                        <select class="form-select" v-model="filters.report_type">
                            <option value="as_of_date">{{ $t('As of date') }}</option>
                            <option value="as_of_period">{{ $t('For the period') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2" v-if="has('accountType')">
                        <label>{{ $t('Account Type:') }}</label>
                        <select class="form-select" v-model="filters.account_type_id">
                            <option value="">{{ $t('All Types') }}</option>
                            <option v-for="type in ACCOUNT_TYPES" :key="type.id" :value="type.id">{{ $t(type.name) }}</option>
                        </select>
                    </div>
                    <div class="col-md-2" v-if="has('fromDate')">
                        <label>{{ $t('From Date:') }}</label>
                        <input type="date" class="form-control" v-model="filters.from_date" />
                    </div>
                    <div class="col-md-2" v-if="has('toDate')">
                        <label>{{ $t(report.toDateLabel || (has('fromDate') ? 'To Date:' : 'As of Date:')) }}</label>
                        <input type="date" class="form-control" v-model="filters.to_date" />
                    </div>
                    <div class="col-md-3" v-if="has('account')">
                        <label>{{ $t(report.accountLabel || 'Account:') }}</label>
                        <select class="form-select" v-model="filters.account_id">
                            <option value="">{{ $t('Select an account') }}</option>
                            <option v-for="account in accountOptions" :key="account.id" :value="account.id">
                                {{ account.account_number }} - {{ account.name }}
                            </option>
                        </select>
                    </div>
                    <div class="col-md-2" v-if="has('statementBalance')">
                        <label>{{ $t('Statement Balance:') }}</label>
                        <input type="number" step="0.01" class="form-control" v-model="filters.statement_balance" />
                    </div>
                    <template v-if="has('stock')">
                        <div class="col-md-2">
                            <label>{{ $t('Opening Stock:') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" v-model="filters.opening_stock"
                                placeholder="0.00" />
                        </div>
                        <div class="col-md-2">
                            <label>{{ $t('Closing Stock:') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" v-model="filters.closing_stock"
                                placeholder="0.00" :title="$t('Value of unsold stock at the end of the period')" />
                        </div>
                    </template>
                    <div class="col-md-4" v-if="has('accounts')">
                        <label>{{ $t(report.accountsLabel || 'Accounts:') }}</label>
                        <v-autocomplete v-model="filters.account_ids" :items="accounts" :item-title="accountTitle"
                            item-value="id" multiple chips closable-chips density="compact" variant="outlined"
                            hide-details :placeholder="$t('All Accounts')" />
                    </div>
                    <div class="w-100" v-if="has('suppliers') && has('workOrder')"></div>
                    <div :class="has('product') ? 'col-md-3' : 'col-md-4'" v-if="has('suppliers')">
                        <label>{{ $t('Suppliers:') }}</label>
                        <v-autocomplete v-model="filters.supplier_ids" :items="suppliers" item-title="name"
                            item-value="id" multiple chips closable-chips density="compact" variant="outlined"
                            hide-details :placeholder="$t('All Suppliers')" />
                    </div>
                    <div class="col-md-4" v-if="has('customers')">
                        <label>{{ $t('Customers:') }}</label>
                        <v-autocomplete v-model="filters.customer_ids" :items="customers" item-title="name"
                            item-value="id" multiple chips closable-chips density="compact" variant="outlined"
                            hide-details :placeholder="$t('All Customers')" />
                    </div>
                    <div class="col-md-3" v-if="has('customer')">
                        <label>{{ $t('Customer:') }}</label>
                        <select class="form-select" v-model="filters.customer_id">
                            <option value="">{{ $t('All Customers') }}</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                {{ customer.name }}
                            </option>
                        </select>
                    </div>
                    <div :class="has('product') ? 'col-md-3' : (has('suppliers') ? 'col-md-4' : 'col-md-3')" v-if="has('workOrder')">
                        <label>{{ $t('Work Order:') }}</label>
                        <select class="form-select" v-model="filters.work_order_id">
                            <option value="">
                                {{ $t((report.required || []).includes('work_order_id') ? 'Select a work order' : 'All Work Orders') }}
                            </option>
                            <option v-for="workOrder in workOrders" :key="workOrder.id" :value="workOrder.id">
                                {{ workOrder.work_order_no }} - {{ workOrder.work_title }}
                            </option>
                        </select>
                    </div>
                    <div class="col-md-3" v-if="has('product')">
                        <label>{{ $t('Product:') }}</label>
                        <select class="form-select" v-model="filters.product_id">
                            <option value="">{{ $t('All Products') }}</option>
                            <option value="custom">{{ $t('Custom Items') }}</option>
                            <option v-for="product in products" :key="product.id" :value="product.id">
                                {{ product.name }}
                            </option>
                        </select>
                    </div>
                    <div class="col-md-2" v-if="has('workOrderStatus')">
                        <label>{{ $t('Status:') }}</label>
                        <select class="form-select" v-model="filters.status">
                            <option value="">{{ $t('All') }}</option>
                            <option v-for="status in WORK_ORDER_STATUSES" :key="status" :value="status">{{ $t(status) }}</option>
                        </select>
                    </div>
                    <div class="col-md-auto d-flex gap-2">
                        <v-btn class="text-none text-white" color="blue-darken-3" rounded="0" variant="flat"
                            :loading="loading" @click="run">
                            {{ $t('Show') }}
                        </v-btn>
                        <v-btn class="text-none" color="grey-lighten-3" rounded="0" variant="flat"
                            :disabled="!rows.length" @click="print">
                            <i class="fa-solid fa-print me-1"></i> {{ $t('Print') }}
                        </v-btn>
                    </div>
                </div>
            </v-card>

            <v-card style="padding: 5px; margin-top: 15px;">
                <div v-if="note" class="px-3 pt-2 fw-bold" :class="note.class">{{ $t(note.text, note.params) }}</div>
                <div class="table-responsive">
                    <v-table class="custom-bordered" density="compact">
                        <thead>
                            <tr>
                                <th v-for="column in columns" :key="column.key"
                                    :class="column.align === 'right' ? 'text-right' : 'text-left'">
                                    {{ $t(column.label) }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td :colspan="columns.length" class="text-center py-4">
                                    <v-progress-linear indeterminate color="primary"></v-progress-linear>
                                </td>
                            </tr>
                            <tr v-else-if="!rows.length">
                                <td :colspan="columns.length" class="text-center py-4">
                                    {{ message ? $t(message) : $t('No records found.') }}
                                </td>
                            </tr>
                            <tr v-else v-for="(row, index) in rows" :key="index" :class="{ 'fw-bold': row.__emphasis }">
                                <td v-for="column in columns" :key="column.key"
                                    :class="column.align === 'right' ? 'text-right' : column.toggle ? 'text-center' : 'text-left'">
                                    <input v-if="column.toggle && !row.__label" type="checkbox" class="form-check-input"
                                        :checked="!!row[column.key]" :disabled="!column.toggle.enabled() || toggling"
                                        @change="column.toggle.onChange(row, $event.target)" />
                                    <template v-else>{{ cell(column, row) }}</template>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot v-if="rows.length && totalRow">
                            <tr class="fw-bold">
                                <td v-for="column in columns" :key="column.key"
                                    :class="column.align === 'right' ? 'text-right' : 'text-left'">
                                    {{ cell(column, totalRow) }}
                                </td>
                            </tr>
                        </tfoot>
                    </v-table>
                </div>
            </v-card>
        </div>
    </div>
</template>

<script setup>
import axios from 'axios';
import { useRoute, useRouter } from 'vue-router';
import Breadcrumb from '@/components/common/Breadcrumb.vue';
import { useFetch } from '@/composables/useFetch';
import { usePrintable } from '@/composables/usePrintable';
import { money } from '@/views/hr/helpers';
import { toast } from 'vue3-toastify';
import { usePermission } from '@/composables/usePermission';
import { t } from '@/i18n';

const { printTable } = usePrintable()
const { can } = usePermission()
const route = useRoute()
const router = useRouter()

const BASE = '/api/accounting/reports'
const ASSET = 1
const WORK_ORDER_STATUSES = ['Pending', 'In Progress', 'Completed', 'Cancelled']
// Signature lines printed under financial statements.
const STATEMENT_SIGNATURES = ['Prepared by', 'Checked by', 'Approved by']
// Account type ids as seeded by the backend (account_types table).
const ACCOUNT_TYPES = [
    { id: 1, name: 'Asset' },
    { id: 2, name: 'Liability' },
    { id: 3, name: "Owner's Equity" },
    { id: 4, name: 'Revenue' },
    { id: 5, name: 'Expense' },
]

// Cells hold English phrases (row labels, types) that are translated on display.
const text = (value) => (value ? t(value) : '')
const amount = (value) => (value === '' || value === null || value === undefined ? '' : money(value))
const drCr = (balance, side) => (balance === '' || balance === undefined ? '' : `${money(balance)} ${side ?? ''}`.trim())

const column = (key, label, extra = {}) => ({ key, label, ...extra })
const moneyColumn = (key, label) => column(key, label, { align: 'right', format: amount })

// A labelled summary line (opening/closing balances, P&L and balance sheet figures).
const labelRow = (labelKey, label, values = {}) => ({ [labelKey]: label, __label: true, __emphasis: true, ...values })

// Each report: its endpoint, filters, columns and how to read rows, totals and notes from the response.
const reports = {
    general_ledger: {
        title: 'General Ledger Report',
        endpoint: `${BASE}/general-ledger`,
        filters: ['account', 'fromDate', 'toDate'],
        required: ['account_id', 'from_date', 'to_date'],
        columns: () => [
            column('date', 'Date'),
            column('tr_no', 'Voucher No'),
            column('general_particular', 'Particulars'),
            column('particular', 'Details'),
            moneyColumn('debit', 'Debit'),
            moneyColumn('credit', 'Credit'),
            column('balance', 'Balance', { align: 'right', format: (value, row) => drCr(value, row.balance_type) }),
        ],
        rows: (data) => [
            labelRow('general_particular', 'Opening Balance', { balance: data.opening_balance, balance_type: data.opening_balance_type }),
            ...data.transactions,
        ],
        totals: (data) => labelRow('general_particular', 'Closing Balance', {
            debit: data.total_debit,
            credit: data.total_credit,
            balance: data.closing_balance,
            balance_type: data.closing_balance_type,
        }),
        note: (data) => ({ text: '{number} - {name}', params: { number: data.account.account_number ?? '', name: data.account.name } }),
    },
    bank_reconciliation: {
        title: 'Bank Reconciliation',
        endpoint: `${BASE}/bank-reconciliation`,
        filters: ['account', 'fromDate', 'toDate', 'statementBalance'],
        required: ['account_id', 'to_date'],
        missingMessage: 'Select a cash/bank account and the statement date.',
        accountLabel: 'Bank Account:',
        accountTypeId: ASSET,
        toDateLabel: 'Statement Date:',
        columns: () => [
            column('is_cleared', 'Cleared', {
                format: (value) => (value ? '✓' : ''),
                toggle: { enabled: () => can(['account-reports.reconcile']), onChange: toggleCleared },
            }),
            column('date', 'Date'),
            column('tr_no', 'Voucher No'),
            column('particular', 'Details'),
            moneyColumn('debit', 'Deposit'),
            moneyColumn('credit', 'Payment'),
            column('cleared_date', 'Cleared Date'),
            moneyColumn('summary', 'Amount'),
        ],
        rows: (data) => [
            ...data.transactions,
            labelRow('particular', 'Balance as per Books', { summary: data.book_balance }),
            labelRow('particular', 'Less: Deposits not yet cleared', { summary: data.outstanding_deposits }),
            labelRow('particular', 'Add: Payments not yet cleared', { summary: data.outstanding_payments }),
            labelRow('particular', 'Expected Balance as per Bank', { summary: data.adjusted_balance }),
            ...(data.statement_balance === null ? [] : [
                labelRow('particular', 'Balance as per Bank Statement', { summary: data.statement_balance }),
                labelRow('particular', 'Difference', { summary: data.difference }),
            ]),
        ],
        note: (data) => data.is_reconciled === null
            ? { text: '{number} - {name}', params: { number: data.account.account_number ?? '', name: data.account.name } }
            : data.is_reconciled
                ? { text: 'The account is reconciled with the bank statement.', class: 'text-success' }
                : { text: 'Not reconciled: difference of {amount}.', params: { amount: money(data.difference) }, class: 'text-danger' },
    },
    trial_balance: {
        title: 'Trial Balance',
        endpoint: `${BASE}/trial-balance`,
        filters: ['reportType', 'fromDate', 'toDate'],
        required: ['from_date', 'to_date'],
        columns: () => filters.report_type === 'as_of_period'
            ? [
                column('account_no', 'Account No'),
                column('account_name', 'Account Name'),
                moneyColumn('opening_debit', 'Opening Debit'),
                moneyColumn('opening_credit', 'Opening Credit'),
                moneyColumn('debit', 'Period Debit'),
                moneyColumn('credit', 'Period Credit'),
                moneyColumn('closing_debit', 'Closing Debit'),
                moneyColumn('closing_credit', 'Closing Credit'),
            ]
            : [
                column('account_no', 'Account No'),
                column('account_name', 'Account Name'),
                moneyColumn('debit', 'Debit'),
                moneyColumn('credit', 'Credit'),
            ],
        rows: (data) => data.accounts,
        totals: (data) => labelRow('account_name', 'Total', { debit: data.total_debit, credit: data.total_credit }),
    },
    ledger_balances: {
        title: 'Ledger Account Balances',
        endpoint: `${BASE}/ledger-balances`,
        filters: ['accountType', 'toDate'],
        columns: () => [
            column('account_no', 'Account No'),
            column('account_name', 'Account Name'),
            column('account_type', 'Account Type', { format: text }),
            column('parent_name', 'Group'),
            moneyColumn('debit', 'Debit'),
            moneyColumn('credit', 'Credit'),
        ],
        rows: (data) => data.accounts,
        totals: (data) => labelRow('account_name', 'Total', { debit: data.total_debit, credit: data.total_credit }),
        note: (data) => ({ text: 'Accounts with a balance: {count}', params: { count: data.accounts.length } }),
    },
    profit_loss: {
        title: 'Profit & Loss',
        endpoint: `${BASE}/profit-loss`,
        filters: ['fromDate', 'toDate', 'stock'],
        columns: () => [column('label', 'Particulars', { format: text }), moneyColumn('amount', 'Amount')],
        rows: (data) => [
            labelRow('label', 'Total Revenue', { amount: data.total_revenue }),
            { label: 'Opening Stock', amount: data.opening_stock },
            { label: 'Add: Purchases into Inventory', amount: data.purchases },
            { label: 'Less: Closing Stock', amount: data.closing_stock },
            labelRow('label', 'Cost of Goods Sold', { amount: data.cost_of_goods_sold }),
            labelRow('label', data.gross_profit >= 0 ? 'Gross Profit' : 'Gross Loss', { amount: Math.abs(data.gross_profit) }),
            { label: 'Total Expense', amount: data.total_expense },
        ],
        totals: (data) => labelRow('label', data.profit_or_loss > 0 ? 'Net Profit' : data.profit_or_loss < 0 ? 'Net Loss' : 'Break-Even', {
            amount: Math.abs(data.profit_or_loss),
        }),
        note: (data) => data.profit_or_loss > 0
            ? { text: 'Profit: {amount}', params: { amount: money(data.profit_or_loss) }, class: 'text-success' }
            : data.profit_or_loss < 0
                ? { text: 'Loss: {amount}', params: { amount: money(Math.abs(data.profit_or_loss)) }, class: 'text-danger' }
                : { text: 'Break-Even: No profit, no loss.' },
    },
    balance_sheet: {
        title: 'Balance Sheet',
        endpoint: `${BASE}/balance-sheet`,
        filters: ['toDate'],
        columns: () => [column('label', 'Particulars', { format: text }), moneyColumn('amount', 'Amount')],
        rows: (data) => [
            { label: 'Total Assets', amount: data.total_assets },
            { label: 'Total Liabilities', amount: data.total_liabilities },
            { label: "Owner's Equity", amount: data.owner_equity },
            { label: 'Current Period Profit/Loss', amount: data.current_period_profit },
            { label: "Total Owner's Equity", amount: data.total_equity },
        ],
        totals: (data) => labelRow('label', "Liabilities + Owner's Equity", { amount: data.total_liabilities + data.total_equity }),
        note: (data) => balancedNote(data),
        signatures: STATEMENT_SIGNATURES,
    },
    balance_sheet_details: {
        title: 'Balance Sheet Details',
        endpoint: `${BASE}/balance-sheet-details`,
        filters: ['toDate'],
        columns: () => [
            column('account_no', 'Account No'),
            column('account_name', 'Particulars'),
            moneyColumn('amount', 'Amount'),
        ],
        rows: (data) => [
            ...balanceSheetSection('Assets', data.assets, [labelRow('account_name', 'Total Assets', { amount: data.total_assets })]),
            ...balanceSheetSection('Liabilities', data.liabilities, [labelRow('account_name', 'Total Liabilities', { amount: data.total_liabilities })]),
            ...balanceSheetSection("Owner's Equity", data.equity, [
                { account_name: 'Current Period Profit/Loss', amount: data.current_period_profit, __translate: true },
                labelRow('account_name', "Total Owner's Equity", { amount: data.total_equity }),
            ]),
        ],
        totals: (data) => labelRow('account_name', "Liabilities + Owner's Equity", { amount: data.total_liabilities + data.total_equity }),
        note: (data) => balancedNote(data),
        signatures: STATEMENT_SIGNATURES,
    },
    cash_transactions: {
        title: 'Cash Transaction',
        endpoint: `${BASE}/cash-transactions`,
        filters: ['accounts', 'fromDate', 'toDate'],
        columns: () => [
            column('date', 'Date'),
            column('tr_no', 'Voucher No'),
            column('ledger_name', 'Ledger Name'),
            column('particular', 'Details'),
            moneyColumn('debit', 'Debit'),
            moneyColumn('credit', 'Credit'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('ledger_name', 'Total', { debit: data.total_debit, credit: data.total_credit }),
    },
    supplier_statement: {
        title: 'Supplier Transaction History',
        endpoint: `${BASE}/supplier-statement`,
        filters: ['suppliers', 'fromDate', 'toDate'],
        columns: () => [...partyColumns('Supplier').slice(0, 4), column('notes', 'Notes'), ...partyColumns('Supplier').slice(4)],
        rows: (data) => [labelRow('party_name', 'Previous Balance', { due: data.previous_balance }), ...data.rows],
        totals: (data) => labelRow('party_name', 'Total', { amount: data.total_amount, paid: data.total_paid, due: data.total_due }),
    },
    supplier_payments: {
        title: 'Supplier Payment History',
        endpoint: `${BASE}/supplier-payments`,
        filters: ['suppliers', 'fromDate', 'toDate'],
        columns: () => paymentColumns('Supplier', 'Paid From'),
        rows: (data) => data.rows,
        totals: (data) => labelRow('party_name', 'Total', { amount: data.total_amount }),
    },
    supplier_balances: {
        title: 'Supplier Outstanding Balance',
        endpoint: `${BASE}/supplier-balances`,
        filters: [],
        columns: () => [
            column('name', 'Supplier'),
            column('contact_person', 'Contact Person'),
            column('phone', 'Phone'),
            moneyColumn('opening_balance', 'Opening Balance'),
            moneyColumn('current_balance', 'Current Balance'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('name', 'Total', {
            opening_balance: data.total_opening_balance,
            current_balance: data.total_current_balance,
        }),
    },
    customer_statement: {
        title: 'Sales Report (Customer Statement)',
        endpoint: `${BASE}/customer-statement`,
        filters: ['customers', 'fromDate', 'toDate'],
        columns: () => partyColumns('Customer'),
        rows: (data) => [labelRow('party_name', 'Previous Balance', { due: data.previous_balance }), ...data.rows],
        totals: (data) => labelRow('party_name', 'Total', { amount: data.total_amount, paid: data.total_paid, due: data.total_due }),
    },
    customer_payments: {
        title: 'Customer Payment History',
        endpoint: `${BASE}/customer-payments`,
        filters: ['customers', 'fromDate', 'toDate'],
        columns: () => paymentColumns('Customer', 'Received In'),
        rows: (data) => data.rows,
        totals: (data) => labelRow('party_name', 'Total', { amount: data.total_amount }),
    },
    sales_register: {
        title: 'Sales Report',
        endpoint: `${BASE}/sales`,
        filters: ['customer', 'fromDate', 'toDate'],
        columns: () => [
            column('issue_date', 'Issue Date'),
            column('invoice_number', 'Invoice No'),
            column('customer_name', 'Customer'),
            column('due_date', 'Due Date'),
            moneyColumn('total_amount', 'Total Amount'),
            moneyColumn('discount_amount', 'Discount'),
            moneyColumn('vat_amount', 'VAT'),
            moneyColumn('net_total', 'Net Total'),
            moneyColumn('paid_amount', 'Paid Amount'),
            moneyColumn('due_amount', 'Due Amount'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('customer_name', 'Total', data.totals),
    },
    purchase_register: {
        title: 'Purchase Report (Invoice Wise)',
        endpoint: `${BASE}/purchases`,
        filters: ['suppliers', 'workOrder', 'fromDate', 'toDate'],
        columns: () => [
            column('purchase_date', 'Purchase Date'),
            column('invoice_number', 'Invoice No'),
            column('supplier_name', 'Supplier'),
            moneyColumn('total_amount', 'Total Amount'),
            moneyColumn('discount_amount', 'Discount'),
            moneyColumn('vat_amount', 'VAT'),
            moneyColumn('net_total', 'Net Total'),
            moneyColumn('paid_amount', 'Paid Amount'),
            moneyColumn('due_amount', 'Due Amount'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('supplier_name', 'Total', data.totals),
    },
    purchase_items: {
        title: 'Purchase Report (Product Details)',
        endpoint: `${BASE}/purchase-items`,
        filters: ['suppliers', 'workOrder', 'product', 'fromDate', 'toDate'],
        columns: () => [
            column('purchase_date', 'Purchase Date'),
            column('invoice_number', 'Invoice No'),
            column('supplier_name', 'Supplier'),
            column('item_name', 'Product'),
            column('description', 'Description'),
            column('qty', 'Qty', { align: 'right' }),
            column('unit_name', 'Unit'),
            moneyColumn('unit_price', 'Rate'),
            moneyColumn('discount', 'Discount'),
            moneyColumn('vat', 'VAT'),
            moneyColumn('total_amount', 'Amount'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('supplier_name', 'Total', data.totals),
    },
    expense_details: {
        title: 'Expense Details',
        endpoint: `${BASE}/expense-details`,
        filters: ['accounts', 'fromDate', 'toDate'],
        accountsLabel: 'Credit Accounts:',
        columns: () => [
            column('purchase_date', 'Purchase Date'),
            column('invoice_number', 'Invoice No'),
            column('supplier_name', 'Supplier'),
            column('ledger_name', 'Credit Account'),
            column('debit_account_name', 'Debit Account'),
            column('purchase_type', 'Type', { format: text }),
            column('notes', 'Notes'),
            moneyColumn('vat_amount', 'VAT'),
            moneyColumn('net_total', 'Net Total'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('supplier_name', 'Total', { vat_amount: data.total_vat, net_total: data.total_net_amount }),
    },
    work_order_collections: {
        title: 'Work Order Collection & Due',
        endpoint: `${BASE}/work-order-collections`,
        filters: ['customer', 'workOrderStatus', 'fromDate', 'toDate'],
        columns: () => [
            column('issue_date', 'Issue Date'),
            column('work_order_no', 'Work Order No'),
            column('work_title', 'Work Title'),
            column('customer_name', 'Customer'),
            column('status', 'Status', { format: text }),
            moneyColumn('total_amount', 'Work Order Amount'),
            moneyColumn('retention_amount', 'Retention'),
            moneyColumn('billed_amount', 'Billed'),
            moneyColumn('collected_amount', 'Collected'),
            moneyColumn('due_amount', 'Due Amount'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('customer_name', 'Total', data.totals),
    },
    work_order_profitability: {
        title: 'Work Order Sales & Expense',
        endpoint: `${BASE}/work-order-profitability`,
        filters: ['customer', 'workOrderStatus', 'fromDate', 'toDate'],
        columns: () => [
            column('work_order_no', 'Work Order No'),
            column('work_title', 'Work Title'),
            column('customer_name', 'Customer'),
            column('status', 'Status', { format: text }),
            moneyColumn('total_amount', 'Work Order Amount'),
            moneyColumn('sales_amount', 'Sales'),
            moneyColumn('other_income_amount', 'Other Income'),
            moneyColumn('purchase_amount', 'Purchase'),
            moneyColumn('expense_amount', 'Expense'),
            moneyColumn('total_cost', 'Total Cost'),
            moneyColumn('profit_amount', 'Profit / Loss'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('customer_name', 'Total', data.totals),
    },
    work_order_details: {
        title: 'Work Order Sales & Expense Details',
        endpoint: `${BASE}/work-order-details`,
        filters: ['workOrder', 'fromDate', 'toDate'],
        required: ['work_order_id'],
        missingMessage: 'Select a work order to see its sales, purchases and expenses.',
        columns: () => [
            column('date', 'Date'),
            column('type', 'Type', { format: text }),
            column('reference', 'Reference No'),
            column('party_name', 'Customer / Supplier / Account'),
            column('description', 'Description'),
            moneyColumn('income', 'Income'),
            moneyColumn('cost', 'Cost'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('description', 'Total', { income: data.total_income, cost: data.total_cost }),
        note: (data) => data.profit_amount >= 0
            ? { text: '{number} - {title}: Profit {amount}', params: { number: data.work_order.work_order_no, title: data.work_order.work_title, amount: money(data.profit_amount) }, class: 'text-success' }
            : { text: '{number} - {title}: Loss {amount}', params: { number: data.work_order.work_order_no, title: data.work_order.work_title, amount: money(Math.abs(data.profit_amount)) }, class: 'text-danger' },
    },
    customer_collections: {
        title: 'Customer Collection & Due',
        endpoint: `${BASE}/customer-collections`,
        filters: ['period', 'customers', 'fromDate', 'toDate'],
        required: ['from_date', 'to_date'],
        columns: () => [
            column('period', filters.period === 'yearly' ? 'Year' : 'Month', { format: periodLabel }),
            column('customer_name', 'Customer'),
            moneyColumn('billed_amount', 'Billed'),
            moneyColumn('collected_amount', 'Collected'),
            moneyColumn('due_amount', 'Due at Period End'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('customer_name', 'Total', {
            billed_amount: data.total_billed,
            collected_amount: data.total_collected,
            due_amount: data.total_due,
        }),
        note: (data) => ({ text: 'Total due as of {date}: {amount}', params: { date: data.to_date, amount: money(data.total_due) } }),
    },
    sales_purchase_summary: {
        title: 'Sales & Purchase Summary',
        endpoint: `${BASE}/sales-purchase-summary`,
        filters: ['fromDate', 'toDate'],
        required: ['from_date', 'to_date'],
        columns: () => [
            column('date', 'Date'),
            column('type', 'Type', { format: text }),
            column('reference', 'Invoice No'),
            column('description', 'Description'),
            moneyColumn('debit', 'Purchase'),
            moneyColumn('credit', 'Sale'),
            moneyColumn('balance', 'Balance'),
        ],
        rows: (data) => data.rows,
        totals: (data) => labelRow('description', 'Total', { debit: data.total_purchase, credit: data.total_sales, balance: data.balance }),
    },
}

// A balance sheet section: its heading, one line per account, then its total line(s).
function balanceSheetSection(heading, accounts, totalRows) {
    return [labelRow('account_name', heading), ...accounts, ...totalRows]
}

function balancedNote(data) {
    return data.is_balanced
        ? { text: 'The balance sheet is balanced.', class: 'text-success' }
        : { text: 'The balance sheet is not balanced.', class: 'text-danger' }
}

// "2026-03" reads as "Mar 2026"; a year stays as it is.
function periodLabel(value) {
    if (!value || value.length !== 7) return value ?? ''
    const [year, month] = value.split('-').map(Number)
    return new Date(year, month - 1, 1).toLocaleString('en', { month: 'short', year: 'numeric' })
}

function partyColumns(partyLabel) {
    return [
        column('date', 'Date'),
        column('party_name', partyLabel),
        column('invoice_no', 'Invoice No'),
        column('transaction_type', 'Type', { format: text }),
        moneyColumn('amount', 'Amount'),
        moneyColumn('paid', 'Paid'),
        moneyColumn('due', 'Due'),
    ]
}

function paymentColumns(partyLabel, accountLabel) {
    return [
        column('date', 'Date'),
        column('party_name', partyLabel),
        column('invoice_no', 'Invoice No'),
        column('transaction_type', 'Type', { format: text }),
        column('payment_account', accountLabel),
        column('notes', 'Notes'),
        moneyColumn('amount', 'Amount'),
    ]
}

const firstOfMonth = () => {
    const now = new Date()
    return new Date(now.getFullYear(), now.getMonth(), 1, 12).toISOString().slice(0, 10)
}
const today = () => new Date().toISOString().slice(0, 10)

const reportKey = ref(reports[route.query.report] ? route.query.report : 'general_ledger')
const report = computed(() => reports[reportKey.value])
const columns = computed(() => report.value.columns())
const has = (filter) => report.value.filters.includes(filter)

const filters = reactive({
    report_type: 'as_of_date',
    from_date: firstOfMonth(),
    to_date: today(),
    account_id: '',
    account_ids: [],
    supplier_ids: [],
    customer_ids: [],
    customer_id: '',
    work_order_id: '',
    product_id: '',
    statement_balance: '',
    opening_stock: '',
    closing_stock: '',
    period: 'monthly',
    status: '',
    account_type_id: '',
})

const data = ref(null)
const loading = ref(false)
const message = ref('')
const toggling = ref(false)

const rows = computed(() => (data.value ? report.value.rows(data.value) : []))
const totalRow = computed(() => (data.value && report.value.totals ? report.value.totals(data.value) : null))
const note = computed(() => (data.value && report.value.note ? report.value.note(data.value) : null))

const { items: accounts, fetchData: loadAccounts } = useFetch('/api/ledger-accounts/options')
const { items: suppliers, fetchData: loadSuppliers } = useFetch('/api/suppliers/options')
const { items: customers, fetchData: loadCustomers } = useFetch('/api/customers/options')
const { items: products, fetchData: loadProducts } = useFetch('/api/products/options', { active_status: 1 })

const workOrders = ref([])
const loadWorkOrders = async () => {
    try {
        const response = await axios.get('/api/work-orders/options')
        workOrders.value = response.data.data ?? []
    } catch (e) {
        console.error(e)
    }
}

// Reports reconciling against a statement only offer accounts of their type (cash/bank assets).
const accountOptions = computed(() => (report.value.accountTypeId
    ? accounts.value.filter((account) => account.account_type_id === report.value.accountTypeId)
    : accounts.value))

const accountTitle = (account) => `${account.account_number ?? ''} - ${account.name}`

const cell = (col, row) => {
    const value = row[col.key]
    if ((row.__label || row.__translate) && col.key === Object.keys(row)[0]) return text(value)
    return col.format ? col.format(value, row) : (value ?? '')
}

// Only the filters the report uses are sent; empty dates and lists are left out.
const params = () => {
    const current = report.value
    const result = {}
    if (current.filters.includes('reportType')) result.report_type = filters.report_type
    if (current.filters.includes('fromDate') && filters.from_date) result.from_date = filters.from_date
    if (current.filters.includes('toDate') && filters.to_date) result.to_date = filters.to_date
    if (current.filters.includes('account') && filters.account_id) result.account_id = filters.account_id
    if (current.filters.includes('customer') && filters.customer_id) result.customer_id = filters.customer_id
    if (current.filters.includes('workOrder') && filters.work_order_id) result.work_order_id = filters.work_order_id
    if (current.filters.includes('product')) {
        if (filters.product_id === 'custom') result.custom_only = 1
        else if (filters.product_id) result.product_id = filters.product_id
    }
    if (current.filters.includes('period')) result.period = filters.period
    if (current.filters.includes('accountType') && filters.account_type_id) result.account_type_id = filters.account_type_id
    if (current.filters.includes('workOrderStatus') && filters.status) result.status = filters.status
    if (current.filters.includes('statementBalance') && filters.statement_balance !== '') result.statement_balance = filters.statement_balance
    if (current.filters.includes('stock')) {
        if (filters.opening_stock !== '') result.opening_stock = filters.opening_stock
        if (filters.closing_stock !== '') result.closing_stock = filters.closing_stock
    }
    for (const [filter, key] of [['accounts', 'account_ids'], ['suppliers', 'supplier_ids'], ['customers', 'customer_ids']]) {
        if (current.filters.includes(filter) && filters[key].length) result[key] = filters[key]
    }
    return result
}

const run = async () => {
    data.value = null
    message.value = ''
    const missing = (report.value.required || []).some((key) => !filters[key])
    if (missing) {
        message.value = report.value.missingMessage || (report.value.required.includes('account_id') && !filters.account_id
            ? 'Select an account to see its ledger.'
            : 'Select the date range to see this report.')
        return
    }

    loading.value = true
    try {
        const response = await axios.get(report.value.endpoint, { params: params() })
        data.value = response.data.data
    } catch (e) {
        const errors = e.response?.status === 422 ? e.response.data.data : null
        message.value = errors ? Object.values(errors).flat().join(' ') : (e.response?.data?.message || t('Failed to load the report.'))
    } finally {
        loading.value = false
    }
}

// Ticks a line off as cleared on the statement date (or unticks it), then refreshes the figures in place.
async function toggleCleared(row, checkbox) {
    const checked = checkbox.checked
    toggling.value = true
    try {
        await axios.patch(`${BASE}/bank-reconciliation/cleared`, {
            account_id: data.value.account.id,
            line_ids: [row.id],
            cleared_date: checked ? data.value.to_date : null,
        })
        const response = await axios.get(report.value.endpoint, { params: params() })
        data.value = response.data.data
    } catch (e) {
        const errors = e.response?.status === 422 ? e.response.data.data : null
        toast.error(errors ? Object.values(errors).flat().join(' ') : (e.response?.data?.message || t('common.actionFailed')))
        checkbox.checked = !checked
    } finally {
        toggling.value = false
    }
}

const print = () => {
    const subtitle = has('fromDate')
        ? [filters.from_date, has('toDate') ? filters.to_date : null].filter(Boolean).join(' - ')
        : has('toDate') && filters.to_date ? t('As of {date}', { date: filters.to_date }) : ''

    const items = totalRow.value ? [...rows.value, totalRow.value] : rows.value
    printTable({
        title: `${t(report.value.title)}${subtitle ? ` (${subtitle})` : ''}`,
        items,
        signatures: report.value.signatures,
        columns: columns.value.map((col) => ({
            ...col,
            label: t(col.label),
            format: (value, row) => cell(col, row),
        })),
    })
}

watch(reportKey, (key) => {
    router.replace({ query: { ...route.query, report: key } })
    run()
})

watch(() => route.query.report, (key) => {
    if (reports[key] && key !== reportKey.value) reportKey.value = key
})

onMounted(() => {
    loadAccounts()
    loadSuppliers()
    loadCustomers()
    loadProducts()
    loadWorkOrders()
    run()
})
</script>
