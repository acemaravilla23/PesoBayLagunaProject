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

import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    spesScholars: Object,
    perPage: String,
    search: String,
    sort: String,
    classification: String,
    district: String,
    batch: String,
    availableBatches: Array,
});

// ============================================================================
// FILTERS MANAGEMENT
// ============================================================================
const filters = {
    perPage: ref(props.perPage || '10'),
    search: ref(props.search || ''),
    sort: ref(props.sort || 'lastname_asc'),
    classification: ref(props.classification || 'All'),
    district: ref(props.district || 'All'),
    batch: ref(props.batch || 'All'),
};

// ============================================================================
// MODAL STATE MANAGEMENT
// ============================================================================
const modals = {
    showDetails: ref(false),
    selectedSpes: ref(null),
};

// ============================================================================
// TABLE UPDATE AND NAVIGATION
// ============================================================================
const updateTable = () => {
    router.get(route('employment_history'), {
        perPage: filters.perPage.value,
        search: filters.search.value,
        sort: filters.sort.value,
        classification: filters.classification.value,
        district: filters.district.value,
        batch: filters.batch.value,
    }, { preserveState: true, preserveScroll: true });
};

const searchTable = debounce(() => {
    updateTable();
}, 500);

const goToPage = (url) => {
    if (url) {
        router.get(url, {
            perPage: filters.perPage.value,
            search: filters.search.value,
            sort: filters.sort.value,
            classification: filters.classification.value,
            district: filters.district.value,
            batch: filters.batch.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('employment_history'), {
        search: '',
        perPage: '10',
        sort: 'lastname_asc',
        classification: 'All',
        district: 'All',
        batch: 'All',
    }, { preserveScroll: true });
};

// ============================================================================
// SPES DETAILS FUNCTIONS
// ============================================================================
const openSpesDetails = (spes) => {
    modals.selectedSpes.value = spes;
    modals.showDetails.value = true;
};

const closeSpesDetails = () => {
    modals.showDetails.value = false;
};

// ============================================================================
// DATA FUNCTIONS
// ============================================================================
const exportData = () => {
    // Build export URL with current filters
    const params = new URLSearchParams();
    params.append('perPage', filters.perPage.value);
    params.append('search', filters.search.value);
    params.append('sort', filters.sort.value);
    params.append('classification', filters.classification.value);
    params.append('district', filters.district.value);
    params.append('batch', filters.batch.value);

    // Open export URL in new tab
    window.open(route('employment_history.export') + '?' + params.toString(), '_blank');
};

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================
const getStatusBadgeClass = (status) => {
    switch (status) {
        case 'Completed':
            return 'bg-green-100 text-green-800';
        case 'Rejected':
            return 'bg-red-100 text-red-800';
        case 'Archived':
            return 'bg-blue-100 text-blue-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

// ============================================================================
// LIFECYCLE HOOKS
// ============================================================================
onMounted(() => {
    // No setup needed currently
});

onUnmounted(() => {
    // No cleanup needed currently
});

</script>

<template>

    <Head title="PESO | Employment History"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Employment History"
                    subtitle="View detailed records of previous SPES employment program participants." />

                <!-- Batch Filter Display -->
                <div class="flex items-center space-x-2 mb-3 md:mb-0 ml-2">
                    <label for="batch-filter" class="text-xs md:text-sm font-medium text-gray-700">Batch:</label>
                    <select id="batch-filter" v-model="filters.batch.value" @change="updateTable"
                        class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-40">
                        <option value="All">All Batches</option>
                        <option v-for="batchOption in availableBatches" :key="batchOption" :value="batchOption">
                            {{ batchOption }}
                        </option>
                    </select>

                    <!-- District Filter beside SPES Batch -->
                    <label for="district-filter" class="text-xs md:text-sm font-medium text-gray-700">District:</label>
                    <select id="district-filter" name="district" v-model="filters.district.value" @change="updateTable"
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
                        <span class="text-sm font-medium text-gray-400">{{ spesScholars?.total || 0 }} total records</span>
                    </div>

                    <div class="flex items-center space-x-2 flex-wrap">
                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                            <Search v-model="filters.search.value" @search="searchTable" />
                            <ResetButton @reset="resetFilters" />
                            <Entries v-model="filters.perPage.value" @change="updateTable" />
                        </div>

                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">

                            <!--
                            <Filter name="district" v-model="filters.district.value" @change="updateTable">
                                <option value="All" disabled selected>District</option>
                                <option value="All">All</option>
                                <option value="Local">Local</option>
                                <option value="Provincial">Provincial</option>
                            </Filter> -->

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
                                <option value="batch_asc">Batch (A-Z)</option>
                                <option value="batch_desc">Batch (Z-A)</option>
                                <option value="brgy_asc">Barangay (A-Z)</option>
                                <option value="brgy_desc">Barangay (Z-A)</option>
                            </Sort>

                            <!--
                            <button @click="exportData"
                                class="button-primary flex flex-row items-center gap-2 px-3 py-1.5 text-xs rounded-sm font-medium sm:py-2 sm:w-auto">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Export CSV
                            </button> -->

                        </div>
                    </div>
                </div>

                <!-- Table -->
                <Table>
                    <template #headers>
                        <tr>
                            <TableHead class="!px-2">No</TableHead>
                            <TableHead>SPES ID No</TableHead>
                            <TableHead>Fullname</TableHead>
                            <TableHead>Barangay</TableHead>
                            <TableHead>Sex</TableHead>
                            <TableHead>Age</TableHead>
                            <TableHead class="whitespace-nowrap">District</TableHead>
                            <TableHead>Classification</TableHead>
                            <TableHead>Batch</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Action</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(spes, index) in spesScholars.data" :key="spes.spes_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item">
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (spesScholars.current_page - 1) * spesScholars.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 font-semibold">
                                {{ spes.spes_id_no }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 ">
                                <span class="font-semibold">{{ spes.lastname }},</span>
                                {{ spes.firstname }}
                                {{ spes.middle }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ spes.barangay?.toUpperCase() }}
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
                                {{ spes.classification }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ spes.batch }}
                            </TableData>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-blue-100 text-blue-800"
                                    :class="getStatusBadgeClass(spes.status)">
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

                <Pagination :prev-page-url="spesScholars.prev_page_url" :next-page-url="spesScholars.next_page_url"
                    :from="spesScholars.from" :to="spesScholars.to" :total="spesScholars.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>
</template>
