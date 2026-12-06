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
import AnnouncementModal from '@/Components/Modal/Announcement/AnnouncementModal.vue';
import AnnouncementEditModal from '@/Components/Modal/Announcement/AnnouncementEditModal.vue';
import AnnouncementCreateModal from '@/Components/Modal/Announcement/AnnouncementCreateModal.vue';

import { ref, computed, watch } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    announcements: Object,
    perPage: String,
    status: String,
    district: String,
    search: String,
    sort: String,
});

// ============================================================================
// FILTERS MANAGEMENT
// ============================================================================
const filters = {
    perPage: ref(props.perPage || '10'),
    status: ref(props.status || 'Published'),
    district: ref(props.district || 'All'),
    search: ref(props.search || ''),
    sort: ref(props.sort || 'publish_date_desc'),
};

// ============================================================================
// TABLE SELECTION MANAGEMENT
// ============================================================================
const selectedAnnouncementIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);

// ============================================================================
// MODAL STATE MANAGEMENT
// ============================================================================
const modals = {
    showDetails: ref(false),
    showEdit: ref(false),
    showCreate: ref(false),
    selectedAnnouncement: ref(null),
};

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    if (!props.announcements?.data || props.announcements.data.length === 0) {
        return false;
    }
    return props.announcements.data.every(announcement =>
        selectedAnnouncementIds.value.has(announcement.announcement_id)
    );
});

const someChecked = computed(() => {
    if (!props.announcements?.data) return false;
    return props.announcements.data.some(announcement =>
        selectedAnnouncementIds.value.has(announcement.announcement_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedAnnouncementIds.value.size;
});

// Smart bulk action logic
const getBulkActionInfo = computed(() => {
    if (!props.announcements?.data || selectedAnnouncementIds.value.size === 0) {
        return { action: null, label: '', color: '' };
    }

    const selectedAnnouncements = props.announcements.data.filter(announcement =>
        selectedAnnouncementIds.value.has(announcement.announcement_id)
    );

    // Check if all selected announcements have the same published status
    const publishedStatuses = [...new Set(selectedAnnouncements.map(a => a.is_published))];

    if (publishedStatuses.length === 1) {
        const isPublished = publishedStatuses[0];
        if (isPublished) {
            return {
                action: 'unpublish',
                label: 'Unpublish Selected',
                color: 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200'
            };
        } else {
            return {
                action: 'publish',
                label: 'Publish Selected',
                color: 'bg-green-100 text-green-800 hover:bg-green-200'
            };
        }
    }

    // Mixed statuses - no action available
    return {
        action: null,
        label: '',
        color: ''
    };
});

// ============================================================================
// TABLE UPDATE AND NAVIGATION
// ============================================================================
const updateTable = () => {
    router.get(route('announcement_management'), {
        perPage: filters.perPage.value,
        status: filters.status.value,
        district: filters.district.value,
        search: filters.search.value,
        sort: filters.sort.value,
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
            district: filters.district.value,
            search: filters.search.value,
            sort: filters.sort.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('announcement_management'), {
        search: '',
        perPage: '10',
        status: 'Published',
        district: 'All',
        sort: 'publish_date_desc',
    }, { preserveScroll: true });
};

// ============================================================================
// SELECTION MANAGEMENT
// ============================================================================
const handleSelectAllPages = () => {
    isAllPageSelection.value = true;
    checkAll.value = true;

    if (props.announcements?.data) {
        props.announcements.data.forEach(announcement => {
            selectedAnnouncementIds.value.add(announcement.announcement_id);
        });
    }

    Swal.fire({
        title: 'All Items Selected',
        text: `All ${props.announcements.total} announcements have been selected across all pages.`,
        icon: 'info',
        confirmButtonColor: '#2563eb',
    });
};

const clearAllSelections = () => {
    selectedAnnouncementIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

const toggleSelection = (announcementId) => {
    if (selectedAnnouncementIds.value.has(announcementId)) {
        selectedAnnouncementIds.value.delete(announcementId);
    } else {
        selectedAnnouncementIds.value.add(announcementId);
    }
};

const handleRowClick = (event, announcementId) => {
    // Ignore clicks on inputs, links, or buttons
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }

    toggleSelection(announcementId);
};

const handleCheckboxChange = (event, announcementId) => {
    if (event.target.checked) {
        selectedAnnouncementIds.value.add(announcementId);
    } else {
        selectedAnnouncementIds.value.delete(announcementId);
    }
};

const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.announcements?.data) {
            if (event.target.checked) {
                props.announcements.data.forEach(announcement => {
                    selectedAnnouncementIds.value.add(announcement.announcement_id);
                });
            } else {
                props.announcements.data.forEach(announcement => {
                    selectedAnnouncementIds.value.delete(announcement.announcement_id);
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
        text: `${count} announcement(s) have been successfully ${action.toLowerCase()}.`,
        icon: 'success',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay',
    });
    clearAllSelections();
};

const bulkPublish = () => {
    if (selectedAnnouncementIds.value.size === 0) return;

    Swal.fire({
        title: 'Publish Announcements?',
        text: `This will publish ${selectedAnnouncementIds.value.size} selected announcements. Are you sure?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Publish!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('announcements.bulk-update-status'), {
                ids: Array.from(selectedAnnouncementIds.value),
                is_published: true
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    showSuccessMessage(selectedAnnouncementIds.value.size, 'Published');
                }
            });
        }
    });
};

const bulkUnpublish = () => {
    if (selectedAnnouncementIds.value.size === 0) return;

    Swal.fire({
        title: 'Unpublish Announcements?',
        text: `This will unpublish ${selectedAnnouncementIds.value.size} selected announcements. Are you sure?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Unpublish!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('announcements.bulk-update-status'), {
                ids: Array.from(selectedAnnouncementIds.value),
                is_published: false
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    showSuccessMessage(selectedAnnouncementIds.value.size, 'Unpublished');
                }
            });
        }
    });
};

const bulkDelete = () => {
    if (selectedAnnouncementIds.value.size === 0) return;

    Swal.fire({
        title: 'Delete Announcements?',
        text: `This will permanently delete ${selectedAnnouncementIds.value.size} selected announcements. This action cannot be undone. Are you sure?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Delete!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('announcements.bulk-delete'), {
                ids: Array.from(selectedAnnouncementIds.value)
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    showSuccessMessage(selectedAnnouncementIds.value.size, 'Deleted');
                }
            });
        }
    });
};

// ============================================================================
// ANNOUNCEMENT ACTIONS
// ============================================================================
const openAnnouncementDetails = (announcement) => {
    modals.selectedAnnouncement.value = announcement;
    modals.showDetails.value = true;
};

const openAnnouncementEdit = (announcement) => {
    modals.selectedAnnouncement.value = announcement;
    modals.showEdit.value = true;
};

const closeAnnouncementDetails = () => {
    modals.showDetails.value = false;
    modals.selectedAnnouncement.value = null;
};

const closeAnnouncementEdit = () => {
    modals.showEdit.value = false;
    modals.selectedAnnouncement.value = null;
};

const openAnnouncementCreate = () => {
    modals.showCreate.value = true;
};

const closeAnnouncementCreate = () => {
    modals.showCreate.value = false;
};

const toggleAnnouncementStatus = (announcement) => {
    const action = announcement.is_published ? 'unpublish' : 'publish';

    Swal.fire({
        title: `${action.charAt(0).toUpperCase() + action.slice(1)} Announcement?`,
        text: `Are you sure you want to ${action} this announcement?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: `Yes, ${action.charAt(0).toUpperCase() + action.slice(1)}!`
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('announcements.toggle-status', announcement.announcement_id), {}, {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Success!',
                        text: `Announcement ${action}ed successfully.`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                    });
                }
            });
        }
    });
};

const formatDateTime = (dateString) => {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    });
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => Array.from(selectedAnnouncementIds.value), () => {
    if (props.announcements?.data) {
        const allCurrentPageSelected = props.announcements.data.every(announcement =>
            selectedAnnouncementIds.value.has(announcement.announcement_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });

watch(() => props.announcements?.current_page, () => {
    if (props.announcements?.data) {
        checkAll.value = props.announcements.data.every(announcement =>
            selectedAnnouncementIds.value.has(announcement.announcement_id)
        );
    }
}, { immediate: true });

</script>

<template>
    <Head title="PESO | Announcement Management"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Announcement Management" subtitle="Manage SPES program announcements and notifications." />

                <!-- Action Buttons -->
                <div class="flex items-center space-x-2 mb-3 md:mb-0 ml-2">
                    <button @click="openAnnouncementCreate"
                        class="button-primary flex items-center gap-2 px-3 py-1.5 text-xs rounded-sm font-medium sm:py-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Create Announcement
                    </button>
                </div>
            </div>

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

                <!-- Table Controls -->
                <div class="flex items-center justify-between flex-wrap space-x-2">
                    <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                        <span class="text-sm font-medium text-gray-400">{{ selectedCount }} item(s) selected</span>

                        <!-- Smart Bulk Action Buttons -->
                        <div v-if="selectedCount > 0" class="flex space-x-2">
                            <button v-if="getBulkActionInfo.action === 'publish'" @click="bulkPublish"
                                :class="getBulkActionInfo.color"
                                class="text-xs font-medium px-2 py-1 rounded">
                                {{ getBulkActionInfo.label }}
                            </button>
                            <button v-if="getBulkActionInfo.action === 'unpublish'" @click="bulkUnpublish"
                                :class="getBulkActionInfo.color"
                                class="text-xs font-medium px-2 py-1 rounded">
                                {{ getBulkActionInfo.label }}
                            </button>
                            <button @click="bulkDelete"
                                class="text-xs font-medium px-2 py-1 bg-red-100 text-red-800 rounded hover:bg-red-200">
                                Delete Selected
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
                            <Filter name="district" v-model="filters.district.value" @change="updateTable">
                                <option value="All">All Districts</option>
                                <option value="Local">Local</option>
                                <option value="Provincial">Provincial</option>
                            </Filter>

                            <Filter name="status" v-model="filters.status.value" @change="updateTable">
                                <option value="Published">Published</option>
                                <option value="Unpublished">Unpublished</option>
                                <option value="Archived">Archived</option>
                            </Filter>

                            <Sort name="sort" v-model="filters.sort.value" @change="updateTable">
                                <option value="publish_date_desc" disabled selected>Sort By</option>
                                <option value="publish_date_desc">Publish Date (Recent)</option>
                                <option value="publish_date_asc">Publish Date (Oldest)</option>
                                <option value="title_asc">Title (A-Z)</option>
                                <option value="title_desc">Title (Z-A)</option>
                                <option value="priority_desc">Priority (High-Low)</option>
                                <option value="priority_asc">Priority (Low-High)</option>
                                <option value="created_at_desc">Created (Recent)</option>
                                <option value="created_at_asc">Created (Oldest)</option>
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
                            <TableHead>Title</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Target</TableHead>
                            <TableHead>District</TableHead>
                            <TableHead>Priority</TableHead>
                            <TableHead>Publish Date</TableHead>
                            <TableHead>Expiry Date</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Action</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(announcement, index) in announcements.data" :key="announcement.announcement_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedAnnouncementIds.has(announcement.announcement_id) }"
                            @click="handleRowClick($event, announcement.announcement_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + announcement.announcement_id" type="checkbox"
                                        :checked="selectedAnnouncementIds.has(announcement.announcement_id)"
                                        @change="handleCheckboxChange($event, announcement.announcement_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (announcements.current_page - 1) * announcements.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 font-semibold max-w-xs">
                                <div class="truncate" :title="announcement.title">
                                    {{ announcement.title }}
                                </div>
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-red-100 text-red-800': announcement.announcement_type === 'Urgent',
                                    'bg-purple-100 text-purple-800': announcement.announcement_type === 'Event',
                                    'bg-blue-100 text-blue-800': announcement.announcement_type === 'Application',
                                    'bg-green-100 text-green-800': announcement.announcement_type === 'Orientation',
                                    'bg-yellow-100 text-yellow-800': announcement.announcement_type === 'Deployment',
                                    'bg-indigo-100 text-indigo-800': announcement.announcement_type === 'Payroll',
                                    'bg-gray-100 text-gray-800': announcement.announcement_type === 'General'
                                }">
                                    {{ announcement.announcement_type }}
                                </span>
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ announcement.target_audience }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ announcement.district }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-red-100 text-red-800': announcement.priority === 'Critical',
                                    'bg-orange-100 text-orange-800': announcement.priority === 'High',
                                    'bg-blue-100 text-blue-800': announcement.priority === 'Normal',
                                    'bg-gray-100 text-gray-800': announcement.priority === 'Low'
                                }">
                                    {{ announcement.priority }}
                                </span>
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ formatDateTime(announcement.publish_date) }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ formatDateTime(announcement.expiry_date) }}
                            </TableData>
                            <td class="px-4 py-3">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-green-100 text-green-800': announcement.status === 'Published',
                                    'bg-yellow-100 text-yellow-800': announcement.status === 'Unpublished',
                                    'bg-blue-100 text-blue-800': announcement.status === 'Archived'
                                }">
                                    {{ announcement.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-start space-x-2">
                                    <!--
                                    <button @click.stop="openAnnouncementDetails(announcement)"
                                    class="text-xs font-medium text-blue-600 hover:underline hover:text-blue-600">
                                    View
                                    </button> -->
                                    <button @click.stop="openAnnouncementEdit(announcement)"
                                        class="text-xs font-medium text-yellow-600 hover:underline hover:text-yellow-600">
                                        Edit
                                    </button>
                                    <!--
                                    <button @click.stop="toggleAnnouncementStatus(announcement)"
                                        class="text-xs font-medium hover:underline"
                                        :class="announcement.is_published ? 'text-yellow-600' : 'text-blue-600'">
                                        {{ announcement.is_published ? 'Unpublish' : 'Publish' }}
                                    </button> -->
                                </div>
                            </td>
                        </tr>
                    </template>
                </Table>

                <!-- Modals -->
                <AnnouncementModal :is-open="modals.showDetails.value" :announcement="modals.selectedAnnouncement.value"
                    @close="closeAnnouncementDetails" />

                <AnnouncementEditModal :is-open="modals.showEdit.value" :announcement="modals.selectedAnnouncement.value"
                    @close="closeAnnouncementEdit" @updated="updateTable" />

                <AnnouncementCreateModal :is-open="modals.showCreate.value"
                    @close="closeAnnouncementCreate" @created="updateTable" />

                <Pagination :prev-page-url="announcements.prev_page_url" :next-page-url="announcements.next_page_url"
                    :from="announcements.from" :to="announcements.to" :total="announcements.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>
</template>
