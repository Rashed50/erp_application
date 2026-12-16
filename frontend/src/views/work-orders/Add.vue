<template lang="html">
    <Breadcrumb title="Add New Work Order" buttonText="Back Work Orders" :buttonLink="{ name: 'admin_work_orders_list' }"
        buttonIcon="list" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-2"></div>
                <div class="col-md-8">
                    <v-card style="padding: 5px; margin: 15px 0px;">
                        <form @submit.prevent="handleSubmit">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="customer_id">{{ $t('Customer:') }}</label>
                                        <select id="customer_id" class="form-select" v-model="form.customer_id" required>
                                            <option value="" disabled>{{ $t('Select a Customer') }}</option>
                                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                                {{ customer.name }}
                                            </option>
                                        </select>
                                        <div v-if="errors.customer_id" class="error-msg">{{ errors.customer_id }}</div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="quotation_id">{{ $t('Quotation:') }}</label>
                                        <select id="quotation_id" class="form-select" v-model="form.quotation_id">
                                            <option value="">{{ $t('Select a Quotation') }}</option>
                                            <option v-for="quotation in quotations" :key="quotation.id"
                                                :value="quotation.id">
                                                {{ quotation.invoice_number }} - {{ quotation.customer_name }}
                                            </option>
                                        </select>
                                        <div v-if="errors.quotation_id" class="error-msg">{{ errors.quotation_id }}</div>
                                        <div v-if="quotationsError" class="error-msg">
                                            {{ $t('Failed to load quotations.') }}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="concern_company_id">{{ $t('Concern Company:') }}</label>
                                        <select id="concern_company_id" class="form-select"
                                            v-model="form.concern_company_id" :disabled="!!form.quotation_id">
                                            <option value="">{{ $t('Select Company') }}</option>
                                            <option v-for="company in concernCompanies" :key="company.id"
                                                :value="company.id">
                                                {{ company.name }}
                                            </option>
                                        </select>
                                        <div v-if="errors.concern_company_id" class="error-msg">{{ errors.concern_company_id }}</div>
                                        <small v-if="form.quotation_id" class="text-muted">
                                            {{ $t('Set from the selected quotation.') }}
                                        </small>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="work_order_no">{{ $t('Work Order No:') }}</label>
                                        <input type="text" id="work_order_no" class="form-control"
                                            v-model="form.work_order_no" required />
                                        <div v-if="errors.work_order_no" class="error-msg">{{ errors.work_order_no }}</div>
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <div class="form-group mb-3">
                                        <label for="work_title">{{ $t('Work Title:') }}</label>
                                        <input type="text" id="work_title" class="form-control" v-model="form.work_title"
                                            required />
                                        <div v-if="errors.work_title" class="error-msg">{{ errors.work_title }}</div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="issue_date">{{ $t('Issue Date:') }}</label>
                                        <input type="date" id="issue_date" class="form-control" v-model="form.issue_date"
                                            required />
                                        <div v-if="errors.issue_date" class="error-msg">{{ errors.issue_date }}</div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="deliver_date">{{ $t('Deliver Date:') }}</label>
                                        <input type="date" id="deliver_date" class="form-control"
                                            v-model="form.deliver_date" :min="form.issue_date" />
                                        <div v-if="errors.deliver_date" class="error-msg">{{ errors.deliver_date }}</div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="total_amount">{{ $t('Total Amount:') }}</label>
                                        <input type="number" step="0.01" min="0" id="total_amount" class="form-control"
                                            v-model.number="form.total_amount" required />
                                        <div v-if="errors.total_amount" class="error-msg">{{ errors.total_amount }}</div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="retention_percent">{{ $t('Retention (%):') }}</label>
                                        <input type="number" step="0.01" min="0" max="100" id="retention_percent"
                                            class="form-control" v-model.number="form.retention_percent" />
                                        <div v-if="errors.retention_percent" class="error-msg">{{ errors.retention_percent }}</div>
                                        <small class="text-muted">{{ $t('Retention amount:') }} {{ retentionAmount }}</small>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="status">{{ $t('Status:') }}</label>
                                        <select id="status" class="form-control" v-model="form.status" required>
                                            <option v-for="status in WORK_ORDER_STATUSES" :key="status" :value="status">
                                                {{ $t(status) }}
                                            </option>
                                        </select>
                                        <div v-if="errors.status" class="error-msg">{{ errors.status }}</div>
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <div class="form-group mb-3">
                                        <label for="attachment">{{ $t('Attachment:') }}</label>
                                        <input id="attachment" type="file" class="form-control"
                                            accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx"
                                            @change="handleFileUpload" />
                                        <div v-if="errors.attachment" class="error-msg">{{ errors.attachment }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <v-btn type="submit" class="text-none text-white mr-2" color="blue-darken-4"
                                        rounded="0" variant="flat" :disabled="isSubmitting" :loading="isSubmitting">
                                        {{ $t('Submit') }}
                                    </v-btn>
                                </div>
                            </div>
                        </form>
                    </v-card>
                </div>
            </div>
        </div>
    </div>

</template>
<script setup>
import Breadcrumb from '@/components/common/Breadcrumb.vue';
import { useFetch } from '@/composables/useFetch';
import { useStoreForm } from '@/composables/useStoreForm';
import { setToast } from "@/helpers/toast";
import { useRouter } from 'vue-router';
import { WORK_ORDER_STATUSES } from './statuses';
import { t } from '@/i18n';

const router = useRouter();

const { form, errors, isSubmitting, submit } = useStoreForm({
    customer_id: '',
    concern_company_id: '',
    quotation_id: '',
    work_title: '',
    work_order_no: '',
    issue_date: new Date().toISOString().slice(0, 10),
    total_amount: 0,
    retention_percent: 0,
    deliver_date: '',
    status: 'Pending',
    attachment: null,
})

const { items: customers, fetchData: loadCustomers } = useFetch('/api/customers', { per_page: 100, approved: 1 })
const { items: concernCompanies, fetchData: loadConcernCompanies } = useFetch('/api/concern-companies', { active: 1 })
const { items: quotations, fetchData: loadQuotations, error: quotationsError } = useFetch('/api/quotations', { per_page: 500 })

// Picking a quotation locks the concern company to the quotation's company.
// The customer is left exactly as the user selected it.
watch(() => form.quotation_id, (id) => {
    const quotation = quotations.value.find((item) => String(item.id) === String(id))
    if (!quotation) return

    form.concern_company_id = quotation.concern_company_id ?? ''
})

const retentionAmount = computed(() =>
    ((Number(form.total_amount) || 0) * (Number(form.retention_percent) || 0) / 100).toFixed(2)
)

const handleFileUpload = (event) => {
    form.attachment = event.target.files[0] ?? null
}

const handleSubmit = async () => {
    const resp = await submit('/api/work-orders', 'post')

    if (resp && resp.success) {
        setToast('success', resp.message)
        router.push({ name: 'admin_work_orders_list' })
    }
}

onMounted(() => {
    loadCustomers()
    loadConcernCompanies()
    loadQuotations()
})
</script>
