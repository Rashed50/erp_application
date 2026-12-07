<template lang="html">
    <v-card elevation="2" class="rounded-lg overflow-hidden">
        <div class="bg-blue-darken-4 px-4 py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <v-icon color="white" class="me-2">mdi-office-building-cog</v-icon>
                <h5 class="mb-0 text-white font-weight-bold">{{ $t('Sub Companies') }}</h5>
            </div>
            <v-btn size="small" color="white" variant="flat" class="text-none"
                :disabled="!canManage" @click="openCreate">
                <v-icon start size="18">mdi-plus</v-icon>
                {{ $t('Add Sub Company') }}
            </v-btn>
        </div>

        <v-card-text class="p-4 p-md-5">
            <p class="text-muted small mb-4">
                {{ $t('These are the companies that appear in the "Quotation For" dropdown on quotations.') }}
            </p>

            <div v-if="!canManage" class="alert alert-warning py-2">
                {{ $t('You need the settings update permission to manage sub companies.') }}
            </div>

            <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-3"></v-progress-linear>

            <div v-else-if="!companies.length" class="text-center text-muted py-5">
                <v-icon size="44" class="mb-2">mdi-office-building-outline</v-icon>
                <p class="mb-0">{{ $t('No sub companies yet.') }}</p>
            </div>

            <div v-else class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>{{ $t('Name') }}</th>
                            <th style="width: 90px;">{{ $t('Code') }}</th>
                            <th>{{ $t('Email') }}</th>
                            <th>{{ $t('Phone') }}</th>
                            <th style="width: 100px;" class="text-center">{{ $t('Status') }}</th>
                            <th style="width: 130px;" class="text-center">{{ $t('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(company, index) in companies" :key="company.id">
                            <td>{{ index + 1 }}</td>
                            <td>
                                <strong>{{ company.name }}</strong>
                                <div v-if="company.address" class="text-muted small">{{ company.address }}</div>
                            </td>
                            <td>{{ company.code || '-' }}</td>
                            <td>{{ company.email || '-' }}</td>
                            <td>{{ company.phone || '-' }}</td>
                            <td class="text-center">
                                <span class="badge" :class="company.is_active ? 'bg-success' : 'bg-secondary'">
                                    {{ company.is_active ? $t('Active') : $t('Inactive') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <v-btn icon size="small" variant="text" color="blue-darken-4"
                                    :disabled="!canManage" @click="openEdit(company)">
                                    <v-icon size="18">mdi-pencil</v-icon>
                                </v-btn>
                                <v-btn icon size="small" variant="text" color="error"
                                    :disabled="!canManage" @click="confirmDelete(company)">
                                    <v-icon size="18">mdi-delete</v-icon>
                                </v-btn>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </v-card-text>

        <!-- Add / edit dialog -->
        <v-dialog v-model="dialogOpen" max-width="600" persistent>
            <v-card>
                <v-card-title class="bg-blue-darken-4 text-white px-4 py-3">
                    {{ editing ? $t('Edit Sub Company') : $t('Add Sub Company') }}
                </v-card-title>
                <v-card-text class="pt-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label custom-label">{{ $t('Name') }} <span class="text-danger">*</span></label>
                            <input type="text" v-model="form.name" class="form-control custom-input"
                                :placeholder="$t('Enter sub company name')">
                            <small v-if="errors.name" class="text-danger d-block">{{ errors.name }}</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label custom-label">{{ $t('Code') }}</label>
                            <input type="text" v-model="form.code" class="form-control custom-input" placeholder="ANT">
                            <small v-if="errors.code" class="text-danger d-block">{{ errors.code }}</small>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label custom-label">{{ $t('Email') }}</label>
                            <input type="email" v-model="form.email" class="form-control custom-input"
                                placeholder="info@company.com">
                            <small v-if="errors.email" class="text-danger d-block">{{ errors.email }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label custom-label">{{ $t('Phone') }}</label>
                            <input type="text" v-model="form.phone" class="form-control custom-input"
                                placeholder="01XXXXXXXXX">
                            <small v-if="errors.phone" class="text-danger d-block">{{ errors.phone }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label custom-label">{{ $t('Sort Order') }}</label>
                            <input type="number" min="0" v-model.number="form.sort_order"
                                class="form-control custom-input">
                            <small v-if="errors.sort_order" class="text-danger d-block">{{ errors.sort_order }}</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label custom-label">{{ $t('Address') }}</label>
                            <textarea v-model="form.address" class="form-control custom-input" rows="2"
                                :placeholder="$t('Enter address')"></textarea>
                            <small v-if="errors.address" class="text-danger d-block">{{ errors.address }}</small>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_active" v-model="form.is_active">
                                <label class="form-check-label" for="is_active">{{ $t('Active') }}</label>
                            </div>
                        </div>
                    </div>
                </v-card-text>
                <v-card-actions class="px-4 pb-3">
                    <v-spacer></v-spacer>
                    <v-btn variant="text" class="text-none" @click="closeDialog">{{ $t('Cancel') }}</v-btn>
                    <v-btn color="blue-darken-4" variant="flat" class="text-none" :loading="saving"
                        :disabled="saving" @click="save">
                        {{ $t('Save') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-card>
</template>

<script setup>
import axios from 'axios'
import Swal from 'sweetalert2'
import { toast } from 'vue3-toastify'
import { t } from '@/i18n'
import { usePermission } from '@/composables/usePermission'

const { can } = usePermission()
const canManage = computed(() => can(['settings.update']))

const companies = ref([])
const loading = ref(false)
const saving = ref(false)
const dialogOpen = ref(false)
const editing = ref(null)
const errors = reactive({})

const emptyForm = () => ({
    name: '',
    code: '',
    email: '',
    phone: '',
    address: '',
    sort_order: 0,
    is_active: true,
})
const form = reactive(emptyForm())

const clearErrors = () => {
    for (const key in errors) delete errors[key]
}

const loadCompanies = async () => {
    loading.value = true
    try {
        const { data } = await axios.get('/api/concern-companies')
        companies.value = data.data?.concern_companies ?? []
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to load sub companies.'))
    } finally {
        loading.value = false
    }
}

const openCreate = () => {
    editing.value = null
    Object.assign(form, emptyForm())
    clearErrors()
    dialogOpen.value = true
}

const openEdit = (company) => {
    editing.value = company
    Object.assign(form, {
        name: company.name ?? '',
        code: company.code ?? '',
        email: company.email ?? '',
        phone: company.phone ?? '',
        address: company.address ?? '',
        sort_order: company.sort_order ?? 0,
        is_active: !!company.is_active,
    })
    clearErrors()
    dialogOpen.value = true
}

const closeDialog = () => {
    dialogOpen.value = false
    editing.value = null
}

const save = async () => {
    if (!form.name) {
        errors.name = t('The name field is required.')
        return
    }

    saving.value = true
    clearErrors()

    try {
        const payload = { ...form, is_active: form.is_active ? 1 : 0 }
        const { data } = editing.value
            ? await axios.put(`/api/concern-companies/${editing.value.id}`, payload)
            : await axios.post('/api/concern-companies', payload)

        if (data.success) {
            toast.success(data.message)
            closeDialog()
            await loadCompanies()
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
        saving.value = false
    }
}

const confirmDelete = async (company) => {
    const result = await Swal.fire({
        title: t('Are you sure?'),
        text: t('Delete sub company "{name}"?', { name: company.name }),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Yes, delete'),
        cancelButtonText: t('Cancel'),
    })

    if (!result.isConfirmed) return

    try {
        const { data } = await axios.delete(`/api/concern-companies/${company.id}`)
        if (data.success) {
            toast.success(data.message)
            await loadCompanies()
        }
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to delete sub company.'))
    }
}

onMounted(loadCompanies)
</script>

<style scoped>
.custom-label {
    font-size: 0.85rem;
    font-weight: 700;
    color: #444;
    margin-bottom: 5px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.custom-input {
    border: 1px solid #dce1e6;
    padding: 0.6rem 0.8rem;
    border-radius: 6px;
    transition: all 0.3s;
}

.custom-input:focus {
    border-color: #0d47a1;
    box-shadow: 0 0 0 0.2rem rgba(13, 71, 161, 0.1);
}
</style>
