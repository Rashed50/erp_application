<template lang="html">
    <v-card elevation="2" class="rounded-lg overflow-hidden">
        <div class="bg-blue-darken-4 px-4 py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center">
                <v-icon color="white" class="me-2">mdi-calendar-star</v-icon>
                <h5 class="mb-0 text-white font-weight-bold">{{ $t('Set Holidays') }}</h5>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <v-btn size="small" color="white" variant="outlined" class="text-none"
                    :disabled="!canManage" @click="openImport">
                    <v-icon start size="18">mdi-file-upload-outline</v-icon>
                    {{ $t('Import CSV') }}
                </v-btn>
                <v-btn size="small" color="white" variant="flat" class="text-none"
                    :disabled="!canManage" @click="openCreate">
                    <v-icon start size="18">mdi-plus</v-icon>
                    {{ $t('Add Holiday') }}
                </v-btn>
            </div>
        </div>

        <v-card-text class="p-4 p-md-5">
            <p class="text-muted small mb-4">
                {{ $t('Holidays mark non-working days. Work performed on a holiday can later be counted as overtime.') }}
            </p>

            <div v-if="!canManage" class="alert alert-warning py-2">
                {{ $t('You need the settings update permission to manage holidays.') }}
            </div>

            <div class="row g-2 mb-4">
                <div class="col-md-2">
                    <label class="form-label custom-label">{{ $t('Year') }}</label>
                    <select v-model.number="filters.year" class="form-select custom-input" @change="loadHolidays">
                        <option v-for="year in years" :key="year" :value="year">{{ year }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label custom-label">{{ $t('Type') }}</label>
                    <select v-model="filters.holiday_type" class="form-select custom-input" @change="loadHolidays">
                        <option value="">{{ $t('All Types') }}</option>
                        <option value="public">{{ $t('Public') }}</option>
                        <option value="company">{{ $t('Company') }}</option>
                        <option value="project">{{ $t('Project') }}</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label custom-label">{{ $t('Search') }}</label>
                    <input type="text" v-model="filters.search" class="form-control custom-input"
                        :placeholder="$t('Search holidays by name')" @keyup.enter="loadHolidays">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-primary w-100" @click="loadHolidays">
                        {{ $t('Search') }}
                    </button>
                </div>
            </div>

            <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-3"></v-progress-linear>

            <div v-else-if="!holidays.length" class="text-center text-muted py-5">
                <v-icon size="44" class="mb-2">mdi-calendar-remove-outline</v-icon>
                <p class="mb-0">{{ $t('No holidays found for the selected filters.') }}</p>
            </div>

            <div v-else class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th style="width: 55px;">#</th>
                            <th style="width: 130px;">{{ $t('Holiday Date') }}</th>
                            <th>{{ $t('Name') }}</th>
                            <th style="width: 110px;">{{ $t('Type') }}</th>
                            <th>{{ $t('Work Order') }}</th>
                            <th style="width: 90px;" class="text-center">{{ $t('Paid Holiday') }}</th>
                            <th>{{ $t('Notes') }}</th>
                            <th style="width: 120px;" class="text-center">{{ $t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(holiday, index) in holidays" :key="holiday.id">
                            <td>{{ index + 1 }}</td>
                            <td>{{ formatDate(holiday.holiday_date) }}</td>
                            <td><strong>{{ holiday.name }}</strong></td>
                            <td>
                                <span class="badge" :class="typeClass(holiday.holiday_type)">
                                    {{ typeLabel(holiday.holiday_type) }}
                                </span>
                            </td>
                            <td>
                                <span v-if="holiday.project">
                                    {{ holiday.project.work_order_no }} — {{ holiday.project.work_title }}
                                </span>
                                <span v-else class="text-muted">-</span>
                            </td>
                            <td class="text-center">
                                <span class="badge" :class="holiday.is_paid ? 'bg-success' : 'bg-secondary'">
                                    {{ holiday.is_paid ? $t('Paid Holiday') : $t('Unpaid Holiday') }}
                                </span>
                            </td>
                            <td>{{ holiday.notes || '-' }}</td>
                            <td class="text-center">
                                <v-btn icon size="small" variant="text" color="blue-darken-4"
                                    :disabled="!canManage" @click="openEdit(holiday)">
                                    <v-icon size="18">mdi-pencil</v-icon>
                                </v-btn>
                                <v-btn icon size="small" variant="text" color="error"
                                    :disabled="!canManage" @click="confirmDelete(holiday)">
                                    <v-icon size="18">mdi-delete</v-icon>
                                </v-btn>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </v-card-text>

        <!-- Add / edit dialog -->
        <v-dialog v-model="dialogOpen" max-width="640" persistent>
            <v-card>
                <v-card-title class="bg-blue-darken-4 text-white px-4 py-3">
                    {{ editing ? $t('Edit Holiday') : $t('Add Holiday') }}
                </v-card-title>
                <v-card-text class="pt-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label custom-label">
                                {{ $t('Holiday Date') }} <span class="text-danger">*</span>
                            </label>
                            <input type="date" v-model="form.holiday_date" class="form-control custom-input">
                            <small v-if="errors.holiday_date" class="text-danger d-block">{{ errors.holiday_date }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label custom-label">
                                {{ $t('Name') }} <span class="text-danger">*</span>
                            </label>
                            <input type="text" v-model="form.name" class="form-control custom-input"
                                :placeholder="$t('Enter holiday name')">
                            <small v-if="errors.name" class="text-danger d-block">{{ errors.name }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label custom-label">{{ $t('Type') }}</label>
                            <select v-model="form.holiday_type" class="form-select custom-input" @change="onTypeChange">
                                <option value="public">{{ $t('Public') }}</option>
                                <option value="company">{{ $t('Company') }}</option>
                                <option value="project">{{ $t('Project') }}</option>
                            </select>
                            <small v-if="errors.holiday_type" class="text-danger d-block">{{ errors.holiday_type }}</small>
                        </div>
                        <div class="col-md-6" v-if="form.holiday_type === 'project'">
                            <label class="form-label custom-label">
                                {{ $t('Work Order') }} <span class="text-danger">*</span>
                            </label>
                            <select v-model.number="form.project_id" class="form-select custom-input">
                                <option :value="null">{{ $t('Select work order') }}</option>
                                <option v-for="workOrder in workOrders" :key="workOrder.id" :value="workOrder.id">
                                    {{ workOrder.work_order_no }} — {{ workOrder.work_title }}
                                </option>
                            </select>
                            <small v-if="errors.project_id" class="text-danger d-block">{{ errors.project_id }}</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label custom-label">{{ $t('Notes') }}</label>
                            <textarea v-model="form.notes" class="form-control custom-input" rows="2"
                                :placeholder="$t('Optional notes')"></textarea>
                            <small v-if="errors.notes" class="text-danger d-block">{{ errors.notes }}</small>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="holiday_is_paid" v-model="form.is_paid">
                                <label class="form-check-label" for="holiday_is_paid">{{ $t('Paid Holiday') }}</label>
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

        <!-- CSV import dialog -->
        <v-dialog v-model="importOpen" max-width="640" persistent>
            <v-card>
                <v-card-title class="bg-blue-darken-4 text-white px-4 py-3">
                    {{ $t('Import CSV') }}
                </v-card-title>
                <v-card-text class="pt-4">
                    <p class="mb-2">
                        {{ $t('The CSV must have the columns: holiday_date, name, holiday_type, is_paid, notes, work_order_no.') }}
                    </p>
                    <p class="text-muted small mb-3">
                        {{ $t('holiday_type is public, company or project. work_order_no is required for project holidays.') }}
                    </p>

                    <button type="button" class="btn btn-link p-0 mb-3" @click="downloadSample">
                        {{ $t('Download sample CSV') }}
                    </button>

                    <div>
                        <label class="form-label custom-label">{{ $t('Choose CSV file') }}</label>
                        <input ref="importInput" type="file" class="form-control custom-input"
                            accept=".csv,text/csv" @change="onImportFile">
                    </div>

                    <div v-if="importResult" class="alert alert-info mt-3 mb-0">
                        <div class="fw-bold mb-1">{{ $t('Import result') }}</div>
                        <div>
                            {{ $t('Imported') }}: {{ importResult.imported }} ·
                            {{ $t('Skipped') }}: {{ importResult.skipped }} ·
                            {{ $t('Failed') }}: {{ importResult.failed }}
                        </div>
                        <ul v-if="importResult.errors.length" class="mb-0 mt-2 small">
                            <li v-for="(error, index) in importResult.errors" :key="index">
                                {{ $t('Line {line}: {message}', { line: error.line, message: error.message }) }}
                            </li>
                        </ul>
                    </div>
                </v-card-text>
                <v-card-actions class="px-4 pb-3">
                    <v-spacer></v-spacer>
                    <v-btn variant="text" class="text-none" @click="closeImport">{{ $t('Close') }}</v-btn>
                    <v-btn color="blue-darken-4" variant="flat" class="text-none" :loading="importing"
                        :disabled="importing" @click="runImport">
                        {{ importing ? $t('Importing...') : $t('Import') }}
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

const holidays = ref([])
const years = ref([])
const loading = ref(false)
const saving = ref(false)

const filters = reactive({
    year: new Date().getFullYear(),
    holiday_type: '',
    search: '',
})

const workOrders = ref([])
const workOrdersLoaded = ref(false)

const dialogOpen = ref(false)
const editing = ref(null)
const errors = reactive({})

const emptyForm = () => ({
    holiday_date: '',
    name: '',
    holiday_type: 'public',
    project_id: null,
    is_paid: true,
    notes: '',
})
const form = reactive(emptyForm())

const importOpen = ref(false)
const importing = ref(false)
const importFile = ref(null)
const importInput = ref(null)
const importResult = ref(null)

const clearErrors = () => {
    for (const key in errors) delete errors[key]
}

const loadHolidays = async () => {
    loading.value = true
    try {
        const { data } = await axios.get('/api/attendance/holidays', {
            params: {
                year: filters.year || undefined,
                holiday_type: filters.holiday_type || undefined,
                search: filters.search || undefined,
            },
        })
        holidays.value = data.data?.holidays ?? []
        years.value = data.data?.years ?? []

        if (!years.value.includes(filters.year) && years.value.length) {
            filters.year = years.value[0]
        }
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to load holidays.'))
    } finally {
        loading.value = false
    }
}

const loadWorkOrders = async () => {
    if (workOrdersLoaded.value) return

    try {
        const { data } = await axios.get('/api/work-orders/options')
        workOrders.value = data.data ?? []
        workOrdersLoaded.value = true
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to load work orders.'))
    }
}

const openCreate = () => {
    editing.value = null
    Object.assign(form, emptyForm())
    clearErrors()
    dialogOpen.value = true
}

const openEdit = (holiday) => {
    editing.value = holiday
    Object.assign(form, {
        holiday_date: holiday.holiday_date ?? '',
        name: holiday.name ?? '',
        holiday_type: holiday.holiday_type ?? 'public',
        project_id: holiday.project_id ?? null,
        is_paid: !!holiday.is_paid,
        notes: holiday.notes ?? '',
    })
    clearErrors()

    if (form.holiday_type === 'project') {
        loadWorkOrders()
    }

    dialogOpen.value = true
}

const onTypeChange = () => {
    if (form.holiday_type !== 'project') {
        form.project_id = null
    } else {
        loadWorkOrders()
    }
}

const closeDialog = () => {
    dialogOpen.value = false
    editing.value = null
}

const save = async () => {
    clearErrors()

    if (!form.holiday_date) {
        errors.holiday_date = t('The holiday date field is required.')
        return
    }

    if (!form.name) {
        errors.name = t('The name field is required.')
        return
    }

    if (form.holiday_type === 'project' && !form.project_id) {
        errors.project_id = t('The work order field is required.')
        return
    }

    saving.value = true

    try {
        const payload = {
            holiday_date: form.holiday_date,
            name: form.name,
            holiday_type: form.holiday_type,
            project_id: form.holiday_type === 'project' ? form.project_id : null,
            is_paid: form.is_paid ? 1 : 0,
            notes: form.notes || null,
        }

        const { data } = editing.value
            ? await axios.put(`/api/attendance/holidays/${editing.value.id}`, payload)
            : await axios.post('/api/attendance/holidays', payload)

        if (data.success) {
            toast.success(data.message)
            closeDialog()
            await loadHolidays()
        }
    } catch (err) {
        if (err.response?.status === 422) {
            const responseErrors = err.response.data.data
            for (const key in responseErrors) {
                errors[key] = responseErrors[key].join(' ')
            }
        } else {
            toast.error(err.response?.data?.message || t('An error occurred while saving.'))
        }
    } finally {
        saving.value = false
    }
}

const confirmDelete = async (holiday) => {
    const result = await Swal.fire({
        title: t('Are you sure?'),
        text: t('Delete holiday "{name}"?', { name: holiday.name }),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Yes, delete'),
        cancelButtonText: t('Cancel'),
    })

    if (!result.isConfirmed) return

    try {
        const { data } = await axios.delete(`/api/attendance/holidays/${holiday.id}`)
        if (data.success) {
            toast.success(data.message)
            await loadHolidays()
        }
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to delete holiday.'))
    }
}

const openImport = () => {
    importFile.value = null
    importResult.value = null
    if (importInput.value) importInput.value.value = ''
    importOpen.value = true
}

const closeImport = () => {
    importOpen.value = false
}

const onImportFile = (event) => {
    importFile.value = event.target.files[0] ?? null
}

const runImport = async () => {
    if (!importFile.value) {
        toast.error(t('Please choose a CSV file.'))
        return
    }

    importing.value = true

    try {
        const payload = new FormData()
        payload.append('file', importFile.value)

        const { data } = await axios.post('/api/attendance/holidays/import', payload)
        importResult.value = data.data
        toast.success(data.message)
        await loadHolidays()
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to import holidays.'))
    } finally {
        importing.value = false
    }
}

const downloadSample = () => {
    const csv = 'holiday_date,name,holiday_type,is_paid,notes,work_order_no\n'
        + '2026-02-21,Language Martyrs\' Day,public,1,,\n'
        + '2026-03-26,Independence Day,public,1,,\n'

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = 'holidays-sample.csv'
    link.click()
    URL.revokeObjectURL(url)
}

const typeLabels = {
    public: 'Public',
    company: 'Company',
    project: 'Project',
}

const typeLabel = (type) => t(typeLabels[type] ?? type)

const typeClass = (type) => ({
    public: 'bg-primary',
    company: 'bg-info',
    project: 'bg-warning text-dark',
}[type] ?? 'bg-secondary')

const formatDate = (date) => {
    if (!date) return '-'

    const parsed = new Date(`${date}T00:00:00`)

    return parsed.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: '2-digit' })
}

onMounted(loadHolidays)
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
