<template lang="html">
    <v-card elevation="2" class="rounded-lg overflow-hidden">
        <div class="bg-blue-darken-4 px-4 py-3 d-flex align-items-center">
            <v-icon color="white" class="me-2">mdi-briefcase-clock-outline</v-icon>
            <h5 class="mb-0 text-white font-weight-bold">{{ $t('Working Setting') }}</h5>
        </div>

        <v-card-text class="p-4 p-md-5">
            <div v-if="loading" class="py-4 text-center">
                <v-progress-linear indeterminate color="primary"></v-progress-linear>
                {{ $t('Loading...') }}
            </div>

            <form v-else @submit.prevent="handleSubmit">
                <div class="row g-4">
                    <div class="col-12">
                        <h6 class="text-blue-darken-4 fw-bold border-bottom pb-2 mb-3">
                            <i class="fas fa-clock me-2"></i>{{ $t('Office Hours') }}
                        </h6>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ $t('Office Start Time') }} <span class="text-danger">*</span></label>
                        <input type="time" v-model="form.default_shift_start" class="form-control" required />
                        <small v-if="errors.default_shift_start" class="text-danger d-block">{{ errors.default_shift_start }}</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ $t('Office End Time') }} <span class="text-danger">*</span></label>
                        <input type="time" v-model="form.default_shift_end" class="form-control" required />
                        <small v-if="errors.default_shift_end" class="text-danger d-block">{{ errors.default_shift_end }}</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">{{ $t('Break Minutes') }} <span class="text-danger">*</span></label>
                        <input type="number" min="0" max="720" v-model.number="form.default_break_minutes"
                            class="form-control" required />
                        <small class="text-muted">{{ $t('Only deducted when the employee works 5 hours or more.') }}</small>
                        <small v-if="errors.default_break_minutes" class="text-danger d-block">{{ errors.default_break_minutes }}</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">{{ $t('Standard Work Hours') }} <span class="text-danger">*</span></label>
                        <input type="number" min="0" max="24" step="0.01" v-model.number="form.standard_work_hours"
                            class="form-control" required />
                        <small v-if="errors.standard_work_hours" class="text-danger d-block">{{ errors.standard_work_hours }}</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">{{ $t('Overtime Threshold (Hours)') }} <span class="text-danger">*</span></label>
                        <input type="number" min="0" max="24" step="0.01" v-model.number="form.overtime_threshold_hours"
                            class="form-control" required />
                        <small v-if="errors.overtime_threshold_hours" class="text-danger d-block">{{ errors.overtime_threshold_hours }}</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ $t('Late Grace Minutes') }}</label>
                        <input type="number" min="0" max="720" v-model.number="form.late_grace_minutes"
                            class="form-control" />
                        <small v-if="errors.late_grace_minutes" class="text-danger d-block">{{ errors.late_grace_minutes }}</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ $t('Early Leave Grace Minutes') }}</label>
                        <input type="number" min="0" max="720" v-model.number="form.early_leave_grace_minutes"
                            class="form-control" />
                        <small v-if="errors.early_leave_grace_minutes" class="text-danger d-block">{{ errors.early_leave_grace_minutes }}</small>
                    </div>

                    <div class="col-12 mt-4">
                        <h6 class="text-blue-darken-4 fw-bold border-bottom pb-2 mb-3">
                            <i class="fas fa-calendar-week me-2"></i>{{ $t('Weekly Off Days') }}
                        </h6>
                        <div class="d-flex flex-wrap gap-3">
                            <div v-for="day in weekDays" :key="day" class="form-check">
                                <input class="form-check-input" type="checkbox" :id="`weekend_${day}`"
                                    :value="day" v-model="form.weekend_days" />
                                <label class="form-check-label" :for="`weekend_${day}`">{{ $t(day) }}</label>
                            </div>
                        </div>
                        <small v-if="errors.weekend_days" class="text-danger d-block">{{ errors.weekend_days }}</small>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <v-divider class="mb-4"></v-divider>
                        <v-btn type="submit" size="large" color="blue-darken-4"
                            class="px-8 rounded-pill shadow-lg" :loading="isSubmitting">
                            <v-icon start>mdi-check-circle</v-icon>
                            {{ $t('Save Settings') }}
                        </v-btn>
                    </div>
                </div>
            </form>
        </v-card-text>
    </v-card>
</template>

<script setup>
import axios from 'axios'
import { toast } from 'vue3-toastify'
import { t } from '@/i18n'

const weekDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']

const form = reactive({
    default_shift_start: '08:00',
    default_shift_end: '18:00',
    default_break_minutes: 60,
    standard_work_hours: 9,
    overtime_threshold_hours: 9,
    late_grace_minutes: 10,
    early_leave_grace_minutes: 5,
    weekend_days: ['Friday', 'Saturday'],
})
const errors = reactive({})
const loading = ref(true)
const isSubmitting = ref(false)

const clearErrors = () => {
    for (const key in errors) delete errors[key]
}

const fillForm = (data) => {
    Object.assign(form, {
        default_shift_start: data.default_shift_start ?? '08:00',
        default_shift_end: data.default_shift_end ?? '18:00',
        default_break_minutes: Number(data.default_break_minutes ?? 60),
        standard_work_hours: Number(data.standard_work_hours ?? 9),
        overtime_threshold_hours: Number(data.overtime_threshold_hours ?? 9),
        late_grace_minutes: Number(data.late_grace_minutes ?? 0),
        early_leave_grace_minutes: Number(data.early_leave_grace_minutes ?? 0),
        weekend_days: Array.isArray(data.weekend_days) ? [...data.weekend_days] : ['Friday', 'Saturday'],
    })
}

const fetchSettings = async () => {
    loading.value = true
    try {
        const { data } = await axios.get('/api/attendance/settings')
        fillForm(data.data ?? {})
    } catch (err) {
        toast.error(err.response?.data?.message || t('Failed to load attendance settings.'))
    } finally {
        loading.value = false
    }
}

const handleSubmit = async () => {
    clearErrors()
    isSubmitting.value = true
    try {
        const { data } = await axios.put('/api/attendance/settings', {
            ...form,
            weekend_days: [...form.weekend_days],
        })
        if (data.success) {
            fillForm(data.data ?? form)
            toast.success(data.message || t('Attendance settings updated successfully.'))
        }
    } catch (err) {
        if (err.response?.status === 422) {
            const responseErrors = err.response.data.data || {}
            for (const key in responseErrors) {
                errors[key] = Array.isArray(responseErrors[key])
                    ? responseErrors[key][0]
                    : responseErrors[key]
            }
            return
        }
        toast.error(err.response?.data?.message || t('Failed to update attendance settings.'))
    } finally {
        isSubmitting.value = false
    }
}

onMounted(fetchSettings)
</script>
