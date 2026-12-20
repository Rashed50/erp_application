<template>
    <div ref="root" class="date-time-field">
        <button type="button" class="form-control date-time-trigger" :disabled="disabled" @click="toggle">
            <span>{{ displayValue }}</span>
            <i class="fa-regular fa-calendar text-dark"></i>
        </button>

        <div v-if="open" class="date-time-panel" @click.stop>
            <div class="picker-body">
                <div class="calendar-pane">
                    <div class="calendar-header">
                        <button type="button" class="nav-btn" :aria-label="$t('Previous month')" @click="changeMonth(-1)">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        <strong>{{ monthLabel }}</strong>
                        <button type="button" class="nav-btn" :aria-label="$t('Next month')" @click="changeMonth(1)">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>

                    <div class="weekday-row">
                        <span v-for="(day, index) in weekdays" :key="index">{{ day }}</span>
                    </div>

                    <div class="days-grid">
                        <button v-for="day in calendarDays" :key="day.key" type="button" class="day-cell"
                            :class="{ muted: !day.currentMonth, selected: day.date === datePart, today: day.date === todayDate }"
                            @click="selectDate(day.date)">
                            {{ day.day }}
                        </button>
                    </div>

                    <div class="calendar-footer">
                        <button type="button" class="link-btn" @click="goToday">{{ $t('Today') }}</button>
                    </div>
                </div>

                <div class="time-pane">
                    <div class="wheel-row">
                        <div ref="hourColumn" class="wheel-column" @scroll.passive="onScroll('hour', $event)">
                            <div class="wheel-spacer"></div>
                            <div v-for="(hour, rowIndex) in hoursDisplay" :key="rowIndex" class="wheel-item"
                                :class="{ selected: selected.hour === hour }" @click="selectRow('hour', rowIndex)">
                                {{ pad(hour) }}
                            </div>
                            <div class="wheel-spacer"></div>
                        </div>

                        <div ref="minuteColumn" class="wheel-column" @scroll.passive="onScroll('minute', $event)">
                            <div class="wheel-spacer"></div>
                            <div v-for="(minute, rowIndex) in minutesDisplay" :key="rowIndex" class="wheel-item"
                                :class="{ selected: selected.minute === minute }" @click="selectRow('minute', rowIndex)">
                                {{ pad(minute) }}
                            </div>
                            <div class="wheel-spacer"></div>
                        </div>

                        <div ref="periodColumn" class="wheel-column wheel-column-period" @scroll.passive="onScroll('period', $event)">
                            <div class="wheel-spacer"></div>
                            <div v-for="(period, rowIndex) in periods" :key="period" class="wheel-item"
                                :class="{ selected: selected.period === period }" @click="selectPeriod(rowIndex)">
                                {{ period }}
                            </div>
                            <div class="wheel-spacer"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="picker-footer">
                <button type="button" class="btn btn-sm btn-primary" @click="close">
                    {{ $t('Done') }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'

const ITEM_HEIGHT = 32
const COPIES = 5
const MIDDLE_COPY = 2

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
})

const emit = defineEmits(['update:modelValue'])

const hours = Array.from({ length: 12 }, (_, index) => index + 1)
const minutes = Array.from({ length: 60 }, (_, index) => index)
const periods = ['AM', 'PM']
const weekdays = ['S', 'M', 'T', 'W', 'T', 'F', 'S']

const repeat = (list) => Array.from({ length: COPIES }, () => list).flat()
const hoursDisplay = repeat(hours)
const minutesDisplay = repeat(minutes)

const root = ref(null)
const open = ref(false)
const hourColumn = ref(null)
const minuteColumn = ref(null)
const periodColumn = ref(null)
const datePart = ref('')

const viewYear = ref(new Date().getFullYear())
const viewMonth = ref(new Date().getMonth())

const selected = reactive({
    hour: 12,
    minute: 0,
    period: 'AM',
})

let syncing = false
let lastEmitted = null
const scrollTimers = {}

const pad = (value) => String(value).padStart(2, '0')

const localDate = (date = new Date()) => {
    const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000)
    return local.toISOString().slice(0, 10)
}

const todayDate = computed(() => localDate())

const parseValue = (value) => {
    const [date = '', time = ''] = String(value ?? '').split('T')
    const match = time.match(/^(\d{1,2}):(\d{2})/)

    if (!match) {
        return {
            date: date || localDate(),
            selected: { hour: 12, minute: 0, period: 'AM' },
        }
    }

    const hour24 = Math.min(23, Math.max(0, Number(match[1])))
    const minute = Math.min(59, Math.max(0, Number(match[2])))

    return {
        date: date || localDate(),
        selected: {
            hour: hour24 % 12 || 12,
            minute,
            period: hour24 >= 12 ? 'PM' : 'AM',
        },
    }
}

const setViewFromDate = (date) => {
    const [year, month] = String(date || localDate()).split('-').map(Number)
    if (year && month) {
        viewYear.value = year
        viewMonth.value = month - 1
    }
}

const applyValue = (value) => {
    const parsed = parseValue(value)
    datePart.value = parsed.date
    Object.assign(selected, parsed.selected)
    setViewFromDate(parsed.date)
}

const formatDateUS = (date) => {
    const [year, month, day] = String(date || localDate()).split('-')
    return `${month}/${day}/${year}`
}

const displayValue = computed(() => {
    const parsed = parseValue(props.modelValue)

    return `${formatDateUS(parsed.date)}, ${pad(parsed.selected.hour)}:${pad(parsed.selected.minute)} ${parsed.selected.period}`
})

const monthLabel = computed(() => {
    const date = new Date(viewYear.value, viewMonth.value, 1)
    return date.toLocaleString('en-US', { month: 'long', year: 'numeric' })
})

const calendarDays = computed(() => {
    const firstWeekday = new Date(viewYear.value, viewMonth.value, 1).getDay()
    const start = new Date(viewYear.value, viewMonth.value, 1 - firstWeekday)

    return Array.from({ length: 42 }, (_, index) => {
        const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + index)
        return {
            key: localDate(date),
            date: localDate(date),
            day: date.getDate(),
            currentMonth: date.getMonth() === viewMonth.value,
        }
    })
})

const formatTime = ({ hour, minute, period }) => {
    let hour24 = hour % 12

    if (period === 'PM') {
        hour24 += 12
    }

    return `${pad(hour24)}:${pad(minute)}`
}

const emitValue = () => {
    const value = `${datePart.value || localDate()}T${formatTime(selected)}`
    lastEmitted = value
    emit('update:modelValue', value)
}

const columnRef = (column) => {
    if (column === 'hour') return hourColumn
    if (column === 'minute') return minuteColumn
    return periodColumn
}

const selectedRowIndex = (column) => {
    if (column === 'hour') {
        return MIDDLE_COPY * hours.length + hours.indexOf(selected.hour)
    }

    if (column === 'minute') {
        return MIDDLE_COPY * minutes.length + minutes.indexOf(selected.minute)
    }

    return periods.indexOf(selected.period)
}

const centerColumn = (column, behavior = 'auto') => {
    const element = columnRef(column).value
    if (!element) return

    const top = Math.max(0, selectedRowIndex(column)) * ITEM_HEIGHT

    if (behavior === 'smooth') {
        element.scrollTo({ top, behavior })
    } else {
        element.scrollTop = top
    }
}

const centerColumns = () => {
    syncing = true

    centerColumn('hour')
    centerColumn('minute')
    centerColumn('period')

    requestAnimationFrame(() => {
        syncing = false
    })
}

const toggle = () => {
    if (props.disabled) return

    open.value = !open.value
}

const close = () => {
    open.value = false
}

const changeMonth = (delta) => {
    const date = new Date(viewYear.value, viewMonth.value + delta, 1)
    viewYear.value = date.getFullYear()
    viewMonth.value = date.getMonth()
}

const selectDate = (date) => {
    datePart.value = date
    setViewFromDate(date)
    emitValue()
}

const goToday = () => {
    selectDate(localDate())
}

const selectRow = (column, rowIndex) => {
    if (column === 'hour') {
        selected.hour = hoursDisplay[rowIndex]
    } else {
        selected.minute = minutesDisplay[rowIndex]
    }

    centerColumn(column, 'smooth')
    emitValue()
}

const selectPeriod = (rowIndex) => {
    selected.period = periods[rowIndex]
    centerColumn('period', 'smooth')
    emitValue()
}

const onScroll = (column, event) => {
    if (syncing) return

    clearTimeout(scrollTimers[column])
    scrollTimers[column] = setTimeout(() => {
        const rowIndex = Math.round(event.target.scrollTop / ITEM_HEIGHT)

        if (column === 'hour') {
            const hour = hours[((rowIndex % hours.length) + hours.length) % hours.length]
            if (hour === selected.hour) return
            selected.hour = hour
        } else if (column === 'minute') {
            const minute = minutes[((rowIndex % minutes.length) + minutes.length) % minutes.length]
            if (minute === selected.minute) return
            selected.minute = minute
        } else {
            const period = periods[Math.min(periods.length - 1, Math.max(0, rowIndex))]
            if (period === selected.period) return
            selected.period = period
        }

        emitValue()
    }, 100)
}

const onDocumentClick = (event) => {
    if (open.value && root.value && !root.value.contains(event.target)) {
        close()
    }
}

const onDocumentKeydown = (event) => {
    if (event.key === 'Escape') {
        close()
    }
}

watch(open, async (isOpen) => {
    if (!isOpen) return

    applyValue(props.modelValue)
    await nextTick()
    centerColumns()
    setTimeout(centerColumns, 50)
})

watch(
    () => props.modelValue,
    (value) => {
        if (value === lastEmitted) {
            lastEmitted = null
            return
        }

        applyValue(value)

        if (open.value) {
            nextTick(() => centerColumns())
        }
    },
)

onMounted(() => {
    document.addEventListener('mousedown', onDocumentClick)
    document.addEventListener('keydown', onDocumentKeydown)
})

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onDocumentClick)
    document.removeEventListener('keydown', onDocumentKeydown)
    Object.values(scrollTimers).forEach((timer) => clearTimeout(timer))
})

applyValue(props.modelValue)
</script>

<style scoped>
.date-time-field {
    position: relative;
    width: 100%;
}

.date-time-trigger {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    text-align: left;
    background: #fff;
    cursor: pointer;
}

.date-time-panel {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    z-index: 1050;
    width: 490px;
    max-width: calc(100vw - 32px);
    padding: 10px;
    border: 1px solid #ced4da;
    border-radius: 8px;
    background: #fff;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
}

.picker-body {
    display: flex;
    gap: 13px;
}

.calendar-pane {
    flex: 0 0 256px;
    min-width: 0;
}

.calendar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
    font-size: 0.76rem;
}

.nav-btn {
    border: 0;
    background: transparent;
    padding: 3px 6px;
    color: #212529;
    cursor: pointer;
}

.weekday-row,
.days-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
}

.weekday-row span {
    text-align: center;
    font-size: 0.64rem;
    font-weight: 600;
    padding: 3px 0;
    color: #212529;
}

.day-cell {
    border: 0;
    background: transparent;
    height: 27px;
    border-radius: 5px;
    font-size: 0.72rem;
    color: #212529;
    cursor: pointer;
}

.day-cell:hover {
    background: #e9ecef;
}

.day-cell.muted {
    color: #adb5bd;
}

.day-cell.today {
    border: 1px solid #0d6efd;
}

.day-cell.selected {
    background: #0d6efd;
    color: #fff;
    font-weight: 600;
    border-color: #0d6efd;
}

.calendar-footer {
    display: flex;
    justify-content: flex-end;
    padding-top: 4px;
}

.link-btn {
    border: 0;
    background: transparent;
    color: #0d6efd;
    font-size: 0.68rem;
    cursor: pointer;
}

.time-pane {
    flex: 1 1 auto;
    min-width: 0;
    border-left: 1px solid #dee2e6;
    padding-left: 11px;
}

.wheel-row {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    gap: 5px;
}

.wheel-column {
    width: 60px;
    height: 224px;
    overflow-y: auto;
    scroll-snap-type: y mandatory;
    scrollbar-width: none;
    -ms-overflow-style: none;
    overscroll-behavior: contain;
    box-sizing: border-box;
}

.wheel-column-period {
    width: 46px;
}

.wheel-column::-webkit-scrollbar {
    display: none;
}

.wheel-spacer {
    height: 96px;
}

.wheel-item {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 32px;
    margin: 0 3px;
    border-radius: 5px;
    font-size: 0.85rem;
    font-weight: 500;
    color: #212529;
    cursor: pointer;
    scroll-snap-align: center;
    scroll-snap-stop: always;
    user-select: none;
}

.wheel-item.selected {
    background: #0d6efd;
    color: #fff;
    font-weight: 600;
}

.picker-footer {
    display: flex;
    justify-content: flex-end;
    margin-top: 6px;
}

@media (max-width: 600px) {
    .date-time-panel {
        width: 330px;
    }

    .picker-body {
        flex-direction: column;
    }

    .calendar-pane {
        flex: 0 0 auto;
    }

    .time-pane {
        border-left: 0;
        border-top: 1px solid #dee2e6;
        padding-left: 0;
        padding-top: 10px;
    }
}
</style>
