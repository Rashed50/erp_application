<template lang="html">
    <Breadcrumb title="All Sales" buttonText="Add Sale" :buttonLink="{ name: 'admin_sale_add' }"
        buttonIcon="fa-solid fa-file-invoice-dollar" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">

            <!-- Table Card -->
            <v-card style="padding: 5px; margin-top: 15px;">
                <div class="row">
                    <div class="col-md-12 mb-2">
                        <div class="row align-items-center">
                            <div class="col-md-4"></div>
                            <div class="col-md-3">
                                <select class="form-select" v-model="filters.customer_id">
                                    <option value="">{{ $t('All Customers') }}</option>
                                    <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                        {{ customer.name }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <div class="search-wrapper d-flex align-center gap-2">
                                    <v-text-field variant="outlined" density="compact" :placeholder="$t('Search invoice no...')"
                                        v-model="filters.search" hide-details class="flex-grow-1"></v-text-field>
                                    <v-btn type="button" @click="fetchData" class="text-none text-white"
                                        color="blue-darken-3" rounded="0" variant="flat" min-width="100">
                                        {{ $t('Search') }}
                                    </v-btn>
                                    <v-btn @click.prevent="resetFilters" class="text-none" color="grey-lighten-3"
                                        rounded="0" variant="flat" min-width="100">
                                        {{ $t('Reload') }}
                                    </v-btn>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Data Table START -->
                    <v-table class="custom-bordered">
                        <thead>
                            <tr>
                                <th class="text-left">#</th>
                                <th class="text-left">{{ $t('Invoice No') }}</th>
                                <th class="text-left">{{ $t('Customer') }}</th>
                                <th class="text-left">{{ $t('Issue Date') }}</th>
                                <th class="text-right">{{ $t('Net Total') }}</th>
                                <th class="text-right">{{ $t('Due') }}</th>
                                <th class="text-left">{{ $t('Created By') }}</th>
                                <th class="text-center">{{ $t('Approval') }}</th>
                                <th class="text-center">{{ $t('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>

                            <!-- Loading State with Vuetify Spinner -->
                            <tr v-if="loading">
                                <td colspan="9" class="text-center py-4">
                                    <v-progress-linear indeterminate color="primary" size="30"></v-progress-linear>
                                    {{ $t('Loading...') }}
                                </td>
                            </tr>

                            <!-- No Data -->
                            <tr v-else-if="!items.length">
                                <td colspan="9" class="text-center py-4">
                                    {{ $t('No records found.') }}
                                </td>
                            </tr>

                            <!-- Data Rows -->
                            <tr v-else v-for="(item, index) in items" :key="item.id">
                                <td>{{ (pagination.page - 1) * pagination.perPage + index + 1 }}</td>
                                <td>{{ item.invoice_number }}</td>
                                <td>{{ item.customer_name }}</td>
                                <td>{{ item.issue_date }}</td>
                                <td class="text-right">{{ Number(item.net_total).toFixed(2) }}</td>
                                <td class="text-right">
                                    <span :class="item.due_amount > 0 ? 'badge bg-danger' : 'badge bg-success'">
                                        {{ Number(item.due_amount).toFixed(2) }}
                                    </span>
                                </td>
                                <td><CreatedInfo :name="item.created_by_name" :at="item.created_at" /></td>
                                <td class="text-center">
                                    <ApprovalBadge :approved-by="item.approved_by" :approved-at="item.approved_at"
                                        :approved-by-name="item.approved_by_name" />
                                </td>
                                <!-- actions -->
                                <td class="text-center">
                                    <v-menu>
                                        <template v-slot:activator="{ props }">
                                            <button type="button" class="table-action-button" v-bind="props">
                                                <i class="fa-solid fa-bars"></i>
                                            </button>
                                        </template>
                                        <ul class="table-action-menu">
                                            <li class="menu-item" v-if="!item.approved_at && can(['sales.approve'])">
                                                <button type="button" class="menu-link" @click="approve(item, 'sale')">
                                                    {{ $t('Approve') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="item.due_amount > 0 && can(['sale-payments.create'])">
                                                <button type="button" class="menu-link" @click="openPaymentDialog(item)">
                                                    {{ $t('Record Payment') }}
                                                </button>
                                            </li>
                                            <li class="menu-item">
                                                <button type="button" class="menu-link" @click="handlePrintInvoice(item)">
                                                    {{ $t('Print Invoice') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="can(['sales.create'])">
                                                <button type="button" class="menu-link" @click="handleGenerateChallan(item)">
                                                    {{ $t('Challan') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="item.attachment_url">
                                                <a :href="item.attachment_url" target="_blank" class="menu-link">
                                                    {{ $t('Attachment') }}
                                                </a>
                                            </li>
                                            <li class="menu-item">
                                                <router-link :to="{ name: 'admin_sale_edit', params: { id: item.id } }"
                                                    class="menu-link">
                                                    {{ $t('Edit') }}
                                                </router-link>
                                            </li>
                                            <li class="menu-item">
                                                <button type="button" class="menu-link" @click="handleDelete(item)">
                                                    {{ $t('Delete') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="!item.approved_at && can(['sales.delete'])">
                                                <button type="button" class="menu-link text-danger" @click="permanentDelete(item, 'sale')">
                                                    {{ $t('permanentDelete.action') }}
                                                </button>
                                            </li>
                                        </ul>
                                    </v-menu>
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                    <!-- Data Table END -->

                    <BasePagination :current-page="pagination.page" :per-page="pagination.perPage"
                        :total="pagination.total" :last-page="pagination.lastPage" @page-change="changePage"
                        @per-page-change="changePerPage" />

                </div>
            </v-card>

            <PaymentDialog v-model="paymentDialogOpen" :endpoint="`/api/sales/${selectedSale?.id}/payments`"
                :due-amount="selectedSale?.due_amount ?? 0" :title="$t('Record Payment Received')" with-payment-account
                @recorded="fetchData" />

        </div>
    </div>

</template>
<script setup>
import CreatedInfo from '@/components/common/CreatedInfo.vue';
import axios from 'axios';
import Swal from 'sweetalert2';
import { toast } from 'vue3-toastify';
import BasePagination from '@/components/common/BasePagination.vue';
import Breadcrumb from '@/components/common/Breadcrumb.vue';
import ApprovalBadge from '@/components/common/ApprovalBadge.vue';
import { useApproval } from '@/composables/useApproval';
import { usePermanentDelete } from '@/composables/usePermanentDelete';
import PaymentDialog from '@/components/common/PaymentDialog.vue';
import { usePaginatedFetch } from '@/composables/usePaginatedFetch';
import { useFetch } from '@/composables/useFetch';
import { usePermission } from '@/composables/usePermission';
import { usePrintable } from '@/composables/usePrintable';
import { printChallan } from '@/helpers/printChallan';
import { useSettingStore } from '@/stores/settings';
import { useAuthStore } from '@/stores/auth';
import { t } from '@/i18n';

const { can } = usePermission()
const { printInvoice } = usePrintable()
const settings = useSettingStore()
const auth = useAuthStore()

const {
    items,
    loading,
    filters,
    pagination,
    fetchData,
    changePage,
    changePerPage,
    resetFilters,
} = usePaginatedFetch('/api/sales', {
    search: '',
    customer_id: '',
})

// customer dropdown for the filter
const { items: customers, fetchData: loadCustomers } = useFetch('/api/customers', { per_page: 100 })

const paymentDialogOpen = ref(false)
const selectedSale = ref(null)

const openPaymentDialog = (item) => {
    selectedSale.value = item
    paymentDialogOpen.value = true
}

const { approve } = useApproval('/api/sales', () => fetchData())
const { permanentDelete } = usePermanentDelete('/api/sales', () => fetchData())

// The list rows have no line items, so load the full sale before printing.
const handlePrintInvoice = async (item) => {
    try {
        const { data } = await axios.get(`/api/sales/${item.id}`)
        if (!data.success) return
        const sale = data.data
        printInvoice({
            title: 'Bill',
            partyLabel: 'Customer:',
            partyName: sale.customer_name,
            meta: [
                { label: 'Invoice No:', value: sale.invoice_number },
                { label: 'Issue Date:', value: sale.issue_date },
                { label: 'Due Date:', value: sale.due_date },
            ],
            items: sale.items ?? [],
            totals: sale,
            previousAdvance: { amount: sale.previous_advance_amount, purpose: sale.previous_advance_purpose },
            notes: sale.notes,
            variant: 'bill',
            partyAddress: sale.customer_address,
            billNo: sale.invoice_number,
            reference: sale.work_order_no,
            subject: sale.work_order_title,
            signatures: ['Receiver Signature', 'Authorized Signature'],
            createdBy: sale.created_by_name,
            createdAt: sale.created_at,
        })
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to load the invoice.'))
    }
}

// Challans are printed from the sale's linked quotation when there is one;
// nothing is stored. Without a quotation, the sale invoice is the reference.
const toSaleChallanSheet = (sale) => {
    const quotation = sale.quotation ?? null

    return {
        customer_name: sale.customer_name,
        customer_address: sale.customer_address,
        issue_date: sale.issue_date,
        subject: quotation?.description || sale.description,
        signature_by: quotation?.signature_by || auth.user?.name || '',
        concern_company_name: quotation?.concern_company_name,
        concern_company_address: quotation?.concern_company_address,
        concern_company_email: quotation?.concern_company_email,
        concern_company_phone: quotation?.concern_company_phone,
        concern_company_logo_url: quotation?.concern_company_logo_url,
        items: (sale.items ?? []).map((item) => ({
            item_name: item.item_name,
            description: item.description,
            qty: item.qty,
            unit: item.unit || item.unit_name,
        })),
    }
}

const handleGenerateChallan = async (item) => {
    try {
        if (!settings.companyLoaded) await settings.fetchCompany()

        const { data } = await axios.get(`/api/sales/${item.id}`)
        if (!data.success) return

        const sale = data.data
        const quotation = sale.quotation ?? null

        printChallan(toSaleChallanSheet(sale), settings.company, {
            numberLabel: quotation ? 'Ref. Quotation' : 'Ref. Invoice',
            number: quotation?.invoice_number || sale.invoice_number,
            reference: '',
        })
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to load the invoice.'))
    }
}

const handleDelete = async (item) => {
    const result = await Swal.fire({
        title: t('Are you sure?'),
        text: t('Delete sale "{invoice}"? This reverses its customer ledger entry.', { invoice: item.invoice_number }),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Yes, delete'),
        cancelButtonText: t('Cancel'),
    })

    if (!result.isConfirmed) return

    try {
        const resp = await axios.delete(`/api/sales/${item.id}`)
        if (resp.data.success) {
            toast.success(resp.data.message)
            fetchData()
        }
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to delete sale.'))
    }
}

onMounted(() => {
    fetchData()
    loadCustomers()
})

</script>
