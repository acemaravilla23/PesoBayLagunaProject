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
import SpesDetailsModal from '@/Components/Modal/Spes/SpesDetailsModal.vue';
import ExportModal from '@/Components/Modal/Applicant/ExportModal.vue';
import ImportModal from '@/Components/Modal/Applicant/ImportModal.vue';

import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';
import axios from 'axios';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    spesScholars: Object,
    perPage: String,
    status: String,
    search: String,
    sort: String,
    district: String,
    classification: String,
    ongoingSpesBatch: Object,
});

// ============================================================================
// FILTERS MANAGEMENT
// ============================================================================
const filters = {
    perPage: ref(props.perPage || '10'),
    status: ref(props.status || 'Ongoing'),
    search: ref(props.search || ''),
    sort: ref(props.sort || 'lastname_asc'),
    district: ref(props.district || 'All'),
    classification: ref(props.classification || 'All'),
};

// ============================================================================
// TABLE SELECTION MANAGEMENT
// ============================================================================
const selectedSpesIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);

// ============================================================================
// MODAL STATE MANAGEMENT
// ============================================================================
const modals = {
    showDetails: ref(false),
    selectedSpes: ref(null),
    showExport: ref(false),
    showImport: ref(false),
};

const showDataDropdown = ref(false);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    if (!props.spesScholars?.data || props.spesScholars.data.length === 0) {
        return false;
    }
    return props.spesScholars.data.every(spes =>
        selectedSpesIds.value.has(spes.availment_id)
    );
});

const someChecked = computed(() => {
    if (!props.spesScholars?.data) return false;
    return props.spesScholars.data.some(spes =>
        selectedSpesIds.value.has(spes.availment_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedSpesIds.value.size;
});

const hasSpesBatch = computed(() => {
    return props.ongoingSpesBatch !== null && props.ongoingSpesBatch !== undefined;
});

// ============================================================================
// TABLE UPDATE AND NAVIGATION
// ============================================================================
const updateTable = () => {
    router.get(route('spes_management'), {
        perPage: filters.perPage.value,
        status: filters.status.value,
        search: filters.search.value,
        sort: filters.sort.value,
        classification: filters.classification.value,
        district: filters.district.value,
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
            classification: filters.classification.value,
            district: filters.district.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('spes_management'), {
        search: '',
        perPage: '10',
        status: 'Ongoing',
        sort: 'lastname_asc',
        classification: 'All',
        district: 'All',
    }, { preserveScroll: true });
};

// ============================================================================
// SELECTION MANAGEMENT
// ============================================================================
const handleSelectAllPages = () => {
    isAllPageSelection.value = true;
    checkAll.value = true;

    if (props.spesScholars?.data) {
        props.spesScholars.data.forEach(spes => {
            selectedSpesIds.value.add(spes.availment_id);
        });
    }

    Swal.fire({
        title: 'All Items Selected',
        text: `All ${props.spesScholars.total} SPES scholars have been selected across all pages.`,
        icon: 'info',
        confirmButtonColor: '#2563eb',
    });
};

const clearAllSelections = () => {
    selectedSpesIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

const toggleSelection = (availmentId) => {
    if (selectedSpesIds.value.has(availmentId)) {
        selectedSpesIds.value.delete(availmentId);
    } else {
        selectedSpesIds.value.add(availmentId);
    }
};

const handleRowClick = (event, availmentId) => {
    // Ignore clicks on inputs, links, or buttons
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }

    toggleSelection(availmentId);
};

const handleCheckboxChange = (event, availmentId) => {
    if (event.target.checked) {
        selectedSpesIds.value.add(availmentId);
    } else {
        selectedSpesIds.value.delete(availmentId);
    }
};

const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.spesScholars?.data) {
            if (event.target.checked) {
                props.spesScholars.data.forEach(spes => {
                    selectedSpesIds.value.add(spes.availment_id);
                });
            } else {
                props.spesScholars.data.forEach(spes => {
                    selectedSpesIds.value.delete(spes.availment_id);
                });
            }
        }
    }
};

// ============================================================================
// BULK ACTIONS
// ============================================================================
const showSuccessMessage = (count, action) => {
    Swal.fire({
        title: `${action} Successful!`,
        text: `${count} SPES scholar(s) have been successfully ${action.toLowerCase()}.`,
        icon: 'success',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay',
    });
    clearAllSelections();
};

const bulkChangeToComplete = () => {
    if (selectedSpesIds.value.size === 0) return;

    Swal.fire({
        title: 'Complete Current Availments?',
        html: `This will complete the current availments for ${selectedSpesIds.value.size} selected SPES scholars:<br/>
               • <strong>Current availment</strong> → "Completed"<br/>
               • <strong>Next availment</strong> → Created with "For Renewal" status<br/>
               • <strong>Final availments</strong> (College 4th, SHS 2nd) → Archived<br/><br/>
               Are you sure you want to continue?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Complete!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('spes_management.bulk.complete'), {
                ids: Array.from(selectedSpesIds.value)
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.success) {
                        showSuccessMessage(selectedSpesIds.value.size, 'Completed');
                    } else if (page.props.flash?.error) {
                        Swal.fire({
                            title: 'Error!',
                            text: page.props.flash.error,
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                        });
                    }
                },
                onError: (errors) => {
                    Swal.fire({
                        title: 'Error!',
                        text: 'Failed to complete availments. Please try again.',
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                    });
                }
            });
        }
    });
};

// ============================================================================
// SPES DETAILS FUNCTIONS
// ============================================================================
const openSpesDetails = (spes) => {
    modals.selectedSpes.value = spes;
    modals.showDetails.value = true;

    axios.get(route('spes_management.details', spes.availment_id))
        .then((resp) => {
            if (resp.data && resp.data.success) {
                modals.selectedSpes.value = resp.data.data;
            }
        })
        .catch(() => {
            Swal.fire({
                title: 'Error',
                text: 'Failed to load SPES details.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay',
            });
        });
};

const closeSpesDetails = () => {
    modals.showDetails.value = false;
};

// ============================================================================
// DATA FUNCTIONS (IMPORT/EXPORT)
// ============================================================================
const exportSpes = () => {
    modals.showExport.value = true;
    showDataDropdown.value = false;
};

const importSpes = () => {
    modals.showImport.value = true;
    showDataDropdown.value = false;
};

const toggleDataDropdown = () => {
    showDataDropdown.value = !showDataDropdown.value;
};

// Close dropdown when clicking outside
const handleClickOutside = (event) => {
    const dropdown = event.target.closest('.relative');
    if (!dropdown) {
        showDataDropdown.value = false;
    }
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => Array.from(selectedSpesIds.value), () => {
    if (props.spesScholars?.data) {
        const allCurrentPageSelected = props.spesScholars.data.every(spes =>
            selectedSpesIds.value.has(spes.availment_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });

watch(() => props.spesScholars?.current_page, () => {
    if (props.spesScholars?.data) {
        checkAll.value = props.spesScholars.data.every(spes =>
            selectedSpesIds.value.has(spes.availment_id)
        );
    }
}, { immediate: true });

// ============================================================================
// LIFECYCLE HOOKS
// ============================================================================
onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

</script>

<template>

    <Head title="PESO | SPES Management"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="SPES Management" subtitle="Manage SPES scholars and their availments." />

                <!-- SPES Batch Display -->
                <div class="flex items-center space-x-2 mb-3 md:mb-0 ml-2">
                    <template v-if="hasSpesBatch">
                        <label for="spes-batch" class="text-xs md:text-sm font-medium text-gray-700">SPES Batch:</label>
                        <input readonly id="spes-batch" :value="ongoingSpesBatch?.spes_batch || 'No Batch'" type="text"
                            placeholder="SPES-AY-2025"
                            class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-40 cursor-not-allowed bg-gray-50">
                    </template>
                    <template v-else>
                        <div class="px-3 py-2 text-xs md:text-sm text-gray-500 bg-gray-50 rounded-md">
                            No active SPES batch
                        </div>
                    </template>

                    <!-- District Filter beside SPES Batch -->
                    <label for="district-filter" class="text-xs md:text-sm font-medium text-gray-700">District:</label>
                    <select id="district-filter" v-model="filters.district.value" @change="updateTable"
                        class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-32 cursor-pointer bg-white border border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                        <option value="All">All District</option>
                        <option value="Local">Local</option>
                        <option value="Provincial">Provincial</option>
                    </select>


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
                            <button @click="bulkChangeToComplete" v-if="filters.status.value === 'Ongoing'"
                                class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                Complete Availments
                            </button>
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

                            <Filter name="classification" v-model="filters.classification.value" @change="updateTable">
                                <option value="All" disabled selected>Classification</option>
                                <option value="All">All</option>
                                <option value="SHS">SHS</option>
                                <option value="College">College</option>
                            </Filter>

                            <Sort name="sort" v-model="filters.sort.value" @change="updateTable">
                                <option value="lastname_asc" disabled selected>Sort By</option>
                                <option value="recent">Recent</option>
                                <option value="oldest">Oldest</option>
                                <option value="lastname_asc">Lastname (A-Z)</option>
                                <option value="lastname_desc">Lastname (Z-A)</option>
                                <option value="age_asc">Age (0-9)</option>
                                <option value="age_desc">Age (9-0)</option>
                                <option value="spes_id_asc">SPES ID (0-9)</option>
                                <option value="spes_id_desc">SPES ID (9-0)</option>
                                <option value="availment_asc">Availment (1-4)</option>
                                <option value="availment_desc">Availment (4-1)</option>
                                <option value="brgy_asc">Barangay (A-Z)</option>
                                <option value="brgy_desc">Barangay (Z-A)</option>
                            </Sort>

                            <!-- Data Actions Dropdown -->
                            <div class="relative">
                                <button @click="toggleDataDropdown"
                                    class="button-primary flex flex-row items-center gap-2 px-3 py-1.5 text-xs rounded-sm font-medium sm:py-2 sm:w-auto">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    Data
                                    <svg class="w-3 h-3 transition-transform"
                                        :class="{ 'rotate-180': showDataDropdown }" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div v-if="showDataDropdown"
                                    class="absolute right-0 top-full mt-1 w-40 bg-white rounded-md shadow-lg border border-gray-200 z-10">
                                    <div class="py-1">
                                        <button @click="exportSpes"
                                            class="flex items-center w-full px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 hover:text-gray-900">
                                            <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            Export
                                        </button>
                                        <button @click="importSpes"
                                            class="flex items-center w-full px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 hover:text-gray-900">
                                            <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                            </svg>
                                            Import
                                        </button>
                                    </div>
                                </div>
                            </div>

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
                            <TableHead>SPES ID No</TableHead>
                            <TableHead>Fullname</TableHead>
                            <TableHead>Barangay</TableHead>
                            <TableHead>Sex</TableHead>
                            <TableHead>Age</TableHead>
                            <TableHead class="whitespace-nowrap">District</TableHead>
                            <TableHead>Classification</TableHead>
                            <TableHead class="whitespace-nowrap">Availment</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Action</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(spes, index) in spesScholars.data" :key="spes.availment_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedSpesIds.has(spes.availment_id) }"
                            @click="handleRowClick($event, spes.availment_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + spes.availment_id" type="checkbox"
                                        :checked="selectedSpesIds.has(spes.availment_id)"
                                        @change="handleCheckboxChange($event, spes.availment_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (spesScholars.current_page - 1) * spesScholars.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 font-semibold">
                                {{ spes.spes_id_no }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                <span class="font-semibold">{{ spes.lastname }},</span>
                                {{ spes.firstname }}
                                {{ spes.middle }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ (spes.barangay || '').toUpperCase() }}
                            </TableData>
                            <TableData>
                                {{ spes.sex }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ spes.age }} years old
                            </TableData>
                            <TableData>
                                {{ spes.district }}
                            </TableData>
                            <TableData>
                                {{ spes.avail_type }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ spes.avail_no }}
                            </TableData>

                            <td class="px-4 py-3">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md whitespace-nowrap" :class="{
                                    'bg-green-100 text-green-800': spes.status === 'Completed',
                                    'bg-blue-100 text-blue-800': spes.status === 'Ongoing',
                                    'bg-yellow-100 text-yellow-800': spes.status === 'For Renewal',
                                    'bg-gray-100 text-gray-800': spes.status === 'Archived'
                                }">
                                    {{ spes.status }}
                                </span>
                            </td>

                            <td class="px-4 py-3 flex items-center space-x-2">
                                <button @click.stop="openSpesDetails(spes)"
                                    class="text-xs font-medium text-blue-600 hover:underline hover:text-blue-600">
                                    View Details
                                </button>
                            </td>

                        </tr>
                    </template>
                </Table>

                <!-- Modals -->
                <SpesDetailsModal :is-open="modals.showDetails.value" :spes="modals.selectedSpes.value"
                    @close="closeSpesDetails" />

                <ExportModal :is-open="modals.showExport.value"
                    :current-status="filters.status.value"
                    :export-route="'spes_management.export'"
                    :entity-type="'scholar'"
                    :filters="{
                        perPage: filters.perPage.value,
                        status: filters.status.value,
                        search: filters.search.value,
                        sort: filters.sort.value,
                        classification: filters.classification.value,
                        district: filters.district.value,
                    }"
                    @close="modals.showExport.value = false" />

                <ImportModal
                    :is-open="modals.showImport.value"
                    :import-route="'spes_management.import'"
                    :entity-type="'scholar'"
                    :ongoing-spes-batch="ongoingSpesBatch"
                    @close="modals.showImport.value = false" />

                <Pagination :prev-page-url="spesScholars.prev_page_url" :next-page-url="spesScholars.next_page_url"
                    :from="spesScholars.from" :to="spesScholars.to" :total="spesScholars.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>
</template>
