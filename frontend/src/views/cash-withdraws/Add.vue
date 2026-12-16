<template lang="html">
    <Breadcrumb title="Cash Withdraw" buttonText="Withdraw List"
        :buttonLink="{ name: 'admin_cash_withdraws_list' }" buttonIcon="list" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">
            <v-card style="padding: 15px 5px; margin: 15px 0px;">
                <form @submit.prevent="handleSubmit">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <!-- Withdraw By -->
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <label class="form-label text-end d-block">
                                        {{ $t('Withdraw By') }} <span class="text-danger">*</span>
                                    </label>
                                </div>
                                <div class="col-md-9">
                                    <EmployeeSelect v-model="form.withdraw_by_emp_id" label=""
                                        :error="errors.withdraw_by_emp_id" />
                                    <div v-if="errors.withdraw_by_emp_id" class="error-msg">{{ errors.withdraw_by_emp_id }}</div>
                                </div>
                            </div>

                            <!-- Withdraw From (CR) -->
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <label for="credit_account_id" class="form-label text-end d-block">
                                        {{ $t('Withdraw From (CR)') }} <span class="text-danger">*</span>
                                    </label>
                                </div>
                                <div class="col-md-9">
                                    <select id="credit_account_id" class="form-control input-height"
                                        v-model="form.credit_account_id" required>
                                        <option value="" disabled>{{ $t('Select item') }}</option>
                                        <optgroup v-for="group in sourceGroups" :key="group.type" :label="$t(group.type)">
                                            <option v-for="account in group.accounts" :key="account.id" :value="account.id">
                                                {{ account.account_number }} - {{ account.name }}
                                            </option>
                                        </optgroup>
                                    </select>
                                    <div v-if="errors.credit_account_id" class="error-msg">{{ errors.credit_account_id }}</div>
                                </div>
                            </div>

                            <!-- Petty Cash Account (DR) -->
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <label for="debit_account_id" class="form-label text-end d-block">
                                        {{ $t('Petty Cash Account (DR)') }} <span class="text-danger">*</span>
                                    </label>
                                </div>
                                <div class="col-md-9">
                                    <select id="debit_account_id" class="form-control input-height"
                                        v-model="form.debit_account_id" required>
                                        <option value="" disabled>{{ $t('Select item') }}</option>
                                        <optgroup v-for="group in pettyCashGroups" :key="group.type" :label="$t(group.type)">
                                            <option v-for="account in group.accounts" :key="account.id" :value="account.id">
                                                {{ account.account_number }} - {{ account.name }}
                                            </option>
                                        </optgroup>
                                    </select>
                                    <div v-if="errors.debit_account_id" class="error-msg">{{ errors.debit_account_id }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <!-- Amount -->
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <label for="amount" class="form-label text-end d-block">
                                        {{ $t('Amount') }} <span class="text-danger">*</span>
                                    </label>
                                </div>
                                <div class="col-md-9">
                                    <input type="number" id="amount" class="form-control input-height" step="0.01"
                                        min="0.01" :placeholder="$t('Withdraw Amount...')" v-model="form.amount" required />
                                    <div v-if="errors.amount" class="error-msg">{{ errors.amount }}</div>
                                </div>
                            </div>

                            <!-- Withdraw Date -->
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <label for="withdraw_date" class="form-label text-end d-block">
                                        {{ $t('Date') }} <span class="text-danger">*</span>
                                    </label>
                                </div>
                                <div class="col-md-9">
                                    <input type="date" id="withdraw_date" class="form-control input-height"
                                        v-model="form.withdraw_date" :max="today" required />
                                    <div v-if="errors.withdraw_date" class="error-msg">{{ errors.withdraw_date }}</div>
                                </div>
                            </div>

                            <!-- Purpose -->
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <label for="purpose" class="form-label text-end d-block">{{ $t('Purpose') }}</label>
                                </div>
                                <div class="col-md-9">
                                    <textarea id="purpose" class="form-control" rows="3"
                                        :placeholder="$t('Purpose...')" v-model="form.purpose"></textarea>
                                    <div v-if="errors.purpose" class="error-msg">{{ errors.purpose }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end" v-if="can(['cash-withdraws.create'])">
                        <v-btn type="submit" class="text-none text-white" color="success" rounded="0" variant="flat"
                            :disabled="isSubmitting" :loading="isSubmitting">
                            <i class="fa-solid fa-check me-2"></i> {{ $t('Save') }}
                        </v-btn>
                    </div>
                </form>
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
import { usePermission } from '@/composables/usePermission';
import { groupAccountsByType } from '@/helpers/groupAccountsByType';
import { t } from '@/i18n';

const { can } = usePermission()

const today = new Date().toISOString().slice(0, 10)

const initialForm = () => ({
    withdraw_by_emp_id: '',
    credit_account_id: '',
    debit_account_id: '',
    amount: '',
    withdraw_date: today,
    purpose: '',
})

const form = reactive(initialForm())
const errors = reactive({})
const isSubmitting = ref(false)

// Cash moves between asset (cash/bank) accounts only, on both sides.
const ASSET = 1

const { items: transactionAccounts, fetchData: loadTransactionAccounts } = useFetch('/api/ledger-accounts', {
    per_page: 500,
    account_type_id: ASSET,
    approved: 1,
    is_transaction: 1,
    active_status: 1,
    is_closed: 0,
})

// The petty cash account cannot be the account the cash is withdrawn from.
const sourceGroups = computed(() => groupAccountsByType(transactionAccounts.value))
const pettyCashGroups = computed(() => groupAccountsByType(transactionAccounts.value.filter((a) => a.id !== form.credit_account_id)))

watch(() => form.credit_account_id, (sourceId) => {
    if (form.debit_account_id === sourceId) {
        form.debit_account_id = ''
    }
})

const clearErrors = () => {
    for (const key in errors) delete errors[key]
}

const handleSubmit = async () => {
    isSubmitting.value = true
    clearErrors()

    try {
        const { data } = await axios.post('/api/accounting/cash-withdraws', { ...form })

        // Stay on the form and clear it for the next withdrawal; it waits for approval.
        if (data.success) {
            toast.success(data.message)
            Object.assign(form, initialForm())
        }
    } catch (err) {
        if (err.response?.status === 422) {
            const respErrors = err.response.data.data
            for (const key in respErrors) {
                errors[key] = respErrors[key].join(' ')
            }
        } else {
            toast.error(err.response?.data?.message || t('An error occurred while saving.'))
        }
    } finally {
        isSubmitting.value = false
    }
}

onMounted(() => {
    loadTransactionAccounts()
})
</script>

<style scoped>
.input-height {
    height: 43px;
}
</style>
