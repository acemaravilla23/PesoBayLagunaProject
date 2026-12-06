<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MainTitle from '@/Components/Admin/MainTitle.vue';
import Search from '@/Components/ui/TableTools/Search.vue';
import ResetButton from '@/Components/ui/TableTools/ResetButton.vue';
import Entries from '@/Components/ui/TableTools/Entries.vue';
import ViewAs from '@/Components/ui/TableTools/ViewAs.vue';
import Pagination from '@/Components/ui/TableTools/Pagination.vue';
import Table from '@/Components/ui/Tables/Table.vue';
import TableHead from '@/Components/ui/Tables/TableHead.vue';
import TableData from '@/Components/ui/Tables/TableData.vue';
import { ref, computed, watch } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    accounts: Object,
    perPage: String,
    status: String,
    role: String,
    search: String,
    sort: String,
});

// ============================================================================
// REFS FOR FILTERS
// ============================================================================
const perPage = ref(props.perPage || '10');
const status = ref(props.status || 'Active');
const role = ref(props.role || 'All');
const search = ref(props.search || '');
const sort = ref(props.sort || 'lastname_asc');

// ============================================================================
// TABLE SELECTION
// ============================================================================
const selectedAccountIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    if (!props.accounts?.data || props.accounts.data.length === 0) {
        return false;
    }
    return props.accounts.data.every(account =>
        selectedAccountIds.value.has(account.account_id)
    );
});

const someChecked = computed(() => {
    if (!props.accounts?.data) return false;
    return props.accounts.data.some(account =>
        selectedAccountIds.value.has(account.account_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedAccountIds.value.size;
});

// ============================================================================
// UPDATE TABLE
// ============================================================================
const updateTable = () => {
    router.get(route('account_management'), {
        perPage: perPage.value,
        status: status.value,
        role: role.value,
        search: search.value,
        sort: sort.value,
    }, { preserveState: true, preserveScroll: true });
};

// ============================================================================
// SEARCH DEBOUNCE
// ============================================================================
const searchTable = debounce(() => {
    updateTable();
}, 500);

// ============================================================================
// PAGINATION
// ============================================================================
const goToPage = (url) => {
    if (url) {
        router.get(url, {
            perPage: perPage.value,
            status: status.value,
            role: role.value,
            search: search.value,
            sort: sort.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

// ============================================================================
// RESET FILTERS
// ============================================================================
const resetFilters = () => {
    router.get(route('account_management'), {
        search: '',
        perPage: '10',
        status: 'Active',
        role: 'All',
        sort: 'lastname_asc',
    }, { preserveScroll: true });
};

// ============================================================================
// SELECT ALL PAGES
// ============================================================================
const handleSelectAllPages = () => {
    isAllPageSelection.value = true;
    checkAll.value = true;

    if (props.accounts?.data) {
        props.accounts.data.forEach(account => {
            selectedAccountIds.value.add(account.account_id);
        });
    }

    Swal.fire({
        title: 'All Items Selected',
        text: `All ${props.accounts.total} accounts have been selected across all pages.`,
        icon: 'info',
        confirmButtonColor: '#2563eb',
    });
};

// ============================================================================
// CLEAR ALL SELECTIONS
// ============================================================================
const clearAllSelections = () => {
    selectedAccountIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

// ============================================================================
// TOGGLE ROW SELECTION
// ============================================================================
const toggleSelection = (accountId) => {
    if (selectedAccountIds.value.has(accountId)) {
        selectedAccountIds.value.delete(accountId);
    } else {
        selectedAccountIds.value.add(accountId);
    }
};

// ============================================================================
// HANDLING ROW CLICKS
// ============================================================================
const handleRowClick = (event, accountId) => {
    // Ignore clicks on inputs, links, or buttons
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }

    toggleSelection(accountId);
};

// ============================================================================
// HANDLE CHECKBOX CHANGE
// ============================================================================
const handleCheckboxChange = (event, accountId) => {
    if (event.target.checked) {
        selectedAccountIds.value.add(accountId);
    } else {
        selectedAccountIds.value.delete(accountId);
    }
};

// ============================================================================
// HANDLE CHECK ALL CHANGE
// ============================================================================
const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.accounts?.data) {
            if (event.target.checked) {
                props.accounts.data.forEach(account => {
                    selectedAccountIds.value.add(account.account_id);
                });
            } else {
                props.accounts.data.forEach(account => {
                    selectedAccountIds.value.delete(account.account_id);
                });
            }
        }
    }
};

// ============================================================================
// ARCHIVE ACCOUNT MODAL
// ============================================================================
const archiveAccount = (accountId) => {
    console.log('Archive account called with ID:', accountId);
    console.log('Route URL:', route('account_management.archive', { id: accountId }));

    Swal.fire({
        title: 'Archive Account?',
        text: "This will move the account to archives.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, archive it!'
    }).then((result) => {
        if (result.isConfirmed) {
            console.log('Sending archive request for ID:', accountId);
            console.log('Route URL:', route('account_management.archive', { id: accountId }));
            router.post(route('account_management.archive', { id: accountId }), {}, {
                preserveScroll: true,
                onSuccess: (page) => {
                    console.log('Archive success response:', page);
                    Swal.fire({
                        title: 'Archived!',
                        text: 'The account has been successfully archived. Switch to "Archived" view to see archived accounts.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    // Refresh the table to show updated status
                    updateTable();
                },
                onError: (errors) => {
                    console.log('Archive error:', errors);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Failed to archive account.',
                        icon: 'error',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                }
            });
        }
    });
};

// ============================================================================
// UNARCHIVE ACCOUNT MODAL
// ============================================================================
const unarchiveAccount = (accountId) => {
    Swal.fire({
        title: 'Restore Account?',
        text: "This will restore the account to active.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, restore it!',
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('account_management.unarchive', { id: accountId }), {}, {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Restored!',
                        text: 'The account has been successfully restored.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    // Refresh the table to show updated status
                    updateTable();
                }
            });
        }
    });
};

// ============================================================================
// BULK ARCHIVE ACCOUNT MODAL
// ============================================================================
const bulkArchive = () => {
    if (selectedAccountIds.value.size === 0) return;

    Swal.fire({
        title: 'Archive Selected Accounts?',
        text: `This will archive ${selectedAccountIds.value.size} selected accounts.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, archive them!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('account_management.bulk.archive'), {
                ids: Array.from(selectedAccountIds.value)
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Archived!',
                        text: `${selectedAccountIds.value.size} accounts have been successfully archived.`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    clearAllSelections();
                    // Refresh the table to show updated status
                    updateTable();
                },
                onError: (errors) => {
                    Swal.fire({
                        title: 'Error!',
                        text: 'Failed to archive accounts.',
                        icon: 'error',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                }
            });
        }
    });
};

// ============================================================================
// BULK UNARCHIVE ACCOUNT MODAL
// ============================================================================
const bulkUnarchive = () => {
    if (selectedAccountIds.value.size === 0) return;

    Swal.fire({
        title: 'Restore Selected Accounts?',
        text: `This will restore ${selectedAccountIds.value.size} selected accounts.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, restore them!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('account_management.bulk.unarchive'), {
                ids: Array.from(selectedAccountIds.value)
            }, {
                preserveScroll: true,
                onSuccess: () => {

                    Swal.fire({
                        title: 'Restored!',
                        text: `${selectedAccountIds.value.size} accounts have been successfully restored.`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    clearAllSelections();
                    // Refresh the table to show updated status
                    updateTable();
                }
            });
        }
    });
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => Array.from(selectedAccountIds.value), () => {
    if (props.accounts?.data) {
        const allCurrentPageSelected = props.accounts.data.every(account =>
            selectedAccountIds.value.has(account.account_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });

watch(() => props.accounts?.current_page, () => {
    if (props.accounts?.data) {
        checkAll.value = props.accounts.data.every(account =>
            selectedAccountIds.value.has(account.account_id)
        );
    }
}, { immediate: true });
</script>

<template>

    <Head title="PESO | Account Management"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <MainTitle title="Account Management" subtitle="Review and manage user accounts in the SPES system." />

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

                <!-- Table Controls -->
                <div class="flex items-center justify-between flex-wrap space-x-2">
                    <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                        <span class="text-sm font-medium text-gray-400">{{ selectedCount }} item(s) selected</span>

                        <!-- Bulk Action Buttons - Show whenever items are selected -->
                        <div v-if="selectedCount > 0" class="flex space-x-2">
                            <button @click="bulkArchive" v-if="status === 'Active'"
                                class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                Archive Selected
                            </button>
                            <button @click="bulkUnarchive" v-if="status === 'Archived'"
                                class="text-xs font-medium px-2 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">
                                Restore Selected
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
                            <ViewAs v-model="status" @change="updateTable" value1="Active" value2="Archived" />

                            <div class="relative">
                                <select id="role" name="role" v-model="role" @change="updateTable"
                                    class="button-dropdown py-1.5 text-xs rounded-sm font-medium w-25 sm:py-2 sm:w-auto">
                                    <option value="All">All Roles</option>
                                    <option value="SPES">SPES</option>
                                    <option value="Applicant">Applicant</option>
                                </select>
                            </div>

                            <div class="relative">
                                <select id="sort" name="sort" v-model="sort" @change="updateTable"
                                    class="button-dropdown py-1.5 text-xs rounded-sm font-medium w-25 sm:py-2 sm:w-auto">
                                    <option value="lastname_asc">Sort By</option>
                                    <option value="recent">Recent</option>
                                    <option value="oldest">Oldest</option>
                                    <option value="lastname_asc">Lastname (A-Z)</option>
                                    <option value="lastname_desc">Lastname (Z-A)</option>
                                    <option value="email_asc">Email (A-Z)</option>
                                    <option value="email_desc">Email (Z-A)</option>
                                </select>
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

                                    <!-- Select all across all pages dropdown -->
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
                            <TableHead>Fullname</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Role</TableHead>
                            <TableHead>SPES Batch</TableHead>
                            <TableHead>SPES ID No</TableHead>
                            <TableHead class="whitespace-nowrap">Date Created</TableHead>
                            <TableHead>Email Status</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden">Action/s</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(account, index) in accounts.data" :key="account.account_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedAccountIds.has(account.account_id) }"
                            @click="handleRowClick($event, account.account_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + account.account_id" type="checkbox"
                                        :checked="selectedAccountIds.has(account.account_id)"
                                        @change="handleCheckboxChange($event, account.account_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (accounts.current_page - 1) * accounts.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 ">
                                {{ account.lastname }}, {{ account.firstname }}
                                {{ account.middle ? account.middle : '' }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ account.email }}
                            </TableData>
                            <TableData>
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-purple-100 text-purple-800': account.role === 'Admin',
                                    'bg-blue-100 text-blue-800': account.role === 'SPES',
                                    'bg-green-100 text-green-800': account.role === 'Applicant',
                                    'bg-gray-100 text-gray-800': !['Admin', 'SPES', 'Applicant'].includes(account.role)
                                }">
                                    {{ account.role }}
                                </span>
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ account.spes_batch || 'N/A' }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ account.spes_id || 'N/A' }}
                            </TableData>
                            <TableData>
                                {{ account.created_at ? new Date(account.created_at).toLocaleDateString() : 'N/A' }}
                            </TableData>
                            <TableData>
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-green-100 text-green-800': account.email_verified_at,
                                    'bg-red-100 text-red-800': !account.email_verified_at
                                }">
                                    {{ account.email_verified_at ? 'Verified' : 'Unverified' }}
                                </span>
                            </TableData>
                            <td class="px-4 py-3">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-green-100 text-green-800': account.status === 'Active',
                                    'bg-blue-100 text-blue-800': account.status === 'Archived',
                                    'bg-gray-100 text-gray-800': !['Active', 'Archived'].includes(account.status)
                                }">
                                    {{ account.status }}
                                </span>
                            </td>

                            <td class="px-1 py-3 hidden">
                                <button v-if="account.status === 'Active'"
                                    @click.stop="archiveAccount(account.account_id)"
                                    class="font-medium text-xs text-blue-600 hover:underline ms-3">Archive
                                </button>
                                <button v-else @click.stop="unarchiveAccount(account.account_id)"
                                    class="font-medium text-xs text-green-600 hover:underline ms-3">Unarchive
                                </button>
                            </td>
                        </tr>
                    </template>
                </Table>

                <Pagination :prev-page-url="accounts.prev_page_url"
                    :next-page-url="accounts.next_page_url" :from="accounts.from" :to="accounts.to"
                    :total="accounts.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>
</template>
