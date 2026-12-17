<template lang="html">
    <Breadcrumb title="Sales Dashboard" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">
            <v-card class="p-3 mb-3">
                <form class="row g-2 align-items-end" @submit.prevent="load">
                    <div class="col-6 col-md-3">
                        <label class="form-label mb-0 small">{{ $t('From Date:') }}</label>
                        <input type="date" class="form-control" v-model="filters.from_date" />
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label mb-0 small">{{ $t('To Date:') }}</label>
                        <input type="date" class="form-control" v-model="filters.to_date" />
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-0 small">{{ $t('Work Order Status:') }}</label>
                        <select class="form-select" v-model="filters.status">
                            <option value="">{{ $t('All statuses') }}</option>
                            <option v-for="name in statusOptions" :key="name" :value="name">{{ $t(name) }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 d-flex gap-2">
                        <v-btn type="submit" color="blue-darken-4" class="text-none" :loading="loading">
                            <i class="fa-solid fa-filter me-2"></i> {{ $t('Filter') }}
                        </v-btn>
                        <v-btn class="text-none" variant="outlined" @click="reset" :disabled="loading">
                            {{ $t('Reset') }}
                        </v-btn>
                    </div>
                </form>
                <small class="text-muted d-block mt-2">
                    {{ $t('The date range applies to work order and invoice issue dates. The status filter applies to the work order totals and status overview.') }}
                </small>
            </v-card>

            <v-progress-linear v-if="loading && !data" indeterminate color="primary"></v-progress-linear>

            <template v-if="data">
                <!-- Summary cards -->
                <div class="row g-3 mb-3">
                    <div class="col-sm-6 col-xl-3" v-for="card in cards" :key="card.label">
                        <v-card class="stat-card dashboard-clickable" role="button" tabindex="0"
                            :aria-label="$t('View details for {name}', { name: $t(card.label) })"
                            @click="openDetails(card)"
                            @keydown.enter.prevent="openDetails(card)"
                            @keydown.space.prevent="openDetails(card)">
                            <div class="stat-icon" :style="{ background: card.color }"><i :class="card.icon"></i></div>
                            <div class="min-w-0">
                                <div class="stat-label">{{ $t(card.label) }}</div>
                                <div class="stat-value">{{ money(card.amount) }}</div>
                                <div class="stat-sub">{{ card.sub }}</div>
                            </div>
                        </v-card>
                    </div>
                </div>

                <!-- Status overview -->
                <div class="row g-3 mb-3">
                    <div class="col-lg-7">
                        <v-card class="p-3 h-100">
                            <h6 class="mb-3">{{ $t('Work Order Status Overview') }}</h6>
                            <div class="row g-2">
                                <div class="col-sm-6 col-xl-4" v-for="row in data.status_overview" :key="row.status">
                                    <div class="status-tile dashboard-clickable" :style="{ borderLeftColor: statusColor(row.status) }"
                                        role="button" tabindex="0"
                                        :aria-label="$t('View details for {name}', { name: $t(row.status) })"
                                        @click="openStatusDetails(row.status)"
                                        @keydown.enter.prevent="openStatusDetails(row.status)"
                                        @keydown.space.prevent="openStatusDetails(row.status)">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-semibold">{{ $t(row.status) }}</span>
                                            <span class="badge" :style="{ background: statusColor(row.status) }">{{ row.count }}</span>
                                        </div>
                                        <div class="status-amount">{{ money(row.total_amount) }}</div>
                                        <small class="text-muted">{{ $t('Received') }}: {{ money(row.paid_amount) }}</small>
                                    </div>
                                </div>
                            </div>
                        </v-card>
                    </div>
                    <div class="col-lg-5">
                        <v-card class="p-3 h-100">
                            <h6 class="mb-3">{{ $t('Amount by Status') }}</h6>
                            <div class="chart-box"><canvas ref="statusCanvas"></canvas></div>
                        </v-card>
                    </div>
                </div>

                <!-- Sales performance and due details: each box opens its data in a modal -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4" v-for="section in sections" :key="section.id">
                        <v-card class="stat-card dashboard-clickable" role="button" tabindex="0"
                            :aria-label="$t('View details for {name}', { name: $t(section.label) })"
                            @click="openSection(section)"
                            @keydown.enter.prevent="openSection(section)"
                            @keydown.space.prevent="openSection(section)">
                            <div class="stat-icon" :style="{ background: section.color }"><i :class="section.icon"></i></div>
                            <div class="min-w-0">
                                <div class="stat-label">{{ $t(section.label) }}</div>
                                <div class="stat-value">{{ money(section.amount) }}</div>
                                <div class="stat-sub">{{ section.sub }}</div>
                            </div>
                        </v-card>
                    </div>
                </div>
            </template>
        </div>

        <v-dialog v-model="sectionOpen" :max-width="activeSection?.id === 'due' ? 1200 : 900"
            @after-enter="drawMonthlyChart" @after-leave="destroyMonthlyChart">
            <v-card v-if="activeSection && data">
                <v-card-title class="d-flex justify-content-between align-items-center">
                    <span>{{ $t(activeSection.label) }}</span>
                    <v-btn variant="text" class="text-none" @click="sectionOpen = false">{{ $t('Close') }}</v-btn>
                </v-card-title>
                <v-card-text>
                    <div class="text-muted small mb-3">{{ detailsDateRange }}</div>

                    <template v-if="activeSection.id === 'summary'">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr v-for="row in salesRows" :key="row.label" class="dashboard-clickable-row"
                                    role="button" tabindex="0"
                                    :aria-label="$t('View details for {name}', { name: $t(row.label) })"
                                    @click="openDetails(row)"
                                    @keydown.enter.prevent="openDetails(row)"
                                    @keydown.space.prevent="openDetails(row)">
                                    <td>{{ $t(row.label) }}</td>
                                    <td class="text-end fw-semibold">{{ row.value }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="mt-3 dashboard-clickable-row" role="button" tabindex="0"
                            :aria-label="$t('View details for {name}', { name: $t('Collection Rate') })"
                            @click="openDetails(collectionRateCard)"
                            @keydown.enter.prevent="openDetails(collectionRateCard)"
                            @keydown.space.prevent="openDetails(collectionRateCard)">
                            <div class="d-flex justify-content-between small">
                                <span>{{ $t('Collection Rate') }}</span>
                                <span>{{ data.sales_summary.collection_rate }}%</span>
                            </div>
                            <v-progress-linear :model-value="Math.min(data.sales_summary.collection_rate, 100)"
                                color="success" height="8" rounded></v-progress-linear>
                        </div>
                    </template>

                    <template v-else-if="activeSection.id === 'monthly'">
                        <div class="chart-box mb-3">
                            <canvas ref="monthlyCanvas"></canvas>
                        </div>
                        <div v-if="!data.monthly_sales.length" class="text-muted text-center small">
                            {{ $t('No invoices in this period.') }}
                        </div>
                        <div v-else class="table-responsive">
                            <table class="table table-sm table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ $t('Month') }}</th>
                                        <th class="text-end">{{ $t('Sales') }}</th>
                                        <th class="text-end">{{ $t('Received') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="row in data.monthly_sales" :key="row.month">
                                        <td>{{ row.month }}</td>
                                        <td class="text-end">{{ money(row.sales) }}</td>
                                        <td class="text-end">{{ money(row.received) }}</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td>{{ $t('Total') }}</td>
                                        <td class="text-end">{{ money(monthlyTotals.sales) }}</td>
                                        <td class="text-end">{{ money(monthlyTotals.received) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </template>

                    <template v-else-if="activeSection.id === 'due'">
                        <div class="d-flex justify-content-end mb-2">
                            <span class="badge bg-danger fs-6">{{ $t('Outstanding') }}: {{ money(data.outstanding_due.amount) }}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ $t('Customer') }}</th>
                                        <th>{{ $t('Work Order No') }}</th>
                                        <th>{{ $t('Work Title') }}</th>
                                        <th class="text-end">{{ $t('Total Amount') }}</th>
                                        <th class="text-end">{{ $t('Paid Amount') }}</th>
                                        <th class="text-end">{{ $t('Due Amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="row in data.due_rows" :key="row.id">
                                        <td>{{ row.customer_name }}</td>
                                        <td>{{ row.work_order_no }}</td>
                                        <td>{{ row.work_title }}</td>
                                        <td class="text-end">{{ money(row.total_amount) }}</td>
                                        <td class="text-end">{{ money(row.paid_amount) }}</td>
                                        <td class="text-end text-danger fw-semibold">{{ money(row.due_amount) }}</td>
                                    </tr>
                                    <tr v-if="!data.due_rows.length">
                                        <td colspan="6" class="text-center text-muted py-3">
                                            {{ $t('No completed work orders with an outstanding due.') }}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot v-if="data.due_rows.length">
                                    <tr class="fw-bold">
                                        <td colspan="3">{{ $t('Total') }}</td>
                                        <td class="text-end">{{ money(dueTotals.total) }}</td>
                                        <td class="text-end">{{ money(dueTotals.paid) }}</td>
                                        <td class="text-end text-danger">{{ money(dueTotals.due) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </template>
                </v-card-text>
                <v-card-actions v-if="activeSection.id !== 'summary'" class="justify-content-end">
                    <v-btn color="primary" class="text-none" :disabled="!sectionPrintRows.length" @click="printSection">
                        {{ $t('Print / Save as PDF') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-dialog v-model="detailsOpen" max-width="1200">
            <v-card>
                <v-card-title class="d-flex justify-content-between align-items-center">
                    <span>{{ detailsTitle }}</span>
                    <v-btn variant="text" class="text-none" @click="detailsOpen = false">{{ $t('Close') }}</v-btn>
                </v-card-title>
                <v-card-text>
                    <div class="text-muted small mb-3">{{ detailsDateRange }}</div>
                    <v-progress-linear v-if="detailsLoading" indeterminate color="primary" class="mb-3"></v-progress-linear>
                    <div v-else-if="detailsData && detailsRows.length" class="table-responsive">
                        <v-table density="compact">
                            <thead>
                                <tr>
                                    <th v-for="column in detailsColumns" :key="column.key" :class="{ 'text-end': column.type === 'money' }">
                                        {{ $t(column.label) }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, index) in detailsRows" :key="row.id ?? index">
                                    <td v-for="column in detailsColumns" :key="column.key" :class="{ 'text-end': column.type === 'money' }">
                                        {{ detailValue(row, column) }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="font-weight-bold">
                                    <th v-for="column in detailsColumns" :key="column.key" :class="{ 'text-end': column.type === 'money' }">
                                        {{ detailsTotalRow[column.key] ?? '' }}
                                    </th>
                                </tr>
                            </tfoot>
                        </v-table>
                    </div>
                    <div v-else-if="detailsData" class="text-center text-muted py-5">{{ $t('No records found.') }}</div>
                </v-card-text>
                <v-card-actions class="justify-content-end">
                    <v-btn color="primary" class="text-none" :disabled="!detailsRows.length" @click="printDetails">
                        {{ $t('Print / Save as PDF') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>

<script setup>
import axios from 'axios'
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { toast } from 'vue3-toastify'
import {
    ArcElement, BarController, BarElement, CategoryScale, Chart, DoughnutController, Legend, LinearScale, Tooltip,
} from 'chart.js'
import Breadcrumb from '@/components/common/Breadcrumb.vue'
import { t } from '@/i18n'
import { usePrintable } from '@/composables/usePrintable'
import { money } from '@/views/hr/helpers'

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend, LinearScale, Tooltip)

const STATUS_COLORS = {
    Pending: '#f59e0b',
    'In Progress': '#2563eb',
    Completed: '#16a34a',
    Cancelled: '#dc2626',
}
const statusColor = (status) => STATUS_COLORS[status] ?? '#6b7280'

const filters = reactive({ from_date: '', to_date: '', status: '' })
const data = ref(null)
const loading = ref(false)
const statusOptions = ref([])
const statusCanvas = ref(null)
const monthlyCanvas = ref(null)
let statusChart = null
let monthlyChart = null
const detailsOpen = ref(false)
const detailsLoading = ref(false)
const detailsCard = ref(null)
const detailsData = ref(null)
const sectionOpen = ref(false)
const activeSection = ref(null)
const { printTable } = usePrintable()

const cards = computed(() => {
    const d = data.value
    return [
        {
            id: 'work_orders', label: 'Total Work Orders', amount: d.work_orders.total_amount, icon: 'fa-solid fa-clipboard-list',
            color: '#2563eb', sub: `${d.work_orders.count} ${t('work orders')}`, status: d.status,
        },
        {
            id: 'completed', label: 'Completed Work Orders', amount: d.completed.total_amount, icon: 'fa-solid fa-circle-check',
            color: '#16a34a', sub: `${d.completed.count} ${t('completed')}`,
        },
        {
            id: 'outstanding_due', label: 'Outstanding Due', amount: d.outstanding_due.amount, icon: 'fa-solid fa-hourglass-half',
            color: '#dc2626', sub: `${d.outstanding_due.count} ${t('completed work orders unpaid')}`,
        },
        {
            id: 'sales', label: 'Total Sales', amount: d.sales_summary.total_sales, icon: 'fa-solid fa-cart-shopping',
            color: '#7c3aed', sub: `${d.sales_summary.invoice_count} ${t('invoices')}`,
        },
    ]
})

const salesRows = computed(() => {
    const s = data.value.sales_summary
    return [
        { id: 'sales', label: 'Total Sales', value: money(s.total_sales) },
        { id: 'received', label: 'Total Received', value: money(s.total_received) },
        { id: 'outstanding', label: 'Outstanding Amount', value: money(s.outstanding) },
        { id: 'sales', label: 'Invoices', value: s.invoice_count },
        { id: 'sales', label: 'Average Invoice', value: money(s.average_invoice) },
        { id: 'largest', label: 'Largest Invoice', value: money(s.largest_invoice) },
    ]
})

const collectionRateCard = { id: 'sales', label: 'Collection Rate' }

const sections = computed(() => {
    const d = data.value
    return [
        {
            id: 'summary', label: 'Overall Sales Summary', amount: d.sales_summary.total_sales, icon: 'fa-solid fa-chart-pie',
            color: '#7c3aed', sub: `${d.sales_summary.collection_rate}% ${t('collected')}`,
        },
        {
            id: 'monthly', label: 'Monthly Sales vs Received', amount: d.sales_summary.total_received, icon: 'fa-solid fa-chart-column',
            color: '#0891b2', sub: `${d.monthly_sales.length} ${t('months')}`,
        },
        {
            id: 'due', label: 'Due Details (Completed Work Orders)', amount: d.outstanding_due.amount, icon: 'fa-solid fa-file-invoice-dollar',
            color: '#dc2626', sub: `${d.outstanding_due.count} ${t('completed work orders unpaid')}`,
        },
    ]
})

const openSection = (section) => {
    activeSection.value = section
    sectionOpen.value = true
}

const monthlyTotals = computed(() => {
    const rows = data.value.monthly_sales
    const sum = (key) => rows.reduce((total, row) => total + row[key], 0)
    return { sales: sum('sales'), received: sum('received') }
})

const monthlyPrintColumns = [
    { key: 'month', label: 'Month' },
    { key: 'sales', label: 'Sales', type: 'money' },
    { key: 'received', label: 'Received', type: 'money' },
]

const duePrintColumns = [
    { key: 'customer_name', label: 'Customer' },
    { key: 'work_order_no', label: 'Work Order No' },
    { key: 'work_title', label: 'Work Title' },
    { key: 'total_amount', label: 'Total Amount', type: 'money' },
    { key: 'paid_amount', label: 'Paid Amount', type: 'money' },
    { key: 'due_amount', label: 'Due Amount', type: 'money' },
]

const sectionPrintRows = computed(() => {
    if (activeSection.value?.id === 'monthly') return data.value.monthly_sales
    if (activeSection.value?.id === 'due') return data.value.due_rows
    return []
})

const printSection = () => {
    const isMonthly = activeSection.value.id === 'monthly'
    const columns = isMonthly ? monthlyPrintColumns : duePrintColumns
    const totals = isMonthly
        ? monthlyTotals.value
        : { total_amount: dueTotals.value.total, paid_amount: dueTotals.value.paid, due_amount: dueTotals.value.due }

    printTable({
        title: t(activeSection.value.label),
        columns: columns.map((column) => ({
            label: t(column.label),
            key: column.key,
            align: column.type === 'money' ? 'right' : 'left',
            ...(column.type === 'money' ? { format: (value) => money(value) } : {}),
        })),
        items: sectionPrintRows.value,
        totalRow: Object.fromEntries(columns.map((column, index) => [
            column.key,
            column.type === 'money' ? money(totals[column.key] ?? 0) : (index === 0 ? t('Total') : ''),
        ])),
    })
}

const workOrderColumns = [
    { key: 'work_order_no', label: 'Work Order No' },
    { key: 'work_title', label: 'Work Title' },
    { key: 'customer_name', label: 'Customer' },
    { key: 'issue_date', label: 'Date' },
    { key: 'status', label: 'Status', translate: true },
    { key: 'total_amount', label: 'Total Amount', type: 'money' },
    { key: 'paid_amount', label: 'Paid Amount', type: 'money' },
    { key: 'due_amount', label: 'Due Amount', type: 'money' },
]

const invoiceColumns = [
    { key: 'invoice_number', label: 'Invoice' },
    { key: 'customer_name', label: 'Customer' },
    { key: 'issue_date', label: 'Date' },
    { key: 'net_total', label: 'Net Total', type: 'money' },
    { key: 'paid_amount', label: 'Received', type: 'money' },
    { key: 'outstanding_amount', label: 'Outstanding Amount', type: 'money' },
]

const detailsTitle = computed(() => {
    if (!detailsCard.value) return ''
    const title = t(detailsCard.value.label)
    return detailsCard.value.status ? `${title} - ${t(detailsCard.value.status)}` : title
})

const detailsDateRange = computed(() => {
    const from = data.value?.from_date || t('All dates')
    const to = data.value?.to_date || t('All dates')
    return `${t('From Date')}: ${from} | ${t('To Date')}: ${to}`
})

const detailsColumns = computed(() => (
    ['work_orders', 'completed', 'outstanding_due'].includes(detailsCard.value?.id) ? workOrderColumns : invoiceColumns
))
const detailsRows = computed(() => detailsData.value?.rows ?? [])

const detailsTotalRow = computed(() => {
    const totals = detailsData.value?.totals ?? {}
    const row = {}
    detailsColumns.value.forEach((column, index) => {
        if (column.type === 'money') {
            row[column.key] = money(totals[column.key] ?? 0)
        } else if (index === 0) {
            row[column.key] = t('Total')
        }
    })
    return row
})

const detailValue = (row, column) => {
    const value = row[column.key]
    if (column.type === 'money') return money(value)
    if (column.translate && value) return t(value)
    return value || '-'
}

// Details use the filters the dashboard was last loaded with, so the rows add up to the value clicked.
const openDetails = async (card) => {
    detailsCard.value = card
    detailsData.value = null
    detailsOpen.value = true
    detailsLoading.value = true

    const params = { card: card.id }
    if (data.value.from_date) params.from_date = data.value.from_date
    if (data.value.to_date) params.to_date = data.value.to_date
    if (card.status) params.status = card.status

    try {
        const response = await axios.get('/api/accounting/reports/sales-dashboard-details', { params })
        if (response.data.success) detailsData.value = response.data.data
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to load dashboard details.'))
    } finally {
        detailsLoading.value = false
    }
}

const openStatusDetails = (status) => openDetails({ id: 'work_orders', label: 'Work Orders', status })

const printDetails = () => {
    printTable({
        title: detailsTitle.value,
        columns: detailsColumns.value.map((column) => ({
            label: t(column.label),
            key: column.key,
            align: column.type === 'money' ? 'right' : 'left',
            ...(column.type === 'money' ? { format: (value) => money(value) } : {}),
            ...(column.translate ? { format: (value) => (value ? t(value) : '-') } : {}),
        })),
        items: detailsRows.value,
        totalRow: detailsTotalRow.value,
    })
}

const dueTotals = computed(() => {
    const rows = data.value.due_rows
    const sum = (key) => rows.reduce((total, row) => total + row[key], 0)
    return { total: sum('total_amount'), paid: sum('paid_amount'), due: sum('due_amount') }
})

const drawCharts = async () => {
    await nextTick()
    statusChart?.destroy()

    if (statusCanvas.value) {
        const rows = data.value.status_overview
        statusChart = new Chart(statusCanvas.value, {
            type: 'doughnut',
            data: {
                labels: rows.map((row) => t(row.status)),
                datasets: [{ data: rows.map((row) => row.total_amount), backgroundColor: rows.map((row) => statusColor(row.status)) }],
            },
            options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
        })
    }
}

// The monthly chart lives in the modal, so it is drawn once the modal has opened (the canvas needs its size).
const drawMonthlyChart = () => {
    destroyMonthlyChart()
    if (activeSection.value?.id !== 'monthly' || !monthlyCanvas.value) return

    const rows = data.value.monthly_sales
    monthlyChart = new Chart(monthlyCanvas.value, {
        type: 'bar',
        data: {
            labels: rows.map((row) => row.month),
            datasets: [
                { label: t('Sales'), data: rows.map((row) => row.sales), backgroundColor: '#7c3aed' },
                { label: t('Received'), data: rows.map((row) => row.received), backgroundColor: '#16a34a' },
            ],
        },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true } }, plugins: { legend: { position: 'bottom' } } },
    })
}

const destroyMonthlyChart = () => {
    monthlyChart?.destroy()
    monthlyChart = null
}

const load = async () => {
    loading.value = true
    try {
        const params = Object.fromEntries(Object.entries(filters).filter(([, value]) => value))
        const response = await axios.get('/api/accounting/reports/sales-dashboard', { params })
        if (response.data.success) {
            data.value = response.data.data
            statusOptions.value = data.value.statuses
            await drawCharts()
        }
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to load dashboard.'))
    } finally {
        loading.value = false
    }
}

const reset = () => {
    Object.assign(filters, { from_date: '', to_date: '', status: '' })
    load()
}

onMounted(load)

onBeforeUnmount(() => {
    statusChart?.destroy()
    monthlyChart?.destroy()
})
</script>

<style scoped>
.stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 18px;
    height: 100%;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 20px;
    flex-shrink: 0;
}

.stat-label {
    font-size: 13px;
    color: #6c757d;
}

.stat-value {
    font-size: 20px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.stat-sub {
    font-size: 12px;
    color: #6c757d;
}

.status-tile {
    border: 1px solid #e5e7eb;
    border-left: 5px solid #6b7280;
    border-radius: 6px;
    padding: 10px 12px;
    height: 100%;
}

.status-amount {
    font-size: 18px;
    font-weight: 700;
}

.chart-box {
    position: relative;
    height: 260px;
}

.min-w-0 {
    min-width: 0;
}

.dashboard-clickable {
    cursor: pointer;
    transition: box-shadow 0.15s ease, transform 0.15s ease;
}

.dashboard-clickable:hover,
.dashboard-clickable:focus-visible {
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.16);
    transform: translateY(-2px);
    outline: none;
}

.dashboard-clickable-row {
    cursor: pointer;
}

.dashboard-clickable-row:hover,
.dashboard-clickable-row:focus-visible {
    background: rgba(37, 99, 235, 0.06);
    outline: none;
}
</style>
