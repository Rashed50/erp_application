<template lang="html">
    <div class="settings-header">
        <div class="container-fluid">
            <Breadcrumb title="Attendance Settings" />
        </div>
    </div>

    <div class="main-content-wrapper mt-4">
        <div class="container-fluid">
            <v-card elevation="1" class="rounded-lg mb-4 px-3 py-2 settings-menu">
                <div class="d-flex flex-wrap ga-2">
                    <v-btn v-for="section in sections" :key="section.key"
                        :color="activeSection === section.key ? 'blue-darken-4' : 'blue-grey-darken-2'"
                        :variant="activeSection === section.key ? 'flat' : 'tonal'" class="text-none"
                        :class="{ 'font-weight-bold text-white': activeSection === section.key }"
                        @click="selectSection(section.key)">
                        <v-icon start>{{ section.icon }}</v-icon>
                        {{ $t(section.label) }}
                    </v-btn>
                </div>
            </v-card>

            <component :is="activeComponent" />
        </div>
    </div>
</template>
<script setup>
import Breadcrumb from '@/components/common/Breadcrumb.vue'
import HolidaySetting from './HolidaySetting.vue'
import WorkingSetting from './WorkingSetting.vue'
import LeaveSetting from './LeaveSetting.vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

// Attendance-related sections: holidays, working days/hours and leave.
const sections = [
    { key: 'holidays', label: 'Set Holidays', icon: 'mdi-calendar-star', component: HolidaySetting },
    { key: 'working', label: 'Working Setting', icon: 'mdi-briefcase-clock-outline', component: WorkingSetting },
    { key: 'leave', label: 'Leave Setting', icon: 'mdi-calendar-account-outline', component: LeaveSetting },
]

const activeSection = computed(() =>
    sections.some((section) => section.key === route.query.section) ? route.query.section : 'holidays'
)
const activeComponent = computed(() => sections.find((section) => section.key === activeSection.value).component)

const selectSection = (key) => {
    router.replace({ query: { ...route.query, section: key } })
}
</script>
<style scoped>
.settings-menu {
    border-bottom: 3px solid #0d47a1;
}

/* Align the Breadcrumb title with the settings card's left edge. */
.settings-header :deep(.breadcrumb-area .container-fluid),
.settings-header :deep(.breadcrumb-area .row),
.settings-header :deep(.breadcrumb-area [class*='col-']) {
    margin-left: 0;
    margin-right: 0;
    padding-left: 0;
    padding-right: 0;
}
</style>
