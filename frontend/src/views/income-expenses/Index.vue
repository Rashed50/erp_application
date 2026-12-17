<template lang="html">
    <Breadcrumb title="Income &amp; Expenses" buttonText="Add Entry" :buttonLink="{ name: 'admin_income_expense_add' }"
        buttonIcon="fa-solid fa-money-bill-transfer" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">

            <!-- Table Card -->
            <v-card style="padding: 5px; margin-top: 15px; min-height: calc(100vh - 210px);">
                <div class="row">
                    <div class="col-md-12 mb-2">
                        <div class="row align-items-center">
                            <div class="col-md-4"></div>
                            <div class="col-md-2">
                                <select class="form-select" v-model="filters.type">
                                    <option value="">{{ $t('All Types') }}</option>
                                    <option value="income">{{ $t('Income') }}</option>
                                    <option value="expense">{{ $t('Expense') }}</option>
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
                                <th class="text-left">#</th>
                                <th class="text-left">{{ $t('Date') }}</th>
                                <th class="text-center">{{ $t('Type') }}</th>
                                <th class="text-left">{{ $t('Category Account') }}</th>
                                <th class="text-left">{{ $t('Payment Account') }}</th>
                                <th class="text-right">{{ $t('Amount') }}</th>
                                <th class="text-left">{{ $t('Reference No') }}</th>
                                <th class="text-left">{{ $t('Work Order') }}</th>
                                <th class="text-left">{{ $t('Expense / Received By') }}</th>
                                <th class="text-left">{{ $t('Created By') }}</th>
                                <th class="text-center">{{ $t('Approval') }}</th>
                                <th class="text-center">{{ $t('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="12" class="text-center py-4">
                                    <v-progress-linear indeterminate color="primary" size="30"></v-progress-linear>
                                    {{ $t('Loading...') }}
                                </td>
                            </tr>
                            <tr v-else-if="!items.length">
                                <td colspan="12" class="text-center py-4">{{ $t('No records found.') }}</td>
                            </tr>
                            <tr v-else v-for="(item, index) in items" :key="item.id">
                                <td>{{ (pagination.page - 1) * pagination.perPage + index + 1 }}</td>
                                <td>{{ item.transaction_date }}</td>
                                <td class="text-center">
                                    <span :class="item.type === 'income' ? 'badge bg-success' : 'badge bg-danger'">
                                        {{ $t(item.type === 'income' ? 'Income' : 'Expense') }}
                                    </span>
                                </td>
                                <td>{{ item.account_name }}</td>
                                <td>{{ item.payment_account_name }}</td>
                                <td class="text-right">{{ Number(item.amount).toFixed(2) }}</td>
                                <td>{{ item.reference_no }}</td>
                                <td>{{ item.work_order_no ?? '' }}</td>
                                <td>{{ item.employee_name || '-' }}</td>
                                <td><CreatedInfo :name="item.created_by_name" :at="item.created_at" /></td>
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
                                            <li class="menu-item" v-if="!item.approved_at && can(['income-expenses.approve'])">
                                                <button type="button" class="menu-link" @click="approve(item, 'entry')">
                                                    {{ $t('Approve') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="item.attachment_url">
                                                <a :href="item.attachment_url" target="_blank" class="menu-link">
                                                    {{ $t('Attachment') }}
                                                </a>
                                            </li>
                                            <li class="menu-item">
                                                <router-link
                                                    :to="{ name: 'admin_income_expense_edit', params: { id: item.id } }"
                                                    class="menu-link">
                                                    {{ $t('Edit') }}
                                                </router-link>
                                            </li>
                                            <li class="menu-item">
                                                <button type="button" class="menu-link" @click="handleDelete(item)">
                                                    {{ $t('Delete') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="!item.approved_at && can(['income-expenses.delete'])">
                                                <button type="button" class="menu-link text-danger" @click="permanentDelete(item, 'entry')">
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
import BasePagination from '@/components/common/BasePagination.vue';
import ApprovalBadge from '@/components/common/ApprovalBadge.vue';
import Breadcrumb from '@/components/common/Breadcrumb.vue';
import { useApproval } from '@/composables/useApproval';
import { usePermanentDelete } from '@/composables/usePermanentDelete';
import { usePermission } from '@/composables/usePermission';
import { usePaginatedFetch } from '@/composables/usePaginatedFetch';
import { t } from '@/i18n';

const {
    items,
    loading,
    filters,
    pagination,
    fetchData,
    changePage,
    changePerPage,
} = usePaginatedFetch('/api/income-expenses', {
    type: '',
    from_date: '',
    to_date: '',
})

watch(() => [filters.type, filters.from_date, filters.to_date], fetchData)

const { can } = usePermission()
const { approve } = useApproval('/api/income-expenses', () => fetchData())
const { permanentDelete } = usePermanentDelete('/api/income-expenses', () => fetchData())

const handleDelete = async (item) => {
    const result = await Swal.fire({
        title: t('Are you sure?'),
        text: t('Delete this entry? This cannot be undone.'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Yes, delete'),
        cancelButtonText: t('Cancel'),
    })

    if (!result.isConfirmed) return

    try {
        const resp = await axios.delete(`/api/income-expenses/${item.id}`)
        if (resp.data.success) {
            toast.success(resp.data.message)
            fetchData()
        }
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to delete entry.'))
    }
}

onMounted(() => {
    fetchData()
})

</script>
