<template lang="html">
    <div class="row">
        <div class="col-md-12">
            <v-card style="padding: 15px; margin-top: 15px;">
                <form @submit.prevent="handleSubmit">
                    <div class="row">
                        <!-- Customer -->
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

                         <!-- Quotation For -->
                    <div class="col-md-4">
                        <div class="form-group mb-3">
                            <label for="quotation_for">{{ $t('Quotation For:') }}</label>
                            <select id="quotation_for" class="form-select" v-model="form.quotation_for" required>
                                <option value="" disabled>{{ $t('Select Company') }}</option>
                                <option v-for="company in quotationForOptions" :key="company.id" :value="company.id">
                                    {{ company.name }}
                                </option>
                            </select>
                            <div v-if="errors.quotation_for" class="error-msg">{{ errors.quotation_for }}</div>
                        </div>
                    </div>

                    <!-- Signature By -->
                    <div class="col-md-4">
                        <div class="form-group mb-3">
                            <label for="signature_by">{{ $t('Signature By:') }}</label>
                            <select id="signature_by" class="form-select" v-model="form.signature_by" required>
                                <option value="" disabled>{{ $t('Select Employee') }}</option>
                                <option v-for="emp in signatureByOptions" :key="emp.id" :value="emp.name">
                                    {{ emp.name }}
                                </option>
                            </select>
                            <div v-if="errors.signature_by" class="error-msg">{{ errors.signature_by }}</div>
                        </div>
                    </div>

                        <!-- Invoice Number -->
                        <!-- <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="invoice_number"> Quotation Number</label>
                                <input type="text" id="invoice_number" class="form-control"
                                    v-model="form.invoice_number" required />
                                <div v-if="errors.invoice_number" class="error-msg">{{ errors.invoice_number }}</div>
                            </div>
                        </div> -->

                        <div class="col-md-4">
                        <div class="form-group mb-3">
                            <label for="invoice_number">{{ $t('Quotation Number') }}</label>
                            <input  type="text"   id="invoice_number"   class="form-control"    v-model="form.invoice_number"   @input="autoGenerateQuotationNumber = false"
                                required
                            />
                            <small class="text-muted">
                                {{ autoGenerateQuotationNumber ? $t('Auto-generated') : $t('Manual override') }}
                            </small>
                            <div v-if="errors.invoice_number" class="error-msg">{{ errors.invoice_number }}</div>
                        </div>
                    </div>



                        <!-- Issue Date -->
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="issue_date">{{ $t('Issue Date:') }}</label>
                                <input type="date" id="issue_date" class="form-control" v-model="form.issue_date"
                                    required />
                                <div v-if="errors.issue_date" class="error-msg">{{ errors.issue_date }}</div>
                            </div>
                        </div>

                        <!-- Subject (stored in the quotations.description column, printed as "Sub:") -->
                        <div class="col-md-12">
                            <div class="form-group mb-3">
                                <label for="description">{{ $t('Subject:') }}</label>
                                <textarea id="description" class="form-control" rows="2"
                                    v-model="form.description" required></textarea>
                                <div v-if="errors.description" class="error-msg">{{ errors.description }}</div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="col-md-12">
                            <div class="form-group mb-3">
                                <label for="notes">{{ $t('Notes:') }}</label>
                                <textarea id="notes" class="form-control" rows="2" v-model="form.notes"></textarea>
                            </div>
                        </div>
                    </div>

                   
                    <hr>

                    <!-- Items Section -->
                    <h5 class="mb-3">{{ $t('Items') }}</h5>
                    <div v-if="errors.items" class="error-msg mb-2">{{ errors.items }}</div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th>{{ $t('Product Name') }}</th>
                                    <th style="width: 100px;">{{ $t('Qty') }}</th>
                                    <th style="width: 180px;">{{ $t('Unit') }}</th>
                                    <th style="width: 150px;">{{ $t('Unit Price') }}</th>
                                    <th style="width: 150px;" class="text-end">{{ $t('Total') }}</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template v-for="(item, index) in form.items" :key="index">
                                    <tr>
                                        <td>
                                            <select class="form-select" v-model="item.product_id"
                                                @change="onProductChange(item)">
                                                <option :value="SELECT_PRODUCT" disabled>{{ $t('Select Product') }}</option>
                                                <option value="">{{ $t('Custom Item') }}</option>
                                                <option v-for="product in products" :key="product.id" :value="product.id">
                                                    {{ product.code }} - {{ product.name }}
                                                </option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" min="0.01" step="0.01" class="form-control"
                                                v-model.number="item.qty" required />
                                            <div v-if="errors[`items.${index}.qty`]" class="error-msg">
                                                {{ errors[`items.${index}.qty`] }}
                                            </div>
                                        </td>
                                        <td>
                                            <select class="form-select" v-model="item.unit_id">
                                                <option value="">{{ $t('Select Unit') }}</option>
                                                <option v-for="unit in units" :key="unit.id" :value="unit.id">
                                                    {{ unit.short_name }}
                                                </option>
                                            </select>
                                            <div v-if="errors[`items.${index}.unit_id`]" class="error-msg">
                                                {{ errors[`items.${index}.unit_id`] }}
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" min="0" step="0.01" class="form-control"
                                                v-model.number="item.unit_price" required />
                                            <div v-if="errors[`items.${index}.unit_price`]" class="error-msg">
                                                {{ errors[`items.${index}.unit_price`] }}
                                            </div>
                                        </td>
                                        <td class="text-end fw-bold align-middle">
                                            {{ lineTotal(item).toFixed(2) }}
                                        </td>
                                        <td class="text-center align-middle" rowspan="2">
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                :disabled="form.items.length === 1" @click="removeItem(index)">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <template v-if="item.product_id === ''">
                                                <input type="text" class="form-control form-control-sm"
                                                    :id="`item-name-${index}`" :aria-label="$t('Item Name:')"
                                                    v-model="item.item_name" required />
                                                <div v-if="errors[`items.${index}.item_name`]" class="error-msg">
                                                    {{ errors[`items.${index}.item_name`] }}
                                                </div>
                                            </template>
                                        </td>
                                        <td colspan="4">
                                            <div class="d-flex align-items-center gap-2">
                                                <label class="mb-0 small text-nowrap"
                                                    :for="`item-description-${index}`">
                                                    {{ $t('Description:') }}
                                                </label>
                                                <input type="text" class="form-control form-control-sm"
                                                    :id="`item-description-${index}`" v-model="item.description" />
                                            </div>
                                            <div v-if="errors[`items.${index}.description`]" class="error-msg">
                                                {{ errors[`items.${index}.description`] }}
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <v-btn type="button" class="text-none mb-4" color="grey-lighten-3" rounded="0" variant="flat"
                        @click="addItem">
                        {{ $t('+ Add Item') }}
                    </v-btn>

                    <hr>

                    <!-- Bottom Fields: Discount, VAT, Attachment & Totals -->
                    <div class="row align-items-start">
                        <!-- Left Side: Discount, VAT & Attachment -->
                        <div class="col-md-8">
                            <div class="row">
                                <!-- Discount -->
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="discount_percent">{{ $t('Discount (%)') }}</label>
                                        <input type="number" min="0" step="0.01" id="discount_percent"
                                            class="form-control" v-model.number="discountPercent" />
                                        <div v-if="errors.discount_amount" class="error-msg">{{ errors.discount_amount
                                            }}</div>
                                    </div>
                                </div>

                                <!-- VAT -->
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="vat_percent">{{ $t('VAT (%)') }}</label>
                                        <input type="number" min="0" step="0.01" id="vat_percent" class="form-control"
                                            v-model.number="vatPercent" />
                                        <div v-if="errors.vat_amount" class="error-msg">{{ errors.vat_amount }}</div>
                                    </div>
                                </div>

                                <!-- Attachment Field -->
                                <div class="col-md-12">
                                    <div class="form-group mb-3">
                                        <label for="file">{{ $t('Attachment:') }}</label>
                                        <input type="file" id="file" class="form-control"
                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                            @change="onFileChange" />
                                        <div v-if="errors.file" class="error-msg">{{ errors.file }}</div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Right Side: Calculation Summary -->
                        <div class="col-md-4">
                            <table class="table table-sm">
                                <tbody>
                                    <tr>
                                        <td>{{ $t('Total Amount') }}</td>
                                        <td class="text-end">{{ totals.totalAmount.toFixed(2) }}</td>
                                    </tr>
                                    <tr>
                                        <td>{{ $t('Discount') }}</td>
                                        <td class="text-end">
                                            <input type="number" min="0" step="0.01" class="form-control form-control-sm text-end"
                                                v-model.number="form.discount_amount" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>{{ $t('Subtotal') }}</td>
                                        <td class="text-end">{{ totals.subtotalAfterDiscount.toFixed(2) }}</td>
                                    </tr>
                                    <tr>
                                        <td>{{ $t('VAT') }}</td>
                                        <td class="text-end">
                                            <input type="number" min="0" step="0.01" class="form-control form-control-sm text-end"
                                                v-model.number="form.vat_amount" />
                                        </td>
                                    </tr>
                                    <tr class="fw-bold border-top">
                                        <td>{{ $t('Net Total') }}</td>
                                        <td class="text-end">{{ totals.netTotal.toFixed(2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Terms & Conditions (selected from the quotation_terms catalog) -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="terms-panel">
                                <div class="terms-panel-header">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="terms-icon"><i class="fa-solid fa-file-contract"></i></span>
                                        <div>
                                            <h6 class="mb-0">{{ $t('Terms and Conditions') }}</h6>
                                            <small class="text-muted">{{ $t('Choose the terms to print on this quotation.') }}</small>
                                        </div>
                                    </div>
                                    <div class="terms-actions">
                                        <span class="terms-count" :class="{ 'has-selection': selectedTermCount }">
                                            {{ selectedTermCount }} {{ $t('selected') }}
                                        </span>
                                        <button type="button" class="terms-link-btn" :disabled="!termOptions.length"
                                            @click="selectAllTerms">
                                            {{ $t('Select all') }}
                                        </button>
                                        <button type="button" class="terms-link-btn text-danger"
                                            :disabled="!form.term_ids.length" @click="clearTerms">
                                            {{ $t('Clear') }}
                                        </button>
                                    </div>
                                </div>

                                <div v-if="termsLoading" class="terms-loading">
                                    <span class="spinner-border spinner-border-sm text-primary"></span>
                                    {{ $t('Loading terms…') }}
                                </div>
                                <div v-else-if="!termOptions.length" class="terms-empty">
                                    <i class="fa-regular fa-file-lines"></i>
                                    <span>{{ $t('No terms available.') }}</span>
                                </div>
                                <div v-else class="terms-list">
                                    <label v-for="term in termOptions" :key="term.id" class="term-row"
                                        :class="{ selected: form.term_ids.includes(term.id) }">
                                        <input class="term-checkbox" type="checkbox" :value="term.id"
                                            v-model="form.term_ids" />
                                        <span class="term-star"><i class="fa-solid fa-star"></i></span>
                                        <span class="term-copy">{{ term.text }}</span>
                                        <span class="term-tick"><i class="fa-solid fa-check"></i></span>
                                    </label>
                                </div>

                                <div v-if="errors.term_ids" class="error-msg px-3 pb-3">{{ errors.term_ids }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit / Cancel Buttons -->
                    <div class="row mt-4">
                        <div class="col-md-12 d-flex gap-2">
                            <v-btn type="submit" class="text-none text-white" color="blue-darken-4" rounded="0"
                                variant="flat" :disabled="isSubmitting" :loading="isSubmitting">
                                {{ $t('Submit') }}
                            </v-btn>
                            <v-btn type="button" class="text-none" color="blue-darken-4" rounded="0"
                                variant="outlined" :disabled="isSubmitting" @click="handleGenerateChallan">
                                {{ $t('Generate Challan') }}
                            </v-btn>
                            <v-btn type="button" class="text-none" color="grey-lighten-2" rounded="0" variant="flat"
                                @click="$emit('cancel')">
                                {{ $t('Cancel') }}
                            </v-btn>
                        </div>
                    </div>
                </form>
            </v-card>
        </div>
    </div>
</template>

<script setup>
import axios from 'axios';
import { watch,computed, onMounted, reactive, ref } from 'vue';
 
import { useFetch } from '@/composables/useFetch';
import { setToast } from '@/helpers/toast';
import { printChallan } from '@/helpers/printChallan';
import { useSettingStore } from '@/stores/settings';
import { t } from '@/i18n';

const emit = defineEmits(['saved', 'cancel']);
const settings = useSettingStore();
const discountPercent = ref(0);
const vatPercent = ref(10);
const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 MB
const autoGenerateQuotationNumber = ref(true);
const today = () => {
    const now = new Date();
    return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
};

// Sub-companies ("Quotation For") come from the API so they can be managed
// under Settings → Company Profile.
const quotationForOptions = ref([]);
 
const signatureByOptions = [
    { id: 1, name: 'MD. Ehsanul Haque Dewan' },
    { id: 2, name: 'MD. Sohel Rana' },
    // { id: 3, name: 'Omar Al-Mansoori' },
    // { id: 4, name: 'Khalid Al-Dossari' },
    // { id: 5, name: 'Sultan Al-Otaibi' },
];



const SELECT_PRODUCT = '__select_product__';

const emptyItem = () => ({
    product_id: SELECT_PRODUCT,
    item_name: '',
    description: '',
    qty: 1,
    unit_id: '',
    unit_price: 0,
    discount: 0,
    vat: 0,
});

const form = reactive({
    customer_id: '',
    quotation_for: '',      // 👈 new
    signature_by: '',       // 👈 new
    invoice_number: '',
    issue_date: today(),
    description: '',
    discount_amount: 0,
    vat_amount: 0,
    notes: '',
    term_ids: [],
    items: [emptyItem()],
});

const file = ref(null);
const errors = ref({});
const isSubmitting = ref(false);

const { items: customers, fetchData: loadCustomers } = useFetch('/api/customers/options', { approved: 1 });
const { items: products, fetchData: loadProducts } = useFetch('/api/products/options', { active_status: 1 });

const units = ref([]);
const termOptions = ref([]);
const termsLoading = ref(false);
const selectedTermCount = computed(() => form.term_ids.length);

const loadUnits = async () => {
    try {
        const { data } = await axios.get('/api/asset/lookups/inventory-units');
        units.value = data.data?.units ?? [];
    } catch (error) {
        console.error('Unit load error:', error);
        setToast('error', t('Failed to load units.'));
    }
};

const loadConcernCompanies = async () => {
    try {
        const { data } = await axios.get('/api/concern-companies', { params: { active: 1 } });
        quotationForOptions.value = data.data?.concern_companies ?? [];
    } catch (error) {
        console.error('Concern companies load error:', error);
        setToast('error', t('Failed to load companies.'));
    }
};

const loadTerms = async () => {
    termsLoading.value = true;
    try {
        const { data } = await axios.get('/api/quotation-terms', { params: { active: 1 } });
        termOptions.value = data.data?.terms ?? [];
    } catch (error) {
        console.error('Terms load error:', error);
        setToast('error', t('Failed to load terms and conditions.'));
    } finally {
        termsLoading.value = false;
    }
};

const selectAllTerms = () => {
    form.term_ids = termOptions.value.map((term) => term.id);
};

const clearTerms = () => {
    form.term_ids = [];
};

const onProductChange = (item) => {
    const product = products.value.find((p) => String(p.id) === String(item.product_id));
    if (product) {
        item.item_name = product.name;
    } else {
        item.item_name = '';
    }
};

const onFileChange = (event) => {
    file.value = event.target.files[0] || null;
};

const addItem = () => form.items.push(emptyItem());
const removeItem = (index) => {
    if (form.items.length > 1) form.items.splice(index, 1);
};

const lineTotal = (item) => (Number(item.qty) || 0) * (Number(item.unit_price) || 0);

const totals = computed(() => {
    const totalAmount = form.items.reduce((sum, item) => sum + lineTotal(item), 0);
    const discountAmount = Number(form.discount_amount) || 0;
    const subtotalAfterDiscount = totalAmount - discountAmount;
    const vatAmount = Number(form.vat_amount) || 0;

    return {
        totalAmount,
        discountAmount,
        subtotalAfterDiscount,
        vatAmount,
        netTotal: subtotalAfterDiscount + vatAmount,
    };
});

// const discountPercent = computed({
//     get: () => (totals.value.totalAmount > 0 ? (totals.value.discountAmount / totals.value.totalAmount) * 100 : 0),
//     set: (value) => {
        
//         const percent = Number(value) || 0;
//         form.discount_amount = Number((totals.value.totalAmount * percent / 100).toFixed(2));
//     },
// });

// const vatPercent = computed({
//     get: () => (totals.value.subtotalAfterDiscount > 0 ? (totals.value.vatAmount / totals.value.subtotalAfterDiscount) * 100 : 0),
//     set: (value) => {
//         const percent = Number(value) || 0;
//         form.vat_amount = Number((totals.value.subtotalAfterDiscount * percent / 100).toFixed(2));
//     },
// });

// Discount percentage → Discount amount
watch(discountPercent, (value) => {
    const percent = Number(value) || 0;

    form.discount_amount = Number(
        (totals.value.totalAmount * percent / 100).toFixed(2)
    );
});

// VAT percentage → VAT amount
watch(vatPercent, (value) => {
    const percent = Number(value) || 0;

    form.vat_amount = Number(
        (totals.value.subtotalAfterDiscount * percent / 100).toFixed(2)
    );
});

// When discount changes, recalculate VAT amount
// but keep the VAT percentage unchanged.
watch(
    () => form.discount_amount,
    () => {
        const subtotal = totals.value.subtotalAfterDiscount;

        form.vat_amount = Number(
            (subtotal * (Number(vatPercent.value) || 0) / 100).toFixed(2)
        );
    }
);





const buildFormData = () => {
    const fd = new FormData();

    fd.append('customer_id', form.customer_id);
    fd.append('concern_company_id', form.quotation_for);       // 👈 quotation for
    fd.append('signature_by', form.signature_by);         // 👈 signatured employee 
     

    fd.append('invoice_number', form.invoice_number);
    fd.append('issue_date', form.issue_date);
    fd.append('description', form.description ?? '');
    fd.append('discount_amount', form.discount_amount ?? 0);
    fd.append('vat_amount', form.vat_amount ?? 0);
    fd.append('notes', form.notes ?? '');

    form.term_ids.forEach((id, index) => {
        fd.append(`term_ids[${index}]`, id);
    });

    form.items.forEach((item, index) => {
        ['item_name', 'description', 'unit_id', 'qty', 'unit_price', 'discount', 'vat'].forEach((key) => {
            fd.append(`items[${index}][${key}]`, item[key] ?? '');
        });
    });

    if (file.value) fd.append('file', file.value);

    return fd;
};

const handleSubmit = async () => {
    if (isSubmitting.value) return;

    errors.value = {};

    if (form.items.some((item) => item.product_id === SELECT_PRODUCT)) {
        errors.value = { items: t('Please select a product for every item.') };
        return;
    }

    if (totals.value.discountAmount > totals.value.totalAmount) {
        errors.value = { discount_amount: t('The discount cannot be greater than the total amount.') };
        return;
    }

    if (file.value && file.value.size > MAX_FILE_SIZE) {
        errors.value = { file: t('The attachment must not be larger than 5 MB.') };
        return;
    }

    isSubmitting.value = true;

    try {
        const { data } = await axios.post('/api/quotations', buildFormData());

        setToast('success', data.message);
        emit('saved');
    } catch (error) {
        const raw = error.response?.data?.errors ?? error.response?.data?.data;

        if (raw && typeof raw === 'object' && !Array.isArray(raw)) {
            errors.value = Object.fromEntries(
                Object.entries(raw).map(([key, value]) => [key, Array.isArray(value) ? value[0] : value])
            );
            setToast('error', Object.values(errors.value).join(' '));
        } else {
            setToast('error', error.response?.data?.message || t('Failed to save the quotation.'));
        }
    } finally {
        isSubmitting.value = false;
    }
};

// Prints a delivery challan from the form without saving anything. The
// quotation number is the reference shown on the sheet.
const handleGenerateChallan = async () => {
    if (!form.customer_id) {
        setToast('error', t('Select a Customer'));
        return;
    }

    if (!settings.companyLoaded) await settings.fetchCompany();

    const customer = customers.value.find((item) => String(item.id) === String(form.customer_id));
    const company = quotationForOptions.value.find((item) => String(item.id) === String(form.quotation_for));

    printChallan({
        customer_name: customer?.name ?? '',
        customer_address: customer?.address ?? '',
        issue_date: today(),
        subject: form.description,
        signature_by: form.signature_by,
        concern_company_name: company?.name,
        concern_company_address: company?.address,
        concern_company_email: company?.email,
        concern_company_phone: company?.phone,
        concern_company_logo_url: company?.logo_url,
        items: form.items.map((item) => ({
            item_name: item.item_name,
            description: item.description,
            qty: item.qty,
            unit: units.value.find((unit) => String(unit.id) === String(item.unit_id))?.short_name ?? '',
        })),
    }, settings.company, {
        numberLabel: 'Ref. Quotation',
        number: form.invoice_number,
        reference: '',
    });
};

const resetForm = () => {
    form.customer_id = '';
    form.quotation_for = '';
    form.signature_by = '';
    form.invoice_number = '';
    form.description = '';
    form.notes = '';
    form.term_ids = [];
    // ... reset other fields
    autoGenerateQuotationNumber.value = true;
};

const generateQuotationNumber = () => {
    const company = quotationForOptions.value.find(
        (c) => String(c.id) === String(form.quotation_for)
    );
    const customer = customers.value.find(
        (c) => String(c.id) === String(form.customer_id)
    );

    if (!company || !customer) {
        return ''; // wait until both are selected
    }

    // 2 characters from company name (letters only, uppercase)
    const companyPart = (company.name || '')
        .replace(/[^A-Za-z]/g, '')
        .toUpperCase()
        .slice(0, 2)
        .padEnd(2, 'X');

    // 3 characters from customer name (letters only, uppercase)
    const customerPart = (customer.name || '')
        .replace(/[^A-Za-z]/g, '')
        .toUpperCase()
        .slice(0, 3)
        .padEnd(3, 'X');

    // YYMM from today's date
    const now = new Date();
    const yy = String(now.getFullYear()).slice(-2);
    const mm = String(now.getMonth() + 1).padStart(2, '0');

    // 3-digit random
    const random = String(Math.floor(Math.random() * 900) + 100); // 100–999

    return `${companyPart}-${customerPart}-${yy}${mm}-${random}`;
};

onMounted(() => {
    loadCustomers();
    loadProducts();
    loadUnits();
    loadTerms();
    loadConcernCompanies();
});



watch(
    () => [form.quotation_for, form.customer_id],
    () => {
        if (autoGenerateQuotationNumber.value) {
            form.invoice_number = generateQuotationNumber();
        }
    }
);
</script>

<style scoped>
.terms-panel {
    border: 1px solid #e0e6ed;
    border-radius: 10px;
    background: #fff;
    overflow: hidden;
}

.terms-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 18px;
    background: linear-gradient(90deg, #f5f8ff, #ffffff);
    border-bottom: 1px solid #e8edf5;
}

.terms-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #e8f0fe;
    color: #0d47a1;
    font-size: 1rem;
}

.terms-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.terms-count {
    font-size: 0.78rem;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 999px;
    background: #eef2f7;
    color: #52606d;
}

.terms-count.has-selection {
    background: #e8f5e9;
    color: #1b5e20;
}

.terms-link-btn {
    border: 0;
    background: none;
    padding: 0;
    font-size: 0.8rem;
    font-weight: 600;
    color: #0d47a1;
    cursor: pointer;
}

.terms-link-btn:disabled {
    opacity: 0.45;
    cursor: default;
}

.terms-link-btn.text-danger {
    color: #c62828 !important;
}

.terms-list {
    max-height: 300px;
    overflow-y: auto;
    padding: 6px 18px 10px;
}

.term-row {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin: 0;
    padding: 9px 34px 9px 4px;
    border-bottom: 1px solid #eef2f7;
    cursor: pointer;
    transition: background 0.15s ease;
}

.term-row:last-child {
    border-bottom: 0;
}

.term-row:hover {
    background: #f8fbff;
}

.term-row.selected {
    background: #f3f7ff;
}

.term-row:has(.term-checkbox:focus-visible) {
    outline: 2px solid #0d47a1;
    outline-offset: -2px;
    border-radius: 4px;
}

.term-checkbox {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.term-star {
    flex: 0 0 auto;
    color: #0d47a1;
    opacity: 0.4;
    font-size: 0.7rem;
    line-height: 1.85;
    transition: opacity 0.15s;
}

.term-row.selected .term-star {
    opacity: 1;
}

.term-copy {
    font-size: 0.86rem;
    line-height: 1.5;
    color: #37474f;
    padding-top: 1px;
    word-break: break-word;
}

.term-row.selected .term-copy {
    color: #0d3b8e;
    font-weight: 500;
}

.term-tick {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    width: 18px;
    height: 18px;
    border-radius: 50%;
    border: 1px solid #cfd8e3;
    background: #fff;
    color: transparent;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.6rem;
    transition: all 0.15s;
}

.term-row.selected .term-tick {
    background: #0d47a1;
    border-color: #0d47a1;
    color: #fff;
}

.terms-loading,
.terms-empty {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 28px;
    color: #78909c;
    font-size: 0.85rem;
}

.terms-empty i {
    font-size: 1.1rem;
}

@media (max-width: 575.98px) {
    .terms-panel-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .terms-list {
        padding: 4px 12px 8px;
    }
}
</style>