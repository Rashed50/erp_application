import axios from 'axios'
import Swal from 'sweetalert2'
import { toast } from 'vue3-toastify'
import { t } from '@/i18n'

// Shared "Permanent Delete" action for approvable records. Only a pending
// record (no approved_at) can be removed for good; approved ones keep the
// normal soft delete. `baseUrl` is the resource URL (e.g. '/api/customers');
// `onDeleted` refreshes the list after a successful delete.
export function usePermanentDelete(baseUrl, onDeleted) {
    const permanentDelete = async (item, label = 'record') => {
        const result = await Swal.fire({
            title: t('permanentDelete.title', { label: t(label) }),
            text: t('permanentDelete.text'),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: t('permanentDelete.confirm'),
            cancelButtonText: t('common.cancel'),
        })

        if (!result.isConfirmed) return

        try {
            const resp = await axios.delete(`${baseUrl}/${item.id}/permanent`)
            if (resp.data.success) {
                toast.success(resp.data.message)
                onDeleted()
            }
        } catch (e) {
            // Approved or still referenced (422), or missing the delete permission (403).
            const errors = e.response?.data?.data
            toast.error(errors?.approval?.[0] || e.response?.data?.message || t('permanentDelete.failed'))
        }
    }

    return { permanentDelete }
}
