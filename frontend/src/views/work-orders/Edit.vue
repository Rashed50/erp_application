<template lang="html">
    <Breadcrumb title="Edit Work Order" buttonText="Back Work Orders" :buttonLink="{ name: 'admin_work_orders_list' }"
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
                                        <select id="customer_id" class="form-control" v-model="form.customer_id" required>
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
                                        <label for="concern_company_id">{{ $t('Concern Company:') }}</label>
                                        <select id="concern_company_id" class="form-select"
                                            v-model="form.concern_company_id">
                                            <option value="">{{ $t('Select Company') }}</option>
                                            <option v-for="company in concernCompanies" :key="company.id"
                                                :value="company.id">
                                                {{ company.name }}
                                            </option>
                                        </select>
                                        <div v-if="errors.concern_company_id" class="error-msg">{{ errors.concern_company_id }}</div>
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

                                <div class="col-md-6">
                                    <AttachmentInput v-model="form.attachment" v-model:remove="form.remove_attachment"
                                        :current-url="attachmentUrl" :error="errors.attachment" />
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <v-btn type="submit" class="text-none text-white mr-2" color="blue-darken-4"
                                        rounded="0" variant="flat" :disabled="isSubmitting" :loading="isSubmitting">
                                        {{ $t('Update') }}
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
import axios from 'axios';
import Breadcrumb from '@/components/common/Breadcrumb.vue';
import { useFetch } from '@/composables/useFetch';
import { useStoreForm } from '@/composables/useStoreForm';
import { setToast } from "@/helpers/toast";
import { useRouter, useRoute } from 'vue-router';
import { WORK_ORDER_STATUSES } from './statuses';
import { t } from '@/i18n';
import AttachmentInput from '@/components/common/AttachmentInput.vue';

const router = useRouter();
const route = useRoute();

const { form, errors, isSubmitting, submit } = useStoreForm({
    customer_id: '',
    concern_company_id: '',
    work_title: '',
    work_order_no: '',
    issue_date: '',
    total_amount: 0,
    retention_percent: 0,
    deliver_date: '',
    status: 'Pending',
    attachment: null,
    remove_attachment: 0,
})

const { items: customers, fetchData: loadCustomers } = useFetch('/api/customers', { per_page: 100, approved: 1 })
const { items: concernCompanies, fetchData: loadConcernCompanies } = useFetch('/api/concern-companies', { active: 1 })
const attachmentUrl = ref('')

const retentionAmount = computed(() =>
    ((Number(form.total_amount) || 0) * (Number(form.retention_percent) || 0) / 100).toFixed(2)
)

const handleSubmit = async () => {
    const resp = await submit(`/api/work-orders/${route.params.id}`, 'put')

    if (resp && resp.success) {
        setToast('success', resp.message)
        router.push({ name: 'admin_work_orders_list' })
    }
}

const loadWorkOrder = async () => {
    try {
        const { data } = await axios.get(`/api/work-orders/${route.params.id}`)
        if (data.success) {
            const workOrder = data.data
            form.customer_id = workOrder.customer_id
            form.concern_company_id = workOrder.concern_company_id ?? ''
            form.work_title = workOrder.work_title
            form.work_order_no = workOrder.work_order_no
            form.issue_date = workOrder.issue_date
            form.total_amount = workOrder.total_amount
            form.retention_percent = workOrder.retention_percent
            form.deliver_date = workOrder.deliver_date || ''
            form.status = workOrder.status
            attachmentUrl.value = workOrder.attachment_url ?? ''
        }
    } catch (e) {
        console.error(e)
    }
}

onMounted(() => {
    loadCustomers()
    loadConcernCompanies()
    loadWorkOrder()
})
</script>
