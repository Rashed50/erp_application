<template lang="html">
    <Breadcrumb title="Cash Withdraw Report" buttonText="Withdraw List"
        :buttonLink="{ name: 'admin_cash_withdraws_list' }" buttonIcon="list" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">
            <v-card style="padding: 15px 5px; margin-top: 15px;">
                <form @submit.prevent="loadReport">
                    <div class="row align-items-end">
                        <div class="col-md-2">
                            <div class="form-group mb-3">
                                <label>{{ $t('From') }} <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" v-model="filters.from_date" required />
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-3">
                                <label>{{ $t('To') }} <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" v-model="filters.to_date" :min="filters.from_date" required />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <EmployeeSelect v-model="filters.employee_id" :label="$t('Withdraw By')" />
                        </div>
                        <div class="col-md-3">
                            <div class="form-group mb-3">
                                <label>{{ $t('Petty Cash Account') }}</label>
                                <select class="form-select" v-model="filters.debit_account_id">
                                    <option value="">{{ $t('All Petty Cash Accounts') }}</option>
                                    <option v-for="account in transactionAccounts" :key="account.id" :value="account.id">
                                        {{ account.account_number }} {{ account.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="d-flex gap-2 mb-3">
                                <v-btn type="submit" class="text-none text-white" color="primary" rounded="0"
                                    variant="flat" :loading="loading">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> {{ $t('Search') }}
                                </v-btn>
                                <v-btn @click.prevent="print" class="text-none" color="grey-lighten-3" rounded="0"
                                    variant="flat" :disabled="!items.length">
                                    <i class="fa-solid fa-print me-1"></i> {{ $t('Print') }}
                                </v-btn>
                            </div>
                        </div>
                    </div>
                </form>

                <v-table class="custom-bordered">
                    <thead>
                        <tr>
                            <th class="text-left">{{ $t('S.N') }}</th>
                            <th class="text-left">{{ $t('Date') }}</th>
                            <th class="text-left">{{ $t('Withdraw By') }}</th>
                            <th class="text-left">{{ $t('Withdraw From (CR)') }}</th>
                            <th class="text-left">{{ $t('Petty Cash Account (DR)') }}</th>
                            <th class="text-left">{{ $t('Purpose') }}</th>
                            <th class="text-left">{{ $t('Approved By') }}</th>
                            <th class="text-right">{{ $t('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="loading">
                            <td colspan="8" class="text-center py-4">
                                <v-progress-linear indeterminate color="primary" size="30"></v-progress-linear>
                                {{ $t('Loading...') }}
                            </td>
                        </tr>
                        <tr v-else-if="!items.length">
                            <td colspan="8" class="text-center py-4">{{ $t('No data available in table') }}</td>
                        </tr>
                        <template v-else>
                            <tr v-for="(item, index) in items" :key="item.id">
                                <td>{{ index + 1 }}</td>
                                <td>{{ item.withdraw_date }}</td>
                                <td>{{ employeeLabel(item) }}</td>
                                <td>{{ item.credit_account_number }} {{ item.credit_account_name }}</td>
                                <td>{{ item.debit_account_number }} {{ item.debit_account_name }}</td>
                                <td>{{ item.purpose }}</td>
                                <td>{{ item.approved_by_name }}</td>
                                <td class="text-right">{{ Number(item.amount).toFixed(2) }}</td>
                            </tr>
                            <tr class="fw-bold">
                                <td colspan="7" class="text-right">{{ $t('Total') }}</td>
                                <td class="text-right">{{ Number(totalAmount).toFixed(2) }}</td>
                            </tr>
                        </template>
                    </tbody>
                </v-table>
            </v-card>
        </div>
    </div>

</template>
<script setup>
import axios from 'axios';
import { toast } from 'vue3-toastify';
import Breadcrumb from '@/components/common/Breadcrumb.vue';
import EmployeeSelect from '@/components/common/EmployeeSelect.vue';
import { useFetch } from '@/composables/useFetch';
import { usePrintable } from '@/composables/usePrintable';
import { t } from '@/i18n';

const today = new Date().toISOString().slice(0, 10)

const filters = reactive({
    from_date: today.slice(0, 8) + '01',
    to_date: today,
    employee_id: '',
    debit_account_id: '',
})

const items = ref([])
const totalAmount = ref(0)
const loading = ref(false)

const { items: transactionAccounts, fetchData: loadTransactionAccounts } = useFetch('/api/ledger-accounts', {
    per_page: 500,
    account_type_id: 1, // Asset: withdrawals only move between cash/bank accounts.
    is_transaction: 1,
})

const employeeLabel = (item) => `${item.withdraw_by_code ?? ''} - ${item.withdraw_by_name ?? ''}`

// Only approved withdrawals are reported.
const loadReport = async () => {
    loading.value = true
    try {
        const { data } = await axios.get('/api/accounting/cash-withdraws/report', { params: filters })
        items.value = data.data?.withdraws ?? []
        totalAmount.value = data.data?.total_amount ?? 0
    } catch (e) {
        toast.error(e.response?.data?.message || t('Failed to load report.'))
    } finally {
        loading.value = false
    }
}

const { printTable } = usePrintable()
const print = () => {
    const pettyCash = transactionAccounts.value.find((a) => a.id === filters.debit_account_id)

    printTable({
        title: [
            t('Cash Withdraw Report'),
            `${filters.from_date} - ${filters.to_date}`,
            pettyCash ? `${t('Petty Cash Account')}: ${pettyCash.name}` : '',
        ].filter(Boolean).join(' | '),
        items: items.value.map((item) => ({ ...item, withdraw_by: employeeLabel(item) })),
        columns: [
            { key: 'index', label: '#' },
            { key: 'withdraw_date', label: t('Date') },
            { key: 'withdraw_by', label: t('Withdraw By') },
            { key: 'credit_account_name', label: t('Withdraw From (CR)') },
            { key: 'debit_account_name', label: t('Petty Cash Account (DR)') },
            { key: 'purpose', label: t('Purpose') },
            { key: 'approved_by_name', label: t('Approved By') },
            { key: 'amount', label: t('Amount'), align: 'right', format: (value) => Number(value || 0).toFixed(2) },
        ],
        totalRow: { approved_by_name: t('Total'), amount: Number(totalAmount.value).toFixed(2) },
        signatures: [t('Prepared By'), t('Checked By'), t('Approved By')],
    })
}

onMounted(() => {
    loadTransactionAccounts()
    loadReport()
})
</script>
