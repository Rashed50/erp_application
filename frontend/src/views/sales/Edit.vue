<template lang="html">
    <Breadcrumb title="Edit Sale" buttonText="Back Sales" :buttonLink="{ name: 'admin_sales_list' }"
        buttonIcon="list" />

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <v-card style="padding: 5px; margin: 15px 0px;">
                        <form @submit.prevent="handleSubmit">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label>{{ $t('Customer:') }}</label>
                                        <input type="text" class="form-control" :value="customerName" disabled />
                                        <small class="text-muted">{{ $t('A sale\'s customer cannot be changed after creation.') }}</small>
                                    </div>
                                </div>

                                <div class="col-md-8">
                                    <WorkOrderSelect v-model="form.work_order_id" :customer-id="customerId"
                                        :error="errors.work_order_id" :disabled="paidAmount > 0"
                                        :hint="paidAmount > 0 ? 'The work order cannot be changed after a payment has been received.' : ''" />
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
                                        <input type="date" id="due_date" class="form-control" v-model="form.due_date" />
                                        <div v-if="errors.due_date" class="error-msg">{{ errors.due_date }}</div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="description">{{ $t('Description:') }}</label>
                                        <input type="text" id="description" class="form-control"
                                            v-model="form.description" />
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <div class="form-group mb-3">
                                        <label for="notes">{{ $t('Notes:') }}</label>
                                        <textarea id="notes" class="form-control" rows="2" v-model="form.notes"></textarea>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="subject">{{ $t('Subject:') }}</label>
                                        <input type="text" id="subject" class="form-control" v-model="form.subject" />
                                        <div v-if="errors.subject" class="error-msg">{{ errors.subject }}</div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <AttachmentInput v-model="form.attachment" v-model:remove="form.remove_attachment"
                                        :current-url="attachmentUrl" :error="errors.attachment" />
                                </div>
                            </div>

                            <hr>

                            <InvoiceLineItems v-model:items="form.items" v-model:overall-discount="form.overall_discount"
                                v-model:overall-vat="form.overall_vat" :products="products" :errors="errors"
                                :note="$t('Totals are recalculated by the server on save; the linked customer ledger entry is kept in sync automatically. Reducing the payable amount below the amount already paid is rejected.')">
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
                                    <tr>
                                        <td>{{ $t('Paid Amount') }}</td>
                                        <td class="text-end">{{ paidAmount.toFixed(2) }}</td>
                                    </tr>
                                    <tr class="fw-bold">
                                        <td>{{ $t('Due Amount') }}</td>
                                        <td class="text-end">{{ (payable(netTotal) - paidAmount).toFixed(2) }}</td>
                                    </tr>
                                </template>
                            </InvoiceLineItems>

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
import AttachmentInput from '@/components/common/AttachmentInput.vue';
import InvoiceLineItems, { emptyInvoiceItem, toInvoiceFormItem } from '@/components/common/InvoiceLineItems.vue';
import WorkOrderSelect from '@/components/common/WorkOrderSelect.vue';
import { useFetch } from '@/composables/useFetch';
import { useStoreForm } from '@/composables/useStoreForm';
import { setToast } from "@/helpers/toast";
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();

const customerName = ref('')
const customerId = ref('')
const paidAmount = ref(0)
const attachmentUrl = ref('')

// customer_id is intentionally not part of the submitted form — the backend
// does not accept changing a sale's customer after creation.
const { form, errors, isSubmitting, submit } = useStoreForm({
    work_order_id: '',
    concern_company_id: '',
    signature_by: '',
    invoice_number: '',
    issue_date: '',
    due_date: '',
    description: '',
    subject: '',
    notes: '',
    attachment: null,
    remove_attachment: 0,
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

// Only active products are offered; a line can still be a free-text custom item.
const { items: products, fetchData: loadProducts } = useFetch('/api/products', { per_page: 500, active_status: 1 })

const handleSubmit = async () => {
    if (!form.previous_advance_amount) form.previous_advance_purpose = ''

    const resp = await submit(`/api/sales/${route.params.id}`, 'put')

    if (resp && resp.success) {
        setToast('success', resp.message)
        router.push({ name: 'admin_sales_list' })
    }
}

const loadSale = async () => {
    try {
        const { data } = await axios.get(`/api/sales/${route.params.id}`)
        if (data.success) {
            const sale = data.data
            customerName.value = sale.customer_name
            customerId.value = sale.customer_id
            form.work_order_id = sale.work_order_id ?? ''
            form.concern_company_id = sale.concern_company_id ?? ''
            form.signature_by = sale.signature_by ?? ''
            paidAmount.value = Number(sale.paid_amount)
            form.invoice_number = sale.invoice_number
            form.issue_date = sale.issue_date
            form.due_date = sale.due_date
            form.description = sale.description
            form.subject = sale.subject ?? ''
            form.notes = sale.notes
            attachmentUrl.value = sale.attachment_url ?? ''
            form.items = (sale.items ?? []).map(toInvoiceFormItem)
            if (!form.items.length) form.items = [emptyInvoiceItem()]
            form.overall_discount = sale.overall_discount ?? 0
            form.overall_vat = sale.overall_vat ?? 0
            form.previous_advance_amount = sale.previous_advance_amount ?? 0
            form.previous_advance_purpose = sale.previous_advance_purpose ?? ''
        }
    } catch (e) {
        console.error(e)
    }
}

onMounted(() => {
    loadSale()
    loadProducts()
    loadConcernCompanies()
})
</script>
