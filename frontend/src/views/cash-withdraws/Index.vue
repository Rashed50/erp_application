<template lang="html">
    <Breadcrumb title="Cash Withdraws" buttonText="New Withdraw" :buttonLink="{ name: 'admin_cash_withdraw_add' }"
        buttonIcon="fa-solid fa-money-bill-wave" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">

            <!-- Table Card -->
            <v-card style="padding: 5px; margin-top: 15px;">
                <div class="row">
                    <div class="col-md-12 mb-2">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <input type="text" class="form-control" v-model="filters.search"
                                    :placeholder="$t('Search employee or purpose')" />
                            </div>
                            <div class="col-md-2">
                                <select class="form-select" v-model="filters.approved">
                                    <option value="">{{ $t('All') }}</option>
                                    <option value="0">{{ $t('Pending') }}</option>
                                    <option value="1">{{ $t('Approved') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" v-model="filters.debit_account_id">
                                    <option value="">{{ $t('All Petty Cash Accounts') }}</option>
                                    <option v-for="account in transactionAccounts" :key="account.id" :value="account.id">
                                        {{ account.account_number }} {{ account.name }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" class="form-control" v-model="filters.from_date" :placeholder="$t('From')" />
                            </div>
                            <div class="col-md-2">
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
                                <th class="text-left">{{ $t('Withdraw By') }}</th>
                                <th class="text-left">{{ $t('Withdraw From (CR)') }}</th>
                                <th class="text-left">{{ $t('Petty Cash Account (DR)') }}</th>
                                <th class="text-right">{{ $t('Amount') }}</th>
                                <th class="text-left">{{ $t('Purpose') }}</th>
                                <th class="text-left">{{ $t('Created By') }}</th>
                                <th class="text-center">{{ $t('Approval') }}</th>
                                <th class="text-center">{{ $t('Manage') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="10" class="text-center py-4">
                                    <v-progress-linear indeterminate color="primary" size="30"></v-progress-linear>
                                    {{ $t('Loading...') }}
                                </td>
                            </tr>
                            <tr v-else-if="!items.length">
                                <td colspan="10" class="text-center py-4">{{ $t('No data available in table') }}</td>
                            </tr>
                            <tr v-else v-for="(item, index) in items" :key="item.id">
                                <td>{{ (pagination.page - 1) * pagination.perPage + index + 1 }}</td>
                                <td>{{ item.withdraw_date }}</td>
                                <td>{{ item.withdraw_by_code }} - {{ item.withdraw_by_name }}</td>
                                <td>{{ item.credit_account_number }} {{ item.credit_account_name }}</td>
                                <td>{{ item.debit_account_number }} {{ item.debit_account_name }}</td>
                                <td class="text-right fw-bold">{{ Number(item.amount).toFixed(2) }}</td>
                                <td>{{ item.purpose }}</td>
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
                                                v-if="!item.approved_at && can(['cash-withdraws.approve'])">
                                                <button type="button" class="menu-link" @click="approve(item, 'cash withdraw')">
                                                    {{ $t('Approve') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="can(['cash-withdraws.delete'])">
                                                <button type="button" class="menu-link" @click="handleDelete(item)">
                                                    {{ $t('Delete') }}
                                                </button>
                                            </li>
                                            <li class="menu-item" v-if="!item.approved_at && can(['cash-withdraws.delete'])">
                                                <button type="button" class="menu-link text-danger" @click="permanentDelete(item, 'cash withdraw')">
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
} = usePaginatedFetch('/api/accounting/cash-withdraws', {
    search: '',
    approved: '',
    debit_account_id: '',
    from_date: '',
    to_date: '',
})

const { items: transactionAccounts, fetchData: loadTransactionAccounts } = useFetch('/api/ledger-accounts', {
    per_page: 500,
    account_type_id: 1, // Asset: withdrawals only move between cash/bank accounts.
    is_transaction: 1,
})

watch(() => [filters.search, filters.approved, filters.debit_account_id, filters.from_date, filters.to_date], fetchData)

const { approve } = useApproval('/api/accounting/cash-withdraws', () => fetchData())
const { permanentDelete } = usePermanentDelete('/api/accounting/cash-withdraws', () => fetchData())

const handleDelete = async (item) => {
    const result = await Swal.fire({
        title: t('Are you sure?'),
        text: t('Delete this cash withdraw of {amount}? All its postings will be reversed.', { amount: Number(item.amount).toFixed(2) }),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Yes, delete'),
        cancelButtonText: t('Cancel'),
    })

    if (!result.isConfirmed) return

    try {
        const resp = await axios.delete(`/api/accounting/cash-withdraws/${item.id}`)
        if (resp.data.success) {
            toast.success(resp.data.message)
            fetchData()
        }
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to delete cash withdraw.'))
    }
}

onMounted(() => {
    loadTransactionAccounts()
    fetchData()
})
</script>
