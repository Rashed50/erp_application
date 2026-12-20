<template>
    <div>
        <!-- Step 1: search  -->
        <v-card style="padding: 15px; margin-top: 15px;">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <div class="d-flex align-items-center gap-2">
                        <label class="mb-0 text-nowrap">{{ $t('Attendance Date:') }}</label>
                        <input type="date" class="form-control" v-model="filters.date" />
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="d-flex align-items-center gap-2">
                        <label class="mb-0 text-nowrap">{{ $t('Shift:') }}</label>
                        <select class="form-select" v-model="filters.shift_id">
                            <option value="">{{ $t('Select Shift') }}</option>
                            <option value="day">{{ $t('Day Shift') }}</option>
                            <option value="night">{{ $t('Night Shift') }}</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-2">
                        <label class="mb-0 text-nowrap">{{ $t('Employee ID :') }}</label>
                        <input type="text" class="form-control" v-model.trim="filters.employee_code"
                            :placeholder="$t('Enter Employee ID')" @keyup.enter="fetchEmployees" />
                    </div>
                </div>

                <div class="col-md-2">
                    <v-btn class="text-none text-white w-100" color="blue-darken-3" rounded="0" variant="flat"
                        :loading="loading" @click="fetchEmployees">
                        <i class="fa-solid fa-search me-1"></i> {{ $t('Search') }}
                    </v-btn>
                </div>
            </div>
        </v-card>

        <!-- Step 2: results & submit -->
        <v-card v-if="hasSearched" style="padding: 10px; margin-top: 15px;">

            <!-- Submit section  -->
            <div v-if="employeesList.length" class="row g-3 align-items-center mb-3">
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-2">
                        <label class="mb-0 text-nowrap">{{ $t('OUT Time:') }}</label>
                        <DateTimeWheelPicker v-model="actionForm.last_punch_at" class="punch-input" />
                    </div>
                </div>

                <!-- Total / selected sits right beside the Submit button -->
                <div class="col-md-8 d-flex justify-content-end align-items-center gap-3">
                    <span class="text-muted small">
                        {{ $t('Total {count} employees', { count: employeesList.length }) }} ·
                        <!-- <strong>{{ $t('{count} selected', { count: selectedEmployeeIds.length }) }}</strong> -->
                    </span>

                    <v-btn class="text-none text-white" color="red-darken-3" rounded="0" variant="flat" size="small"
                        :disabled="!selectedEmployeeIds.length" :loading="previewing" @click="submitBatchOut">
                        <i class="fa-solid fa-check me-1"></i> {{ $t('Submit') }} ({{ selectedEmployeeIds.length }})
                    </v-btn>
                </div>
            </div>

            <div class="table-responsive">
                <v-table class="custom-bordered" density="compact">
                    <thead>
                        <tr>
                            <th class="text-center" width="60">{{ $t('SL') }}</th>
                            <th>{{ $t('Employee ID') }}</th>
                            <th>{{ $t('Name') }}</th>
                            <th>{{ $t('Shift') }}</th>
                            <th>{{ $t('Attendance Date') }}</th>
                            <th>{{ $t('IN Time') }}</th>
                            <th>{{ $t('Status') }}</th>
                            <th class="text-center" width="80">
                                <input type="checkbox" class="form-check-input" :checked="allSelected"
                                    :disabled="!employeesList.length || loading"
                                    @change="toggleSelectAll($event.target.checked)" />
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="loading">
                            <td colspan="8" class="text-center py-3">{{ $t('Loading employees...') }}</td>
                        </tr>

                        <tr v-else-if="!employeesList.length">
                            <td colspan="8" class="text-center text-muted py-3">
                                {{ $t('No attendance records found.') }}
                            </td>
                        </tr>

                        <tr v-for="(emp, index) in employeesList" v-else :key="emp.emp_auto_id">
                            <td class="text-center">{{ index + 1 }}</td>
                            <td>{{ emp.employee_code || emp.id || '-' }}</td>
                            <td>{{ emp.name || '-' }}</td>
                            <td>{{ emp.shift?.name || emp.shift_name || '-' }}</td>
                            <td>{{ searchedDate }}</td>
                            <td>{{ timeOnly(emp.attendance?.first_punch_at) }}</td>
                            <td>
                                <span v-if="emp.attendance?.status" :class="statusClass(emp.attendance.status)"
                                    class="text-capitalize">
                                    {{ emp.attendance.status.replace('_', ' ') }}
                                </span>
                                <span v-else>-</span>
                            </td>
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input" :value="emp.emp_auto_id"
                                    v-model="selectedEmployeeIds" />
                            </td>
                        </tr>
                    </tbody>
                </v-table>
            </div>
        </v-card>

        <!-- Pre-save preview: holiday/Friday overtime -->
        <v-dialog v-model="previewDialog" max-width="820" persistent>
            <v-card>
                <v-card-title class="bg-blue-darken-4 text-white px-4 py-3">
                    {{ $t('Confirm Attendance OUT') }}
                </v-card-title>
                <v-card-text class="pt-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <strong>{{ $t('Attendance Date') }}:</strong> {{ searchedDate }}
                        </div>
                        <span v-if="preview?.any_full_overtime" class="badge bg-warning text-dark">
                            {{ $t('Full overtime day') }}
                        </span>
                    </div>

                    <p v-if="preview?.any_full_overtime" class="small text-muted mb-3">
                        {{ $t('All worked hours on flagged days are credited as overtime.') }}
                    </p>
                    <p v-else class="small text-muted mb-3">
                        {{ $t('No weekly off or holiday detected; normal overtime rules apply.') }}
                    </p>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ $t('Employee ID') }}</th>
                                    <th>{{ $t('Name') }}</th>
                                    <th>{{ $t('IN Time') }}</th>
                                    <th>{{ $t('OUT Time') }}</th>
                                    <th>{{ $t('Status') }}</th>
                                    <th class="text-end">{{ $t('Worked hours') }}</th>
                                    <th class="text-end">{{ $t('OT(h)') }}</th>
                                    <th>{{ $t('Reason') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, index) in (preview?.employees ?? [])" :key="index">
                                    <td>{{ row.employee_code || row.employee_auto_id }}</td>
                                    <td>{{ row.name || '-' }}</td>
                                    <td>{{ timeOnly(row.first_punch_at) }}</td>
                                    <td>{{ timeOnly(row.last_punch_at) }}</td>
                                    <td>
                                        <span v-if="row.status && !row.error" :class="statusClass(row.status)"
                                            class="text-capitalize">
                                            {{ row.status.replace('_', ' ') }}
                                        </span>
                                        <span v-else class="text-muted">-</span>
                                    </td>
                                    <td class="text-end">{{ row.error ? '-' : row.worked_hours }}</td>
                                    <td class="text-end">
                                        <span :class="row.full_overtime ? 'badge bg-warning text-dark' : ''">
                                            {{ row.error ? '-' : overtimeHours(row.overtime_hours) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span v-if="row.error" class="text-danger small">{{ row.error }}</span>
                                        <span v-else-if="row.reason" class="small">{{ reasonLabel(row) }}</span>
                                        <span v-else class="text-muted small">-</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </v-card-text>
                <v-card-actions class="px-4 pb-3">
                    <v-spacer></v-spacer>
                    <v-btn variant="text" class="text-none" :disabled="confirming" @click="closePreview">
                        {{ $t('Cancel') }}
                    </v-btn>
                    <v-btn color="red-darken-3" variant="flat" class="text-none text-white" :loading="confirming"
                        :disabled="confirming || hasPreviewErrors" @click="confirmCheckOut">
                        <i class="fa-solid fa-check me-1"></i> {{ $t('Confirm & save') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>

<script>
import axios from 'axios';
import { toast } from 'vue3-toastify';
import { t } from '@/i18n';
import DateTimeWheelPicker from '@/components/common/DateTimeWheelPicker.vue';

export default {
    name: 'AttendanceOut',
    components: { DateTimeWheelPicker },
    emits: ['cancel'],

    data() {
        const today = this.localDate();

        return {
            loading: false,
            hasSearched: false,

            employeesList: [],
            selectedEmployeeIds: [],
            searchedDate: '',
            defaultOutTime: '18:00',

            // Pre-save preview modal for holiday/Friday overtime.
            previewDialog: false,
            preview: null,
            previewing: false,
            confirming: false,

            filters: {
                date: today,
                shift_id: '',
                employee_code: ''
            },

            actionForm: {
                last_punch_at: `${today}T18:00`,
                status: 'present'
            }
        };
    },

    mounted() {
        this.fetchWorkingHours();
    },

    computed: {
        allSelected() {
            return (
                this.employeesList.length > 0 &&
                this.employeesList.every(emp =>
                    this.selectedEmployeeIds.includes(emp.emp_auto_id)
                )
            );
        },

        hasPreviewErrors() {
            return (this.preview?.employees ?? []).some(row => !!row.error);
        }
    },

    watch: {
        'filters.date'(date) {
            if (date) {
                const time = this.actionForm.last_punch_at
                    ? this.actionForm.last_punch_at.slice(11, 16)
                    : this.defaultOutTime;

                this.actionForm.last_punch_at = `${date}T${time}`;
            }

            this.clearResults();
        },

        'filters.shift_id'() {
            this.clearResults();
        },

        'filters.employee_code'() {
            this.clearResults();
        }
    },

    methods: {
        localDate() {
            const now = new Date();
            return new Date(
                now.getTime() - now.getTimezoneOffset() * 60000
            ).toISOString().slice(0, 10);
        },

        async fetchWorkingHours() {
            try {
                const response = await axios.get('/api/attendance/working-hours');
                const data = response.data?.data ?? response.data ?? {};
                const end = data.default_shift_end;

                if (end && /^\d{2}:\d{2}$/.test(end)) {
                    this.defaultOutTime = end;
                    const date = this.actionForm.last_punch_at.slice(0, 10);
                    this.actionForm.last_punch_at = `${date}T${end}`;
                }
            } catch (error) {
                console.error('Failed to fetch working hours:', error);
            }
        },

        statusClass(status) {
            switch (status) {
                case 'present': return 'badge bg-success';
                case 'late': return 'badge bg-warning text-dark';
                case 'early_leave': return 'badge bg-info text-dark';
                case 'overtime': return 'badge bg-primary';
                case 'half_day': return 'badge bg-info text-dark';
                case 'leave': return 'badge bg-secondary';
                case 'absent': return 'badge bg-danger';
                case 'weekly_off': return 'badge bg-warning text-dark';
                case 'holiday': return 'badge bg-primary';
                default: return 'badge bg-light text-dark border';
            }
        },

        clearResults() {
            this.hasSearched = false;
            this.employeesList = [];
            this.selectedEmployeeIds = [];
        },

        async fetchEmployees() {
            if (this.loading) return;

            if (!this.filters.date) {
                toast.error(t('Please select attendance date.'));
                return;
            }

            this.loading = true;
            this.hasSearched = true;
            this.selectedEmployeeIds = [];
            this.employeesList = [];

            try {
                const response = await axios.get('/api/attendance/get-employees-for-attendance-out', {
                    params: {
                        date: this.filters.date,
                        shift_id: this.filters.shift_id,
                        employee_code: this.filters.employee_code
                    }
                });

                // Works for { data: { employees: [...] } }, { employees: [...] }, { data: [...] } and [...]
                const payload = response.data?.data ?? response.data;
                let list = payload?.employees ?? payload ?? [];
                if (!Array.isArray(list)) list = list?.data ?? [];

                this.employeesList = list.map(emp => ({
                    ...emp,
                    emp_auto_id: emp.emp_auto_id ?? emp.id,
                    employee_code: emp.employee_code ?? emp.emp_id ?? emp.emp_code ?? ''
                }));

                this.searchedDate = this.filters.date;
            } catch (error) {
                console.error('Attendance OUT search API error:', error);
                toast.error(
                    error.response?.data?.message ||
                    `${t('Failed to fetch attendance records')} (${error.response?.status || error.message})`
                );
            } finally {
                this.loading = false;
            }
        },

        toggleSelectAll(checked) {
            this.selectedEmployeeIds = checked
                ? this.employeesList.map(emp => emp.emp_auto_id)
                : [];
        },

        async submitBatchOut() {
            if (this.selectedEmployeeIds.length === 0) {
                toast.error(t('Please select at least one employee.'));
                return;
            }

            if (!this.actionForm.last_punch_at) {
                toast.error(t('Please select OUT Time.'));
                return;
            }

            if (this.actionForm.last_punch_at.slice(0, 10) !== this.searchedDate) {
                toast.error(t('OUT Time date must match attendance date.'));
                return;
            }

            await this.loadPreview();
        },

        buildOutPayload() {
            const punch = this.actionForm.last_punch_at;
            const formattedPunch =
                punch.replace('T', ' ') + (punch.length === 16 ? ':00' : '');

            return {
                ids: this.selectedEmployeeIds,
                attendance_date: this.searchedDate,
                shift_id: this.filters.shift_id || null,
                last_punch_at: formattedPunch,
                status: this.actionForm.status
            };
        },

        async loadPreview() {
            this.previewing = true;

            try {
                const response = await axios.post('/api/attendance/check-out/preview', this.buildOutPayload());
                this.preview = response.data?.data ?? null;

                if (!this.preview) {
                    toast.error(t('Failed to preview Attendance OUT.'));
                    return;
                }

                this.previewDialog = true;
            } catch (error) {
                console.error('Attendance OUT preview error:', error);

                const errors = error.response?.data?.errors;
                toast.error(
                    errors
                        ? Object.values(errors).flat().join(' ')
                        : (error.response?.data?.message || t('Failed to preview Attendance OUT.'))
                );
            } finally {
                this.previewing = false;
            }
        },

        closePreview() {
            if (this.confirming) return;

            this.previewDialog = false;
            this.preview = null;
        },

        async confirmCheckOut() {
            this.confirming = true;

            try {
                const response = await axios.post('/api/attendance/check-out', this.buildOutPayload());

                toast.success(response.data?.message || t('Attendance OUT saved successfully!'));

                this.previewDialog = false;
                this.preview = null;
                await this.fetchEmployees();
            } catch (error) {
                console.error('Attendance OUT API Error:', error);

                const errors = error.response?.data?.errors;
                toast.error(
                    errors
                        ? Object.values(errors).flat().join(' ')
                        : (error.response?.data?.message || t('Failed to save Attendance OUT.'))
                );
            } finally {
                this.confirming = false;
            }
        },

        timeOnly(value) {
            if (!value) return '-';

            const match = String(value).match(/(\d{2}):(\d{2})/);
            if (!match) return '-';

            let hour = parseInt(match[1], 10);
            const period = hour >= 12 ? 'PM' : 'AM';
            hour = hour % 12 || 12;

            return `${String(hour).padStart(2, '0')}:${match[2]} ${period}`;
        },

        overtimeHours(value) {
            const hours = Number(value ?? 0);

            return Number.isFinite(hours) ? parseFloat(hours.toFixed(2)) : 0;
        },

        reasonLabel(row) {
            const parts = [];

            if (row.reason === 'weekly_off' || row.reason === 'weekly_off_holiday') {
                parts.push(t('Weekly Off'));
            }

            if ((row.reason === 'holiday' || row.reason === 'weekly_off_holiday')) {
                parts.push(row.holiday_names?.length ? row.holiday_names.join(', ') : t('Holiday'));
            }

            return parts.join(' · ') || '-';
        }
    }
};
</script>

<style scoped>
.punch-input {
    flex: 1 1 auto;
    min-width: 0;
}
</style>