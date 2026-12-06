<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MainTitle from '@/Components/Admin/MainTitle.vue';
import Search from '@/Components/ui/TableTools/Search.vue';
import ResetButton from '@/Components/ui/TableTools/ResetButton.vue';
import Entries from '@/Components/ui/TableTools/Entries.vue';
import Sort from '@/Components/ui/TableTools/Sort.vue';
import Filter from '@/Components/ui/TableTools/Filter.vue';
import Pagination from '@/Components/ui/TableTools/Pagination.vue';
import Table from '@/Components/ui/Tables/Table.vue';
import TableHead from '@/Components/ui/Tables/TableHead.vue';
import TableData from '@/Components/ui/Tables/TableData.vue';

import { ref, computed, watch } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import { debounce } from 'lodash';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    loginActivities: Object,
    statistics: Object,
    perPage: String,
    status: String,
    search: String,
    sort: String,
    dateFrom: String,
    dateTo: String,
});

// ============================================================================
// FILTERS MANAGEMENT
// ============================================================================
const filters = {
    perPage: ref(props.perPage || '10'),
    status: ref(props.status || 'All'),
    search: ref(props.search || ''),
    sort: ref(props.sort || 'login_time_desc'),
    dateFrom: ref(props.dateFrom || ''),
    dateTo: ref(props.dateTo || ''),
};

// ============================================================================
// TABLE SELECTION MANAGEMENT
// ============================================================================
const selectedActivityIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    if (!props.loginActivities?.data || props.loginActivities.data.length === 0) {
        return false;
    }
    return props.loginActivities.data.every(activity =>
        selectedActivityIds.value.has(activity.login_id)
    );
});

const someChecked = computed(() => {
    if (!props.loginActivities?.data) return false;
    return props.loginActivities.data.some(activity =>
        selectedActivityIds.value.has(activity.login_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedActivityIds.value.size;
});

// ============================================================================
// TABLE UPDATE AND NAVIGATION
// ============================================================================
const updateTable = () => {
    router.get(route('login_activity'), {
        perPage: filters.perPage.value,
        status: filters.status.value,
        search: filters.search.value,
        sort: filters.sort.value,
        dateFrom: filters.dateFrom.value,
        dateTo: filters.dateTo.value,
    }, { preserveState: true, preserveScroll: true });
};

const searchTable = debounce(() => {
    updateTable();
}, 500);

const goToPage = (url) => {
    if (url) {
        router.get(url, {
            perPage: filters.perPage.value,
            status: filters.status.value,
            search: filters.search.value,
            sort: filters.sort.value,
            dateFrom: filters.dateFrom.value,
            dateTo: filters.dateTo.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('login_activity'), {
        search: '',
        perPage: '10',
        status: 'All',
        sort: 'login_time_desc',
        dateFrom: '',
        dateTo: '',
    }, { preserveScroll: true });
};

// ============================================================================
// SELECTION MANAGEMENT
// ============================================================================
const clearAllSelections = () => {
    selectedActivityIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

const toggleSelection = (activityId) => {
    if (selectedActivityIds.value.has(activityId)) {
        selectedActivityIds.value.delete(activityId);
    } else {
        selectedActivityIds.value.add(activityId);
    }
};

const handleRowClick = (event, activityId) => {
    // Ignore clicks on inputs, links, or buttons
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }

    toggleSelection(activityId);
};

const handleCheckboxChange = (event, activityId) => {
    if (event.target.checked) {
        selectedActivityIds.value.add(activityId);
    } else {
        selectedActivityIds.value.delete(activityId);
    }
};

const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.loginActivities?.data) {
            if (event.target.checked) {
                props.loginActivities.data.forEach(activity => {
                    selectedActivityIds.value.add(activity.login_id);
                });
            } else {
                props.loginActivities.data.forEach(activity => {
                    selectedActivityIds.value.delete(activity.login_id);
                });
            }
        }
    }
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => Array.from(selectedActivityIds.value), () => {
    if (props.loginActivities?.data) {
        const allCurrentPageSelected = props.loginActivities.data.every(activity =>
            selectedActivityIds.value.has(activity.login_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });

watch(() => props.loginActivities?.current_page, () => {
    if (props.loginActivities?.data) {
        checkAll.value = props.loginActivities.data.every(activity =>
            selectedActivityIds.value.has(activity.login_id)
        );
    }
}, { immediate: true });

</script>

<template>
    <Head title="PESO | Login Activity"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Login Activity" subtitle="Monitor and track user login attempts and security events." />


            </div>

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

                <!-- Table Controls -->
                <div class="flex items-center justify-between flex-wrap space-x-2">
                    <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                        <span class="text-sm font-medium text-gray-400">{{ selectedCount }} item(s) selected</span>

                        <!-- Bulk Action Buttons -->
                        <div v-if="selectedCount > 0" class="flex space-x-2">
                            <button @click="clearAllSelections"
                                class="text-xs font-medium px-2 py-1 bg-gray-100 text-gray-800 rounded hover:bg-gray-200">
                                Clear Selection
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 flex-wrap">
                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                            <Search v-model="filters.search.value" @search="searchTable" />
                            <ResetButton @reset="resetFilters" />
                            <Entries v-model="filters.perPage.value" @change="updateTable" />
                        </div>

                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">

                            <Filter name="status" v-model="filters.status.value" @change="updateTable">
                                <option value="All">All Status</option>
                                <option value="Success">Success</option>
                                <option value="Failed">Failed</option>
                                <option value="Blocked">Blocked</option>
                            </Filter>

                            <Sort name="sort" v-model="filters.sort.value" @change="updateTable">
                                <option value="login_time_desc">Sort By</option>
                                <option value="login_time_desc">Recent</option>
                                <option value="login_time_asc">Oldest</option>
                                <option value="username_asc">Username (A-Z)</option>
                                <option value="username_desc">Username (Z-A)</option>
                                <option value="ip_asc">IP Address (A-Z)</option>
                                <option value="ip_desc">IP Address (Z-A)</option>
                                <option value="status_asc">Status (A-Z)</option>
                                <option value="status_desc">Status (Z-A)</option>
                            </Sort>

                        </div>
                    </div>
                </div>

                <!-- Table -->
                <Table>
                    <template #headers>
                        <tr>
                            <th scope="col" class="px-4 py-3">
                                <div class="flex items-center">
                                    <input id="checkbox-all" type="checkbox" :checked="allChecked"
                                        :indeterminate.prop="someChecked" @change="handleCheckAllChange"
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </th>
                            <TableHead class="!px-2">No</TableHead>
                            <TableHead>Username</TableHead>
                            <TableHead>User</TableHead>
                            <TableHead>Role</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>IP Address</TableHead>
                            <TableHead>Failure Reason</TableHead>
                            <TableHead>Login Time</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(activity, index) in loginActivities.data" :key="activity.login_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedActivityIds.has(activity.login_id) }"
                            @click="handleRowClick($event, activity.login_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + activity.login_id" type="checkbox"
                                        :checked="selectedActivityIds.has(activity.login_id)"
                                        @change="handleCheckboxChange($event, activity.login_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (loginActivities.current_page - 1) * loginActivities.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 font-semibold">
                                {{ activity.username_attempted }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ activity.firstname && activity.lastname ? `${activity.firstname} ${activity.lastname}` : 'N/A' }}
                            </TableData>
                            <TableData>
                                <span v-if="activity.role" class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-purple-100 text-purple-800': activity.role === 'Admin',
                                    'bg-blue-100 text-blue-800': activity.role === 'SPES',
                                    'bg-green-100 text-green-800': activity.role === 'Applicant',
                                    'bg-gray-100 text-gray-800': !['Admin', 'SPES', 'Applicant'].includes(activity.role)
                                }">
                                    {{ activity.role }}
                                </span>
                                <span v-else class="text-xs text-gray-400">N/A</span>
                            </TableData>
                            <td class="px-4 py-3">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-green-100 text-green-800': activity.login_status === 'Success',
                                    'bg-red-100 text-red-800': activity.login_status === 'Failed',
                                    'bg-orange-100 text-orange-800': activity.login_status === 'Blocked'
                                }">
                                    {{ activity.login_status }}
                                </span>
                            </td>
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ activity.ip_address }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ activity.failure_reason || 'N/A' }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ new Date(activity.login_time).toLocaleString() }}
                            </TableData>
                        </tr>
                    </template>
                </Table>

                <Pagination :prev-page-url="loginActivities.prev_page_url" :next-page-url="loginActivities.next_page_url"
                    :from="loginActivities.from" :to="loginActivities.to" :total="loginActivities.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>
</template>
