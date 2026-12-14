<template>
    <v-dialog :model-value="modelValue" @update:model-value="(value) => emit('update:modelValue', value)"
        max-width="1100">
        <v-card>
            <v-card-title class="bg-blue-darken-4 text-white px-4 py-3 d-flex align-items-center justify-content-between">
                <span>{{ $t('Previous Challans') }}</span>
                <v-btn icon size="small" variant="text" color="white" @click="emit('update:modelValue', false)">
                    <v-icon>mdi-close</v-icon>
                </v-btn>
            </v-card-title>

            <v-card-text class="pt-4">
                <div class="d-flex gap-2 mb-3">
                    <input type="text" class="form-control" v-model="filters.search"
                        :placeholder="$t('Search challans')" @keyup.enter="search" />
                    <button type="button" class="btn btn-primary" @click="search">
                        {{ $t('Search') }}
                    </button>
                </div>

                <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-2"></v-progress-linear>

                <div v-else-if="!items.length" class="text-center text-muted py-5">
                    <v-icon size="44" class="mb-2">mdi-file-document-outline</v-icon>
                    <p class="mb-0">{{ $t('No challans found.') }}</p>
                </div>

                <div v-else class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead>
                            <tr>
                                <th style="width: 55px;">SL</th>
                                <th>{{ $t('Challan No') }}</th>
                                <th>{{ $t('Date') }}</th>
                                <th>{{ $t('Customer') }}</th>
                                <th>{{ $t('Work Order') }}</th>
                                <th>{{ $t('Sale') }}</th>
                                <th>{{ $t('Signature By:') }}</th>
                                <th style="width: 140px;" class="text-center">{{ $t('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(challan, index) in items" :key="challan.id">
                                <td class="text-center">
                                    {{ (pagination.page - 1) * (Number(pagination.perPage) || 0) + index + 1 }}
                                </td>
                                <td><strong>{{ challan.challan_number }}</strong></td>
                                <td>{{ dateOnly(challan.issue_date) }}</td>
                                <td>{{ challan.customer_name || '-' }}</td>
                                <td>{{ challan.work_order_no || '-' }}</td>
                                <td>
                                    <span v-if="challan.sale_id" class="badge bg-success">
                                        {{ challan.sale_invoice_number || $t('Sale') }}
                                    </span>
                                    <span v-else class="badge bg-secondary">{{ $t('Draft') }}</span>
                                </td>
                                <td>{{ challan.signature_by || '-' }}</td>
                                <td class="text-center">
                                    <v-btn icon size="small" variant="text" color="blue-darken-4"
                                        :title="$t('Print')" @click="printRow(challan)">
                                        <v-icon size="18">mdi-printer</v-icon>
                                    </v-btn>
                                    <v-btn v-if="can(['sales.delete'])" icon size="small" variant="text"
                                        color="error" :title="$t('Delete')" @click="deleteRow(challan)">
                                        <v-icon size="18">mdi-delete</v-icon>
                                    </v-btn>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <BasePagination v-if="items.length" :current-page="pagination.page" :per-page="pagination.perPage"
                    :total="pagination.total" :last-page="pagination.lastPage"
                    @page-change="changePage" @per-page-change="changePerPage" />
            </v-card-text>
        </v-card>
    </v-dialog>
</template>

<script setup>
import axios from 'axios'
import Swal from 'sweetalert2'
import { toast } from 'vue3-toastify'
import BasePagination from '@/components/common/BasePagination.vue'
import { usePaginatedFetch } from '@/composables/usePaginatedFetch'
import { usePermission } from '@/composables/usePermission'
import { printChallan } from '@/helpers/printChallan'
import { t } from '@/i18n'

const props = defineProps({
    modelValue: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const { can } = usePermission()

const { items, loading, filters, pagination, fetchData, changePage, changePerPage } =
    usePaginatedFetch('/api/challans', { search: '' })

const search = () => {
    pagination.page = 1
    fetchData()
}

watch(() => props.modelValue, (open) => {
    if (open) {
        pagination.page = 1
        fetchData()
    }
})

const dateOnly = (value) => (value ? String(value).slice(0, 10) : '-')

const printRow = async (challan) => {
    try {
        const { data } = await axios.get(`/api/challans/${challan.id}`)
        if (data.success) {
            printChallan(data.data)
        }
    } catch (error) {
        toast.error(error.response?.data?.message || t('Failed to load challans.'))
    }
}

const deleteRow = async (challan) => {
    const result = await Swal.fire({
        title: t('Delete challan {number}?', { number: challan.challan_number }),
        text: t('This action is permanent and cannot be undone.'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Yes, delete permanently'),
        cancelButtonText: t('Cancel'),
        confirmButtonColor: '#d33',
        // SweetAlert defaults below the Vuetify dialog (z-index ~2400), which
        // would put this confirmation behind the Previous Challans modal.
        didOpen: () => {
            Swal.getContainer().style.zIndex = '10000'
        },
    })

    if (!result.isConfirmed) return

    try {
        const { data } = await axios.delete(`/api/challans/${challan.id}`)
        if (data.success) {
            toast.success(data.message)
            await fetchData()
        }
    } catch (error) {
        toast.error(error.response?.data?.message || t('Failed to delete challan.'))
    }
}
</script>
