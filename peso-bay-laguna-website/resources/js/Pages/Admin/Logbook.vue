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
    logbookEntries: Object,
    perPage: String,
    date: String,
    visitor_type: String,
    purpose: String,
    attended_by: String,
    search: String,
    sort: String,
});

// ============================================================================
// REFS FOR FILTERS
// ============================================================================
const perPage = ref(props.perPage || '10');
const date = ref(props.date || '');
const visitor_type = ref(props.visitor_type || '');
const purpose = ref(props.purpose || '');
const attended_by = ref(props.attended_by || '');
const search = ref(props.search || '');
const sort = ref(props.sort || 'recent');


// ============================================================================
// TABLE SELECTION MANAGEMENT
// ============================================================================
const selectedLogbookIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);


// Filter options
const visitorTypeOptions = [
    { value: '', label: 'All Types' },
    { value: 'Walk-in Applicant', label: 'Walk-in Applicant' },
    { value: 'SPES Student', label: 'SPES Student' },
    { value: 'Partner Organization', label: 'Partner Organization' },
    { value: 'Government Official', label: 'Government Official' },
    { value: 'General Public', label: 'General Public' },
    { value: 'Other', label: 'Other' }
];

const purposeOptions = [
    { value: '', label: 'All Purposes' },
    { value: 'Application Inquiry', label: 'Application Inquiry' },
    { value: 'Document Submission', label: 'Document Submission' },
    { value: 'Follow-up', label: 'Follow-up' },
    { value: 'Interview', label: 'Interview' },
    { value: 'Examination', label: 'Examination' },
    { value: 'Orientation', label: 'Orientation' },
    { value: 'Complaint', label: 'Complaint' },
    { value: 'Partnership Inquiry', label: 'Partnership Inquiry' },
    { value: 'Registration', label: 'Registration' },
    { value: 'Other', label: 'Other' }
];

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    if (!props.logbookEntries?.data || props.logbookEntries.data.length === 0) {
        return false;
    }
    return props.logbookEntries.data.every(entry =>
        selectedLogbookIds.value.has(entry.logbook_id)
    );
});

const someChecked = computed(() => {
    if (!props.logbookEntries?.data) return false;
    return props.logbookEntries.data.some(entry =>
        selectedLogbookIds.value.has(entry.logbook_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedLogbookIds.value.size;
});

// ============================================================================
// TABLE UPDATE AND NAVIGATION
// ============================================================================
const updateTable = () => {
    router.get(route('admin.logbook'), {
        perPage: perPage.value,
        date: date.value,
        visitor_type: visitor_type.value,
        purpose: purpose.value,
        attended_by: attended_by.value,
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
            visitor_type: visitor_type.value,
            purpose: purpose.value,
            attended_by: attended_by.value,
            search: search.value,
            sort: sort.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('admin.logbook'), {
        search: '',
        perPage: '10',
        date: '',
        visitor_type: '',
        purpose: '',
        attended_by: '',
        sort: 'recent',
    }, { preserveScroll: true });
};

// ============================================================================
// SELECTION MANAGEMENT
// ============================================================================
const handleSelectAllPages = () => {
    isAllPageSelection.value = true;
    checkAll.value = true;

    if (props.logbookEntries?.data) {
        props.logbookEntries.data.forEach(entry => {
            selectedLogbookIds.value.add(entry.logbook_id);
        });
    }

    Swal.fire({
        title: 'All Items Selected',
        text: `All ${props.logbookEntries?.data?.length || 0} logbook entries have been selected.`,
        icon: 'info',
        confirmButtonColor: '#2563eb',
    });
};

const clearAllSelections = () => {
    selectedLogbookIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

// ============================================================================
// BULK ARCHIVE SELECTED
// ============================================================================
const bulkArchiveSelected = () => {
    if (selectedLogbookIds.value.size === 0) return;

    Swal.fire({
        title: 'Archive Selected Entries?',
        text: `This will archive ${selectedLogbookIds.value.size} selected logbook entries.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, archive them!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('admin.logbook.bulk.archive'), {
                ids: Array.from(selectedLogbookIds.value)
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Archived!',
                        text: `${selectedLogbookIds.value.size} logbook entries have been successfully archived.`,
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

const toggleSelection = (logbookId) => {
    if (selectedLogbookIds.value.has(logbookId)) {
        selectedLogbookIds.value.delete(logbookId);
    } else {
        selectedLogbookIds.value.add(logbookId);
    }
};

const handleRowClick = (event, logbookId) => {
    // Ignore clicks on inputs, links, or buttons
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }

    toggleSelection(logbookId);
};

const handleCheckboxChange = (event, logbookId) => {
    if (event.target.checked) {
        selectedLogbookIds.value.add(logbookId);
    } else {
        selectedLogbookIds.value.delete(logbookId);
    }
};

const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.logbookEntries?.data) {
            if (event.target.checked) {
                props.logbookEntries.data.forEach(entry => {
                    selectedLogbookIds.value.add(entry.logbook_id);
                });
            } else {
                props.logbookEntries.data.forEach(entry => {
                    selectedLogbookIds.value.delete(entry.logbook_id);
                });
            }
        }
    }
};


// Format date and time
const formatDateTime = (dateString, timeString) => {
    const date = new Date(`${dateString} ${timeString}`);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Format time duration
const formatDuration = (timeIn, timeOut) => {
    if (!timeOut) return 'Ongoing';

    const inTime = new Date(`2000-01-01 ${timeIn}`);
    const outTime = new Date(`2000-01-01 ${timeOut}`);
    const diffMs = outTime - inTime;
    const diffMins = Math.floor(diffMs / 60000);
    const hours = Math.floor(diffMins / 60);
    const mins = diffMins % 60;

    return `${hours}h ${mins}m`;
};

// Get visitor type badge color
const getVisitorTypeBadgeColor = (visitorType) => {
    const colors = {
        'Walk-in Applicant': 'bg-blue-100 text-blue-800',
        'SPES Student': 'bg-green-100 text-green-800',
        'Partner Organization': 'bg-purple-100 text-purple-800',
        'Government Official': 'bg-yellow-100 text-yellow-800',
        'General Public': 'bg-gray-100 text-gray-800',
        'Other': 'bg-orange-100 text-orange-800'
    };
    return colors[visitorType] || 'bg-gray-100 text-gray-800';
};

// Get purpose badge color
const getPurposeBadgeColor = (purpose) => {
    const colors = {
        'Application Inquiry': 'bg-blue-100 text-blue-800',
        'Document Submission': 'bg-green-100 text-green-800',
        'Follow-up': 'bg-yellow-100 text-yellow-800',
        'Interview': 'bg-purple-100 text-purple-800',
        'Examination': 'bg-red-100 text-red-800',
        'Orientation': 'bg-indigo-100 text-indigo-800',
        'Complaint': 'bg-red-100 text-red-800',
        'Partnership Inquiry': 'bg-pink-100 text-pink-800',
        'Registration': 'bg-green-100 text-green-800',
        'Other': 'bg-gray-100 text-gray-800'
    };
    return colors[purpose] || 'bg-gray-100 text-gray-800';
};


// ============================================================================
// WATCHERS
// ============================================================================
watch(() => Array.from(selectedLogbookIds.value), () => {
    if (props.logbookEntries?.data) {
        const allCurrentPageSelected = props.logbookEntries.data.every(entry =>
            selectedLogbookIds.value.has(entry.logbook_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });
</script>

<template>
    <Head title="PESO | Logbook"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Logbook"
                    subtitle="Track the logbook of visitors." />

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

                            <Filter name="visitor_type" v-model="visitor_type" @change="updateTable">
                                <option value="" disabled selected>Visitor Type</option>
                                <option value="">All Types</option>
                                <option value="Walk-in Applicant">Walk-in Applicant</option>
                                <option value="SPES Student">SPES Student</option>
                                <option value="Partner Organization">Partner Organization</option>
                                <option value="Government Official">Government Official</option>
                                <option value="General Public">General Public</option>
                                <option value="Other">Other</option>
                            </Filter>

                            <Filter name="purpose" v-model="purpose" @change="updateTable">
                                <option value="" disabled selected>Purpose</option>
                                <option value="">All Purposes</option>
                                <option value="Application Inquiry">Application Inquiry</option>
                                <option value="Document Submission">Document Submission</option>
                                <option value="Follow-up">Follow-up</option>
                                <option value="Interview">Interview</option>
                                <option value="Examination">Examination</option>
                                <option value="Orientation">Orientation</option>
                                <option value="Complaint">Complaint</option>
                                <option value="Partnership Inquiry">Partnership Inquiry</option>
                                <option value="Registration">Registration</option>
                                <option value="Other">Other</option>
                            </Filter>

                            <Sort name="sort" v-model="sort" @change="updateTable">
                                <option value="recent" disabled selected>Sort By</option>
                                <option value="recent">Recent</option>
                                <option value="oldest">Oldest</option>
                                <option value="visitor_asc">Visitor (A-Z)</option>
                                <option value="visitor_desc">Visitor (Z-A)</option>
                                <option value="duration_asc">Duration (Short-Long)</option>
                                <option value="duration_desc">Duration (Long-Short)</option>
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
                            <TableHead>Visitor</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Purpose</TableHead>
                            <!--
                            <TableHead>Duration</TableHead>
                            <TableHead>Attended By</TableHead>
                            <TableHead>Contact</TableHead> -->
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(entry, index) in logbookEntries.data" :key="entry.logbook_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedLogbookIds.has(entry.logbook_id) }"
                            @click="handleRowClick($event, entry.logbook_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + entry.logbook_id" type="checkbox"
                                        :checked="selectedLogbookIds.has(entry.logbook_id)"
                                        @change="handleCheckboxChange($event, entry.logbook_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (logbookEntries.current_page - 1) * logbookEntries.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ formatDateTime(entry.log_date, entry.time_in) }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ entry.visitor_name }}</div>
                                <div v-if="entry.organization" class="text-sm text-gray-500">{{ entry.organization }}</div>
                            </TableData>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span :class="getVisitorTypeBadgeColor(entry.visitor_type)"
                                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                                    {{ entry.visitor_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span :class="getPurposeBadgeColor(entry.purpose)"
                                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                                    {{ entry.purpose }}
                                </span>
                                <div v-if="entry.purpose_details" class="text-xs text-gray-500 mt-1 max-w-xs truncate" :title="entry.purpose_details">
                                    {{ entry.purpose_details }}
                                </div>
                            </td>
                            <!--
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ formatDuration(entry.time_in, entry.time_out) }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ entry.attended_by_name || 'Not specified' }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-500">
                                <div v-if="entry.contact_number">{{ entry.contact_number }}</div>
                                <div v-if="entry.address" class="text-xs text-gray-400 truncate max-w-xs" :title="entry.address">
                                    {{ entry.address }}
                                </div>
                            </TableData> -->
                        </tr>
                    </template>
                </Table>

                <!-- Empty State -->
                <div v-if="logbookEntries?.data?.length === 0" class="text-center py-12">
                    <div class="mx-auto h-12 w-12 text-gray-400">
                        <i class="fas fa-book text-4xl"></i>
                    </div>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No logbook entries found</h3>
                    <p class="mt-1 text-sm text-gray-500">Try adjusting your filters or check back later.</p>
                </div>

                <!-- Pagination -->
                <Pagination v-if="logbookEntries?.data?.length > 0"
                    :prev-page-url="logbookEntries.prev_page_url"
                    :next-page-url="logbookEntries.next_page_url"
                    :from="logbookEntries.from"
                    :to="logbookEntries.to"
                    :total="logbookEntries.total"
                    @prev="goToPage"
                    @next="goToPage" />
            </div>
        </div>
    </div>
</template>
