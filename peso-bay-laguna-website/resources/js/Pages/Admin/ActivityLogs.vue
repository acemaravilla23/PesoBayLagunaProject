<script setup>
import AdminLayout from "@/Layouts/AdminLayout.vue";
import MainTitle from "@/Components/Admin/MainTitle.vue";
import Search from "@/Components/ui/TableTools/Search.vue";
import ResetButton from "@/Components/ui/TableTools/ResetButton.vue";
import Entries from "@/Components/ui/TableTools/Entries.vue";
import Sort from "@/Components/ui/TableTools/Sort.vue";
import Filter from "@/Components/ui/TableTools/Filter.vue";
import Pagination from "@/Components/ui/TableTools/Pagination.vue";
import Table from "@/Components/ui/Tables/Table.vue";
import TableHead from "@/Components/ui/Tables/TableHead.vue";
import TableData from "@/Components/ui/Tables/TableData.vue";
import { Head, router } from "@inertiajs/vue3";
import { ref, computed, watch } from 'vue';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';

const props = defineProps({
    activityLogs: Object,
    perPage: String,
    date: String,
    log_type: String,
    view_as: String,
    user: String,
    search: String,
    sort: String,
});

// ============================================================================
// REFS FOR FILTERS
// ============================================================================
const perPage = ref(props.perPage || '10');
const date = ref(props.date || '');
const log_type = ref(props.log_type || '');
const view_as = ref(props.view_as || 'active');
const user = ref(props.user || '');
const search = ref(props.search || '');
const sort = ref(props.sort || 'recent');

// Filter options
const logTypeOptions = [
    { value: '', label: 'All Types' },
    { value: 'Authentication', label: 'Authentication' },
    { value: 'User Management', label: 'User Management' },
    { value: 'Application', label: 'Application' },
    { value: 'Document', label: 'Document' },
    { value: 'Deployment', label: 'Deployment' },
    { value: 'Attendance', label: 'Attendance' },
    { value: 'Payroll', label: 'Payroll' },
    { value: 'System', label: 'System' }
];

const viewAsOptions = [
    { value: 'active', label: 'Active' },
    { value: 'archived', label: 'Archived' }
];

// ============================================================================
// TABLE UPDATE AND NAVIGATION
// ============================================================================
const updateTable = () => {
    router.get(route('admin.activity-logs'), {
        perPage: perPage.value,
        date: date.value,
        log_type: log_type.value,
        view_as: view_as.value,
        user: user.value,
        search: search.value,
        sort: sort.value,
    }, { preserveState: true, preserveScroll: true });
};

const searchTable = debounce(() => {
    updateTable();
}, 500);

const goToPage = (url) => {
    if (url) {
        router.get(url, {
            perPage: perPage.value,
            date: date.value,
            log_type: log_type.value,
            view_as: view_as.value,
            user: user.value,
            search: search.value,
            sort: sort.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('admin.activity-logs'), {
        search: '',
        perPage: '10',
        date: '',
        log_type: '',
        view_as: 'active',
        user: '',
        sort: 'recent',
    }, { preserveScroll: true });
};

// ============================================================================
// TABLE SELECTION MANAGEMENT
// ============================================================================
const selectedLogIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    if (!props.activityLogs?.data || props.activityLogs.data.length === 0) {
        return false;
    }
    return props.activityLogs.data.every(log =>
        selectedLogIds.value.has(log.log_id)
    );
});

const someChecked = computed(() => {
    if (!props.activityLogs?.data) return false;
    return props.activityLogs.data.some(log =>
        selectedLogIds.value.has(log.log_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedLogIds.value.size;
});

// Dynamic title based on view
const pageTitle = computed(() => {
    return view_as.value === 'archived' ? 'Archived Activity Logs' : 'Activity Logs';
});

// ============================================================================
// SELECT ALL PAGES
// ============================================================================
const handleSelectAllPages = () => {
    isAllPageSelection.value = true;
    checkAll.value = true;

    if (props.activityLogs?.data) {
        props.activityLogs.data.forEach(log => {
            selectedLogIds.value.add(log.log_id);
        });
    }

    Swal.fire({
        title: 'All Items Selected',
        text: `All ${props.activityLogs?.data?.length || 0} activity logs have been selected.`,
        icon: 'info',
        confirmButtonColor: '#2563eb',
    });
};

const clearAllSelections = () => {
    selectedLogIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

// ============================================================================
// BULK ARCHIVE SELECTED
// ============================================================================
const bulkArchiveSelected = () => {
    if (selectedLogIds.value.size === 0) return;

    Swal.fire({
        title: 'Archive Selected Logs?',
        text: `This will archive ${selectedLogIds.value.size} selected activity logs.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, archive them!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('admin.activity-logs.bulk.archive'), {
                ids: Array.from(selectedLogIds.value)
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Archived!',
                        text: `${selectedLogIds.value.size} activity logs have been successfully archived.`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    clearAllSelections();
                }
            });
        }
    });
};

const toggleSelection = (logId) => {
    if (selectedLogIds.value.has(logId)) {
        selectedLogIds.value.delete(logId);
    } else {
        selectedLogIds.value.add(logId);
    }
};

const handleRowClick = (event, logId) => {
    // Ignore clicks on inputs, links, or buttons
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }

    toggleSelection(logId);
};

const handleCheckboxChange = (event, logId) => {
    if (event.target.checked) {
        selectedLogIds.value.add(logId);
    } else {
        selectedLogIds.value.delete(logId);
    }
};

const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.activityLogs?.data) {
            if (event.target.checked) {
                props.activityLogs.data.forEach(log => {
                    selectedLogIds.value.add(log.log_id);
                });
            } else {
                props.activityLogs.data.forEach(log => {
                    selectedLogIds.value.delete(log.log_id);
                });
            }
        }
    }
};

// Format date
const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Get log type badge color
const getLogTypeBadgeColor = (logType) => {
    const colors = {
        'Authentication': 'bg-blue-100 text-blue-800',
        'User Management': 'bg-green-100 text-green-800',
        'Application': 'bg-purple-100 text-purple-800',
        'Document': 'bg-yellow-100 text-yellow-800',
        'Deployment': 'bg-indigo-100 text-indigo-800',
        'Attendance': 'bg-pink-100 text-pink-800',
        'Payroll': 'bg-orange-100 text-orange-800',
        'System': 'bg-gray-100 text-gray-800'
    };
    return colors[logType] || 'bg-gray-100 text-gray-800';
};

// Get action badge color
const getActionBadgeColor = (action) => {
    const colors = {
        'CREATE': 'bg-green-100 text-green-800',
        'UPDATE': 'bg-blue-100 text-blue-800',
        'DELETE': 'bg-red-100 text-red-800',
        'VIEW': 'bg-gray-100 text-gray-800',
        'LOGIN': 'bg-green-100 text-green-800',
        'LOGOUT': 'bg-orange-100 text-orange-800'
    };
    return colors[action] || 'bg-gray-100 text-gray-800';
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => Array.from(selectedLogIds.value), () => {
    if (props.activityLogs?.data) {
        const allCurrentPageSelected = props.activityLogs.data.every(log =>
            selectedLogIds.value.has(log.log_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });

watch(() => props.activityLogs?.current_page, () => {
    if (props.activityLogs?.data) {
        checkAll.value = props.activityLogs.data.every(log =>
            selectedLogIds.value.has(log.log_id)
        );
    }
}, { immediate: true });
</script>

<template>
    <Head title="PESO | Activity Logs"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle :title="pageTitle"
                    subtitle="Monitor and track user activity logs." />

                <!-- Date Filter - Next to Title -->
                <div class="flex items-center space-x-2 mb-3 md:mb-0 ml-2">
                    <label for="date-filter" class="text-xs md:text-sm font-medium text-gray-700">Date:</label>
                    <input v-model="date" type="date" @change="updateTable"
                        class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-40">
                </div>
            </div>

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

                <!-- Table Controls -->
                <div class="flex items-center justify-between flex-wrap space-x-2">
                    <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                        <span class="text-sm font-medium text-gray-400">{{ selectedCount }} item(s) selected</span>

                        <!-- Bulk Action Buttons -->
                        <div v-if="selectedCount > 0" class="flex space-x-2">
                            <button @click="bulkArchiveSelected"
                                class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                Archive Selected
                            </button>
                            <button @click="clearAllSelections"
                                class="text-xs font-medium px-2 py-1 bg-gray-100 text-gray-800 rounded hover:bg-gray-200">
                                Clear Selection
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 flex-wrap">
                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                            <Search v-model="search" @search="searchTable" />
                            <ResetButton @reset="resetFilters" />
                            <Entries v-model="perPage" @change="updateTable" />
                        </div>

                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">

                            <Filter name="log_type" v-model="log_type" @change="updateTable">
                                <option value="" disabled selected>Log Type</option>
                                <option value="">All Types</option>
                                <option value="Authentication">Authentication</option>
                                <option value="User Management">User Management</option>
                                <option value="Application">Application</option>
                                <option value="Document">Document</option>
                                <option value="Deployment">Deployment</option>
                                <option value="Attendance">Attendance</option>
                                <option value="Payroll">Payroll</option>
                                <option value="System">System</option>
                            </Filter>

                            <Filter name="view_as" v-model="view_as" @change="updateTable">
                                <option value="" disabled selected>View As</option>
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                            </Filter>

                            <Sort name="sort" v-model="sort" @change="updateTable">
                                <option value="recent" disabled selected>Sort By</option>
                                <option value="recent">Recent</option>
                                <option value="oldest">Oldest</option>
                                <option value="user_asc">User (A-Z)</option>
                                <option value="user_desc">User (Z-A)</option>
                                <option value="type_asc">Type (A-Z)</option>
                                <option value="type_desc">Type (Z-A)</option>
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

                                    <!-- Select all across all pages -->
                                    <div class="relative ml-2">
                                        <button @click="handleSelectAllPages"
                                            class="text-xs hidden text-gray-500 hover:text-blue-600"
                                            title="Select all items across all pages">
                                            All Pages
                                        </button>
                                    </div>
                                </div>
                            </th>
                            <TableHead class="!px-2">No</TableHead>
                            <TableHead>Date & Time</TableHead>
                            <TableHead>User</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Action</TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead>IP Address</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(log, index) in activityLogs.data" :key="log.log_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedLogIds.has(log.log_id) }"
                            @click="handleRowClick($event, log.log_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + log.log_id" type="checkbox"
                                        :checked="selectedLogIds.has(log.log_id)"
                                        @change="handleCheckboxChange($event, log.log_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (activityLogs.current_page - 1) * activityLogs.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ formatDate(log.created_at) }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ log.user_name || 'System' }}
                            </TableData>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span :class="getLogTypeBadgeColor(log.log_type)"
                                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                                    {{ log.log_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span :class="getActionBadgeColor(log.action)"
                                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                                    {{ log.action }}
                                </span>
                            </td>
                            <TableData class="max-w-xs">
                                <div class="truncate" :title="log.description">
                                    {{ log.description }}
                                </div>
                                <div v-if="log.table_name" class="text-xs text-gray-500 mt-1">
                                    Table: {{ log.table_name }}
                                </div>
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-500">
                                {{ log.ip_address || 'N/A' }}
                            </TableData>
                        </tr>
                    </template>
                </Table>

                <!-- Empty State -->
                <div v-if="activityLogs?.data?.length === 0" class="text-center py-12">
                    <div class="mx-auto h-12 w-12 text-gray-400">
                        <i class="fas fa-clipboard-list text-4xl"></i>
                    </div>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No activity logs found</h3>
                    <p class="mt-1 text-sm text-gray-500">Try adjusting your filters or check back later.</p>
                </div>

                <!-- Pagination -->
                <Pagination v-if="activityLogs?.data?.length > 0"
                    :prev-page-url="activityLogs.prev_page_url"
                    :next-page-url="activityLogs.next_page_url"
                    :from="activityLogs.from"
                    :to="activityLogs.to"
                    :total="activityLogs.total"
                    @prev="goToPage"
                    @next="goToPage" />
            </div>
        </div>
    </div>
</template>
