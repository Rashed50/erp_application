<template lang="html">
    <v-card elevation="2" class="rounded-lg overflow-hidden">
        <div class="bg-blue-darken-4 px-4 py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <v-icon color="white" class="me-2">mdi-office-building-cog</v-icon>
                <h5 class="mb-0 text-white font-weight-bold">{{ $t('Concern Companies') }}</h5>
            </div>
            <v-btn size="small" color="white" variant="flat" class="text-none"
                :disabled="!canManage" @click="openCreate">
                <v-icon start size="18">mdi-plus</v-icon>
                {{ $t('Add Concern Company') }}
            </v-btn>
        </div>

        <v-card-text class="p-4 p-md-5">
            <p class="text-muted small mb-4">
                {{ $t('These are the companies that appear in the "Quotation For" dropdown on quotations.') }}
            </p>

            <div v-if="!canManage" class="alert alert-warning py-2">
                {{ $t('You need the settings update permission to manage concern companies.') }}
            </div>

            <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-3"></v-progress-linear>

            <div v-else-if="!companies.length" class="text-center text-muted py-5">
                <v-icon size="44" class="mb-2">mdi-office-building-outline</v-icon>
                <p class="mb-0">{{ $t('No concern companies yet.') }}</p>
            </div>

            <div v-else class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th style="width: 70px;">{{ $t('Logo') }}</th>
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
                                <img v-if="company.logo_url" :src="company.logo_url" alt="logo"
                                    style="max-height: 36px; max-width: 64px; object-fit: contain;" />
                                <span v-else class="text-muted small">-</span>
                            </td>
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
                    {{ editing ? $t('Edit Concern Company') : $t('Add Concern Company') }}
                </v-card-title>
                <v-card-text class="pt-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label custom-label">{{ $t('Name') }} <span class="text-danger">*</span></label>
                            <input type="text" v-model="form.name" class="form-control custom-input"
                                :placeholder="$t('Enter concern company name')">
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
                            <label class="form-label custom-label">{{ $t('Logo') }}</label>
                            <div class="d-flex align-items-center gap-3">
                                <div class="logo-preview border rounded bg-light d-flex align-items-center justify-content-center">
                                    <img v-if="logoPreview" :src="logoPreview" alt="logo"
                                        style="max-height: 46px; max-width: 110px; object-fit: contain;" />
                                    <span v-else class="text-muted small">{{ $t('No logo') }}</span>
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" ref="logoInput" class="form-control custom-input"
                                        accept=".jpg,.jpeg,.png,.webp,.svg" @change="onLogoChange">
                                    <small class="text-muted">{{ $t('JPG, PNG, WEBP or SVG, max 2MB.') }}</small>
                                    <div>
                                        <v-btn v-if="logoPreview" size="small" variant="text" color="error"
                                            class="text-none px-0" @click="removeLogo">
                                            {{ $t('Remove logo') }}
                                        </v-btn>
                                    </div>
                                    <small v-if="errors.logo" class="text-danger d-block">{{ errors.logo }}</small>
                                </div>
                            </div>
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
import { objectToFormData } from '@/helpers/objectToFormData'

const { can } = usePermission()
const canManage = computed(() => can(['settings.update']))

const companies = ref([])
const loading = ref(false)
const saving = ref(false)
const dialogOpen = ref(false)
const editing = ref(null)
const errors = reactive({})

const logoInput = ref(null)
const logoFile = ref(null)
const logoPreview = ref('')
const removeLogoFlag = ref(false)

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
        toast.error(err.response?.data?.message || t('Failed to load concern companies.'))
    } finally {
        loading.value = false
    }
}

const openCreate = () => {
    editing.value = null
    Object.assign(form, emptyForm())
    resetLogo()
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
    resetLogo()
    logoPreview.value = company.logo_url ?? ''
    clearErrors()
    dialogOpen.value = true
}

const resetLogo = () => {
    logoFile.value = null
    logoPreview.value = ''
    removeLogoFlag.value = false
    if (logoInput.value) logoInput.value.value = ''
}

const onLogoChange = (event) => {
    const file = event.target.files[0] ?? null
    logoFile.value = file
    removeLogoFlag.value = false
    logoPreview.value = file ? URL.createObjectURL(file) : (editing.value?.logo_url ?? '')
}

const removeLogo = () => {
    logoFile.value = null
    logoPreview.value = ''
    removeLogoFlag.value = true
    if (logoInput.value) logoInput.value.value = ''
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
        const payload = {
            ...form,
            is_active: form.is_active ? 1 : 0,
            remove_logo: removeLogoFlag.value ? 1 : 0,
        }
        if (logoFile.value) payload.logo = logoFile.value

        // A logo upload makes the request multipart; PUT is sent as POST with
        // _method spoofing so PHP parses the multipart body.
        const hasFile = !!logoFile.value
        let data
        if (editing.value) {
            if (hasFile) {
                const { data: resp } = await axios.post(
                    `/api/concern-companies/${editing.value.id}`,
                    objectToFormData({ ...payload, _method: 'PUT' }),
                )
                data = resp
            } else {
                data = (await axios.put(`/api/concern-companies/${editing.value.id}`, payload)).data
            }
        } else if (hasFile) {
            data = (await axios.post('/api/concern-companies', objectToFormData(payload))).data
        } else {
            data = (await axios.post('/api/concern-companies', payload)).data
        }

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
        text: t('Delete concern company "{name}"?', { name: company.name }),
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
        toast.error(err.response?.data?.message || t('Failed to delete concern company.'))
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

.logo-preview {
    width: 130px;
    height: 64px;
    flex: 0 0 auto;
}
</style>
