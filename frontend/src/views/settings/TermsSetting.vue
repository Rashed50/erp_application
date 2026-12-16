<template lang="html">
    <v-card elevation="2" class="rounded-lg overflow-hidden">
        <div class="bg-blue-darken-4 px-4 py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <v-icon color="white" class="me-2">mdi-file-document-outline</v-icon>
                <h5 class="mb-0 text-white font-weight-bold">{{ $t('Quotation T&C') }}</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <v-btn size="small" color="white" variant="flat" class="text-none"
                    :disabled="!canManage" @click="openCreate">
                    <v-icon start size="18">mdi-plus</v-icon>
                    {{ $t('Add Term') }}
                </v-btn>
                <v-btn v-if="closable" icon size="small" color="white" variant="text"
                    @click="emit('close')">
                    <v-icon>mdi-close</v-icon>
                </v-btn>
            </div>
        </div>

        <v-card-text class="p-4 p-md-5">
            <p class="text-muted small mb-4">
                {{ $t('These terms appear as selectable checkboxes on the quotation form and are printed with the quotation.') }}
            </p>

            <div v-if="!canManage" class="alert alert-warning py-2">
                {{ $t('You need the settings update permission to manage terms and conditions.') }}
            </div>

            <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-3"></v-progress-linear>

            <div v-else-if="!terms.length" class="text-center text-muted py-5">
                <v-icon size="44" class="mb-2">mdi-file-document-outline</v-icon>
                <p class="mb-1">{{ $t('No terms and conditions yet.') }}</p>
                <small>{{ $t('Add your first term so it can be selected on quotations.') }}</small>
            </div>

            <div v-else class="table-responsive">
                <table class="table table-bordered align-middle term-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;" class="text-center">{{ $t('#') }}</th>
                            <th>{{ $t('Term') }}</th>
                            <th style="width: 110px;" class="text-center">{{ $t('Status') }}</th>
                            <th style="width: 170px;" class="text-center">{{ $t('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(term, index) in terms" :key="term.id">
                            <td class="text-center text-muted">{{ index + 1 }}</td>
                            <td>
                                <span class="term-text" :class="{ 'text-muted': !term.is_active }">{{ term.text }}</span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="status-pill" :class="term.is_active ? 'is-active' : 'is-inactive'"
                                    :disabled="!canManage" :title="$t('Toggle status')" @click="toggleStatus(term)">
                                    <span class="status-dot"></span>
                                    {{ term.is_active ? $t('Active') : $t('Inactive') }}
                                </button>
                            </td>
                            <td class="text-center">
                                <v-btn icon size="small" variant="text" color="blue-darken-4"
                                    :disabled="!canManage || index === 0 || reordering" @click="move(index, -1)">
                                    <v-icon size="18">mdi-arrow-up</v-icon>
                                </v-btn>
                                <v-btn icon size="small" variant="text" color="blue-darken-4"
                                    :disabled="!canManage || index === terms.length - 1 || reordering" @click="move(index, 1)">
                                    <v-icon size="18">mdi-arrow-down</v-icon>
                                </v-btn>
                                <v-btn icon size="small" variant="text" color="blue-darken-4"
                                    :disabled="!canManage" @click="openEdit(term)">
                                    <v-icon size="18">mdi-pencil</v-icon>
                                </v-btn>
                                <v-btn icon size="small" variant="text" color="error"
                                    :disabled="!canManage" @click="confirmDelete(term)">
                                    <v-icon size="18">mdi-delete</v-icon>
                                </v-btn>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <small v-if="terms.length" class="text-muted d-block mt-2">
                {{ $t('Use the arrow buttons to change the order terms appear on the quotation.') }}
            </small>
        </v-card-text>

        <!-- Add / edit dialog -->
        <v-dialog v-model="dialogOpen" max-width="600" persistent>
            <v-card>
                <v-card-title class="bg-blue-darken-4 text-white px-4 py-3">
                    {{ editing ? $t('Edit Term') : $t('Add Term') }}
                </v-card-title>
                <v-card-text class="pt-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label custom-label">
                                {{ $t('Term') }} <span class="text-danger">*</span>
                            </label>
                            <textarea v-model="form.text" class="form-control custom-input" rows="3" maxlength="255"
                                :placeholder="$t('e.g. Payment must be made within 30 days of the invoice date.')"></textarea>
                            <div class="d-flex justify-content-between mt-1">
                                <small v-if="errors.text" class="text-danger">{{ errors.text }}</small>
                                <small class="text-muted ms-auto">{{ form.text.length }}/255</small>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="term_is_active" v-model="form.is_active">
                                <label class="form-check-label" for="term_is_active">
                                    {{ $t('Show this term on new quotations') }}
                                </label>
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

defineProps({
    closable: { type: Boolean, default: false },
})

const emit = defineEmits(['close'])

const { can } = usePermission()
const canManage = computed(() => can(['settings.update']))

const terms = ref([])
const loading = ref(false)
const saving = ref(false)
const reordering = ref(false)
const dialogOpen = ref(false)
const editing = ref(null)
const errors = reactive({})

const emptyForm = () => ({
    text: '',
    is_active: true,
})
const form = reactive(emptyForm())

const clearErrors = () => {
    for (const key in errors) delete errors[key]
}

const loadTerms = async () => {
    loading.value = true
    try {
        const { data } = await axios.get('/api/quotation-terms')
        terms.value = data.data?.terms ?? []
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to load terms and conditions.'))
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

const openEdit = (term) => {
    editing.value = term
    Object.assign(form, {
        text: term.text ?? '',
        is_active: !!term.is_active,
    })
    clearErrors()
    dialogOpen.value = true
}

const closeDialog = () => {
    dialogOpen.value = false
    editing.value = null
}

const save = async () => {
    if (!form.text.trim()) {
        errors.text = t('The term field is required.')
        return
    }

    saving.value = true
    clearErrors()

    try {
        const payload = {
            text: form.text.trim(),
            is_active: form.is_active,
        }
        const { data } = editing.value
            ? await axios.put(`/api/quotation-terms/${editing.value.id}`, payload)
            : await axios.post('/api/quotation-terms', payload)

        if (data.success) {
            toast.success(data.message)
            closeDialog()
            await loadTerms()
        }
    } catch (err) {
        if (err.response?.status === 422) {
            const validationErrors = err.response.data.data
            for (const key in validationErrors) {
                errors[key] = validationErrors[key].join(' ')
            }
        } else {
            toast.error(err.response?.data?.message || t('An error occurred while saving.'))
        }
    } finally {
        saving.value = false
    }
}

const toggleStatus = async (term) => {
    const nextStatus = !term.is_active
    term.is_active = nextStatus

    try {
        const { data } = await axios.patch(`/api/quotation-terms/${term.id}/status`, { status: nextStatus })
        term.is_active = data.data?.is_active ?? nextStatus
        toast.success(data.message)
    } catch (err) {
        term.is_active = !nextStatus
        toast.error(err.response?.data?.message || t('Failed to update the term status.'))
    }
}

const move = async (index, direction) => {
    const target = index + direction
    if (target < 0 || target >= terms.value.length || reordering.value) return

    const reordered = [...terms.value]
    ;[reordered[index], reordered[target]] = [reordered[target], reordered[index]]
    terms.value = reordered

    reordering.value = true
    try {
        const { data } = await axios.post('/api/quotation-terms/reorder', {
            ordered_ids: reordered.map((term) => term.id),
        })
        terms.value = data.data?.terms ?? reordered
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to reorder the terms.'))
        await loadTerms()
    } finally {
        reordering.value = false
    }
}

const confirmDelete = async (term) => {
    const result = await Swal.fire({
        title: t('Are you sure?'),
        text: t('Delete the term "{text}"? Quotations that already include it keep the printed text.', { text: term.text }),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Yes, delete'),
        cancelButtonText: t('Cancel'),
    })

    if (!result.isConfirmed) return

    try {
        const { data } = await axios.delete(`/api/quotation-terms/${term.id}`)
        if (data.success) {
            toast.success(data.message)
            await loadTerms()
        }
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to delete the term.'))
    }
}

onMounted(loadTerms)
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

.term-table td {
    vertical-align: middle;
}

.term-text {
    line-height: 1.5;
    white-space: pre-wrap;
    word-break: break-word;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: 1px solid transparent;
    border-radius: 999px;
    padding: 3px 10px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    cursor: pointer;
    transition: all 0.2s;
}

.status-pill:disabled {
    cursor: default;
    opacity: 0.8;
}

.status-pill.is-active {
    color: #1b5e20;
    background: #e8f5e9;
    border-color: #a5d6a7;
}

.status-pill.is-inactive {
    color: #616161;
    background: #f5f5f5;
    border-color: #d6d6d6;
}

.status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
}
</style>
