<template lang="html">
    <Breadcrumb title="Supplier Payments" buttonText="New Payment" :buttonLink="{ name: 'admin_supplier_payment_add' }"
        buttonIcon="fa-solid fa-money-check-dollar" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">

            <!-- Table Card -->
            <v-card style="padding: 5px; margin-top: 15px;">
                <div class="row">
                    <div class="col-md-12 mb-2">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <input type="text" class="form-control" v-model="filters.search"
                                    :placeholder="$t('Search supplier, invoice or remarks')" />
                            </div>
                            <div class="col-md-1"></div>
                            <div class="col-md-2">
                                <select class="form-select" v-model="filters.supplier_id">
                                    <option value="">{{ $t('All Suppliers') }}</option>
                                    <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
                                        {{ supplier.name }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="date" class="form-control" v-model="filters.from_date" :placeholder="$t('From')" />
                            </div>
                            <div class="col-md-3">
                                <input type="date" class="form-control" v-model="filters.to_date" :placeholder="$t('To')" />
                            </div>
                        </div>
                    </div>

                    <!-- Data Table START -->
                    <v-table class="custom-bordered">
                        <thead>
                            <tr>
                                <th class="text-left">{{ $t('S.N') }}</th>
                                <th class="text-left">{{ $t('Date') }}</th>
                                <th class="text-left">{{ $t('Supplier') }}</th>
                                <th class="text-left">{{ $t('Invoice No') }}</th>
                                <th class="text-left">{{ $t('Credit Account') }}</th>
                                <th class="text-left">{{ $t('Debit Account') }}</th>
                                <th class="text-right">{{ $t('Bill Amount') }}</th>
                                <th class="text-right">{{ $t('Bank Charge') }}</th>
                                <th class="text-right">{{ $t('Total') }}</th>
                                <th class="text-left">{{ $t('Remarks') }}</th>
                                <th class="text-left">{{ $t('Created By') }}</th>
                                <th class="text-center">{{ $t('Approval') }}</th>
                                <th class="text-center">{{ $t('Manage') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="13" class="text-center py-4">
                                    <v-progress-linear indeterminate color="primary" size="30"></v-progress-linear>
                                    {{ $t('Loading...') }}
                                </td>
                            </tr>
                            <tr v-else-if="!items.length">
                                <td colspan="13" class="text-center py-4">{{ $t('No data available in table') }}</td>
                            </tr>
                            <tr v-else v-for="(item, index) in items" :key="item.id">
                                <td>{{ (pagination.page - 1) * pagination.perPage + index + 1 }}</td>
                                <td>{{ item.payment_date }}</td>
                                <td>{{ item.supplier_name }}</td>
                                <td>{{ item.invoice_no || $t('N/A') }}</td>
                                <td>{{ item.payment_account_number }} {{ item.payment_account_name }}</td>
                                <td>{{ item.debit_account_number }} {{ item.debit_account_name }}</td>
                                <td class="text-right">{{ Number(item.bill_amount).toFixed(2) }}</td>
                                <td class="text-right">{{ Number(item.bank_charge).toFixed(2) }}</td>
                                <td class="text-right fw-bold">{{ Number(item.total_amount).toFixed(2) }}</td>
                                <td>{{ item.remarks }}</td>
                                <td><CreatedInfo :name="item.created_by_name" :at="item.created_at" :fallback="$t('Unknown')" /></td>
                                <td class="text-center">
                                    <ApprovalBadge :approved-by="item.approved_by" :approved-at="item.approved_at"
                                        :approved-by-name="item.approved_by_name" />
                                </td>
                                <td class="text-center">
                                    <v-menu>
                                        <template v-slot:activator="{ props }">
                                            <button type="button" class="table-action-button" v-bind="props">
                                                <i class="fa-solid fa-bars"></i>
                                            </button>
                                        </template>
                                        <ul class="table-action-menu">
                                            <li class="menu-item"
                                                v-if="!item.approved_at && can(['supplier-payments.approve'])">
                                                <button type="button" class="menu-link" @click="approve(item, 'payment')">
                                                    {{ $t('Approve') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="item.attachment_url">
                                                <a :href="item.attachment_url" target="_blank" class="menu-link">
                                                    {{ $t('Attachment') }}
                                                </a>
                                            </li>
                                            <li class="menu-item" v-if="can(['supplier-payments.delete'])">
                                                <button type="button" class="menu-link" @click="handleDelete(item)">
                                                    {{ $t('Delete') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="!item.approved_at && can(['supplier-payments.delete'])">
                                                <button type="button" class="menu-link text-danger" @click="permanentDelete(item, 'payment')">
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

        </div>
    </div>

</template>
<script setup>
import CreatedInfo from '@/components/common/CreatedInfo.vue';
import axios from 'axios';
import Swal from 'sweetalert2';
import { toast } from 'vue3-toastify';
import ApprovalBadge from '@/components/common/ApprovalBadge.vue';
import BasePagination from '@/components/common/BasePagination.vue';
import Breadcrumb from '@/components/common/Breadcrumb.vue';
import { useApproval } from '@/composables/useApproval';
import { usePermanentDelete } from '@/composables/usePermanentDelete';
import { useFetch } from '@/composables/useFetch';
import { usePaginatedFetch } from '@/composables/usePaginatedFetch';
import { usePermission } from '@/composables/usePermission';
import { t } from '@/i18n';

const { can } = usePermission()

const {
    items,
    loading,
    filters,
    pagination,
    fetchData,
    changePage,
    changePerPage,
} = usePaginatedFetch('/api/accounting/purchase/payment/list', {
    search: '',
    supplier_id: '',
    from_date: '',
    to_date: '',
})

const { items: suppliers, fetchData: loadSuppliers } = useFetch('/api/suppliers', { per_page: 500 })

watch(() => [filters.search, filters.supplier_id, filters.from_date, filters.to_date], fetchData)

const { approve } = useApproval('/api/accounting/purchase/payment', () => fetchData())
const { permanentDelete } = usePermanentDelete('/api/accounting/purchase/payment', () => fetchData())

const handleDelete = async (item) => {
    const result = await Swal.fire({
        title: t('Are you sure?'),
        text: t('Delete this payment of {amount} to "{supplier}"? All its postings will be reversed.', { amount: Number(item.total_amount).toFixed(2), supplier: item.supplier_name }),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Yes, delete'),
        cancelButtonText: t('Cancel'),
    })

    if (!result.isConfirmed) return

    try {
        const resp = await axios.delete(`/api/accounting/purchase/payment/${item.id}`)
        if (resp.data.success) {
            toast.success(resp.data.message)
            fetchData()
        }
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to delete payment.'))
    }
}

onMounted(() => {
    loadSuppliers()
    fetchData()
})
</script>
