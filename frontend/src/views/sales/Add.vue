<template lang="html">
    <Breadcrumb title="Add New Sale" buttonText="Back Sales" :buttonLink="{ name: 'admin_sales_list' }"
        buttonIcon="list">
        <template #actions>
            <button type="button" class="primary-button" style="border: 0;" @click="historyOpen = true">
                <i class="fa-solid fa-clock-rotate-left me-1"></i>
                {{ $t('Previous Challans') }}
            </button>
        </template>
    </Breadcrumb>

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <v-card style="padding: 5px; margin: 15px 0px;">
                        <form @submit.prevent="handleSubmit">
                            <div class="row">
                                <div class="col-md-4">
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

                                <div class="col-md-8">
                                    <WorkOrderSelect v-model="form.work_order_id" :customer-id="form.customer_id"
                                        :error="errors.work_order_id" />
                                </div>

                                <div class="col-md-4">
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

                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="signature_by">{{ $t('Signature By:') }}</label>
                                        <select id="signature_by" class="form-select" v-model="form.signature_by">
                                            <option value="">{{ $t('Select Employee') }}</option>
                                            <option v-for="emp in signatureByOptions" :key="emp.id" :value="emp.name">
                                                {{ emp.name }}
                                            </option>
                                        </select>
                                        <div v-if="errors.signature_by" class="error-msg">{{ errors.signature_by }}</div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="invoice_number">{{ $t('Invoice Number:') }}</label>
                                        <input type="text" id="invoice_number" class="form-control"
                                            v-model="form.invoice_number" required />
                                        <div v-if="errors.invoice_number" class="error-msg">{{ errors.invoice_number }}</div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="issue_date">{{ $t('Issue Date:') }}</label>
                                        <input type="date" id="issue_date" class="form-control"
                                            v-model="form.issue_date" required />
                                        <div v-if="errors.issue_date" class="error-msg">{{ errors.issue_date }}</div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="due_date">{{ $t('Due Date:') }}</label>
                                        <input type="date" id="due_date" class="form-control"
                                            v-model="form.due_date" />
                                        <div v-if="errors.due_date" class="error-msg">{{ errors.due_date }}</div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="subject">{{ $t('Subject:') }}</label>
                                        <input type="text" id="subject" class="form-control" v-model="form.subject" />
                                        <div v-if="errors.subject" class="error-msg">{{ errors.subject }}</div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="description">{{ $t('Description:') }}</label>
                                        <input type="text" id="description" class="form-control"
                                            v-model="form.description" />
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <AttachmentInput v-model="form.attachment" :error="errors.attachment" />
                                </div>

                                <div class="col-md-12">
                                    <div class="form-group mb-3">
                                        <label for="notes">{{ $t('Notes:') }}</label>
                                        <textarea id="notes" class="form-control" rows="2" v-model="form.notes"></textarea>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <InvoiceLineItems v-model:items="form.items" v-model:overall-discount="form.overall_discount"
                                v-model:overall-vat="form.overall_vat" :products="products" :errors="errors">
                                <template #totals="{ netTotal }">
                                    <tr>
                                        <td>
                                            {{ $t('Previous Advance / Bill Adjustment') }}
                                            <div v-if="errors.previous_advance_amount" class="error-msg">{{ errors.previous_advance_amount }}</div>
                                        </td>
                                        <td class="text-end" style="width: 150px;">
                                            <input type="number" min="0" step="0.01" class="form-control form-control-sm text-end"
                                                v-model.number="form.previous_advance_amount" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            {{ $t('Adjustment Purpose') }}
                                            <div v-if="errors.previous_advance_purpose" class="error-msg">{{ errors.previous_advance_purpose }}</div>
                                        </td>
                                        <td class="text-end">
                                            <input type="text" maxlength="255" list="previous-advance-purposes"
                                                class="form-control form-control-sm" v-model="form.previous_advance_purpose" />
                                            <datalist id="previous-advance-purposes">
                                                <option v-for="purpose in adjustmentPurposes" :key="purpose" :value="purpose" />
                                            </datalist>
                                        </td>
                                    </tr>
                                    <tr class="fw-bold">
                                        <td>{{ $t('Payable Amount') }}</td>
                                        <td class="text-end">{{ payable(netTotal).toFixed(2) }}</td>
                                    </tr>
                                </template>
                            </InvoiceLineItems>

                            <div class="row">
                                <div class="col-md-12 d-flex flex-wrap gap-2">
                                    <v-btn type="submit" class="text-none text-white" color="blue-darken-4"
                                        rounded="0" variant="flat" :disabled="isSubmitting" :loading="isSubmitting">
                                        {{ $t('Submit') }}
                                    </v-btn>
                                    <v-btn type="button" class="text-none text-white" color="orange-darken-3"
                                        rounded="0" variant="flat" :disabled="isSubmitting" :loading="isSubmitting"
                                        @click="handleGenerateChallan">
                                        {{ $t('Generate Challan') }}
                                    </v-btn>
                                </div>
                            </div>
                        </form>
                    </v-card>
                </div>
            </div>
        </div>
    </div>

    <ChallanHistoryDialog v-model="historyOpen" />
</template>
<script setup>
import Breadcrumb from '@/components/common/Breadcrumb.vue';
import AttachmentInput from '@/components/common/AttachmentInput.vue';
import InvoiceLineItems, { emptyInvoiceItem } from '@/components/common/InvoiceLineItems.vue';
import WorkOrderSelect from '@/components/common/WorkOrderSelect.vue';
import ChallanHistoryDialog from './ChallanHistoryDialog.vue';
import { useFetch } from '@/composables/useFetch';
import { useStoreForm } from '@/composables/useStoreForm';
import { setToast } from "@/helpers/toast";
import { printChallan } from '@/helpers/printChallan';
import { useRouter } from 'vue-router';
import { computed, onMounted, ref, watch } from 'vue';
const autoGenerateInvoiceNumber = ref(true);

const router = useRouter();
const historyOpen = ref(false);

const { form, errors, isSubmitting, submit } = useStoreForm({
    customer_id: '',
    work_order_id: '',
    concern_company_id: '',
    signature_by: '',
    invoice_number: '',
    issue_date: new Date().toISOString().slice(0, 10),
    due_date: '',
    description: '',
    subject: '',
    notes: '',
    attachment: null,
    overall_discount: 0,
    overall_vat: 0,
    previous_advance_amount: 0,
    previous_advance_purpose: '',
    items: [emptyInvoiceItem()],
})

// Suggestions only; the purpose is free text.
const adjustmentPurposes = ['Previous Advance', 'Previous Bill', 'Previous Due Adjustment', 'Other']
const payable = (netTotal) => netTotal - (Number(form.previous_advance_amount) || 0)

// Same signer list as the quotation form.
const signatureByOptions = [
    { id: 1, name: 'MD. Ehsanul Haque Dewan' },
    { id: 2, name: 'MD. Sohel Rana' },
]

const { items: concernCompanies, fetchData: loadConcernCompanies } = useFetch('/api/concern-companies', { active: 1 })

const { items: customers, fetchData: loadCustomers } = useFetch('/api/customers', { per_page: 100, approved: 1 })

// Only active products are offered; a line can still be a free-text custom item.
const { items: products, fetchData: loadProducts } = useFetch('/api/products', { per_page: 500, active_status: 1 })

const handleSubmit = async () => {
    if (!form.due_date) delete form.due_date
    if (!form.previous_advance_amount) form.previous_advance_purpose = ''

    const resp = await submit('/api/sales', 'post')

    if (resp && resp.success) {
        setToast('success', resp.message)
        router.push({ name: 'admin_sales_list' })
    }
}

// Draft delivery document: stores in `challans` and prints; the sale itself
// is still created separately by Submit.
const handleGenerateChallan = async () => {
    if (!form.due_date) delete form.due_date
    if (!form.previous_advance_amount) form.previous_advance_purpose = ''

    const resp = await submit('/api/challans', 'post')

    if (resp && resp.success) {
        setToast('success', resp.message)
        printChallan(resp.data)
    }
}

onMounted(() => {
    form.invoice_number = generateInvoiceNumber();
    loadCustomers()
    loadProducts()
    loadConcernCompanies()
})

const generateInvoiceNumber = (customerName, workOrderName) => {
    const clean = (value) =>
        String(value || '')
            .replace(/[^A-Za-z]/g, '')
            .toUpperCase();

    const customerPart = "SN";// clean(customerName).slice(0, 2).padEnd(2, 'X');
    const workOrderPart = clean(workOrderName).slice(0, 2).padEnd(2, 'X');

    const now = new Date();
    const yy = String(now.getFullYear()).slice(-2);
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const random = String(Math.floor(Math.random() * 900) + 100); // 100–999

    return `${customerPart}-${yy}${mm}-${random}`;
};

</script>
