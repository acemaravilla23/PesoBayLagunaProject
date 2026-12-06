<script setup>
import AdminLayout from "@/Layouts/AdminLayout.vue";
import MainTitle from "@/Components/Admin/MainTitle.vue";
import Search from "@/Components/ui/TableTools/Search.vue";
import ResetButton from "@/Components/ui/TableTools/ResetButton.vue";
import Entries from "@/Components/ui/TableTools/Entries.vue";
import Filter from "@/Components/ui/TableTools/Filter.vue";
import Sort from "@/Components/ui/TableTools/Sort.vue";
import Pagination from "@/Components/ui/TableTools/Pagination.vue";
import Table from "@/Components/ui/Tables/Table.vue";
import TableHead from "@/Components/ui/Tables/TableHead.vue";
import TableData from "@/Components/ui/Tables/TableData.vue";
import ModalHeader from "@/Components/Modal/Components/ModalHeader.vue";
import CloseButton from "@/Components/Modal/Components/CloseButton.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';
import { Transition } from 'vue';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    payrolls: Object,
    payrollPeriods: Array,
    summary: Object,
    perPage: String,
    status: String,
    search: String,
    sort: String,
    period: String,
});

// ============================================================================
// REFS FOR FILTERS
// ============================================================================
const perPage = ref(props.perPage || '10');
const status = ref(props.status || 'All');
const search = ref(props.search || '');
const sort = ref(props.sort || 'recent');
const period = ref(props.period || 'All');

// ============================================================================
// TABLE SELECTION MANAGEMENT
// ============================================================================
const selectedPayrollIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);

// ============================================================================
// MODAL STATE
// ============================================================================
const showCreatePeriodModal = ref(false);
const showGenerateModal = ref(false);
const showUpdateStatusModal = ref(false);

const createPeriodForm = useForm({
    spes_batch_id: '',
    period_name: '',
    period_type: 'Bi-Weekly',
    start_date: '',
    end_date: '',
    cutoff_date: '',
    release_date: '',
});

const generatePayrollForm = useForm({
    period_id: '',
    daily_wage: 615.00,
});

const updateStatusForm = useForm({
    payroll_ids: [],
    status: 'Paid',
    payment_date: '',
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    if (!props.payrolls?.data || props.payrolls.data.length === 0) {
        return false;
    }
    return props.payrolls.data.every(payroll =>
        selectedPayrollIds.value.has(payroll.payroll_id)
    );
});

const someChecked = computed(() => {
    if (!props.payrolls?.data) return false;
    return props.payrolls.data.some(payroll =>
        selectedPayrollIds.value.has(payroll.payroll_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedPayrollIds.value.size;
});

const totalGrossPay = computed(() => {
    return props.summary?.total_gross_pay || 0;
});

const totalNetPay = computed(() => {
    return props.summary?.total_net_pay || 0;
});

const totalDeductions = computed(() => {
    return props.summary?.total_deductions || 0;
});

// ============================================================================
// UPDATE TABLE
// ============================================================================
const updateTable = () => {
    router.get(route('payroll_management'), {
        perPage: perPage.value,
        status: status.value,
        search: search.value,
        sort: sort.value,
        period: period.value,
    }, { preserveState: true, preserveScroll: true });
};

const searchTable = debounce(() => {
    updateTable();
}, 500);

const goToPage = (url) => {
    if (url) {
        router.get(url, {
            perPage: perPage.value,
            status: status.value,
            search: search.value,
            sort: sort.value,
            period: period.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('payroll_management'), {
        search: '',
        perPage: '10',
        status: 'All',
        sort: 'recent',
        period: 'All',
    }, { preserveScroll: true });
};

// ============================================================================
// SELECTION MANAGEMENT
// ============================================================================
const clearAllSelections = () => {
    selectedPayrollIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

const toggleSelection = (payrollId) => {
    if (selectedPayrollIds.value.has(payrollId)) {
        selectedPayrollIds.value.delete(payrollId);
    } else {
        selectedPayrollIds.value.add(payrollId);
    }
};

const handleRowClick = (event, payrollId) => {
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }
    toggleSelection(payrollId);
};

const handleCheckboxChange = (event, payrollId) => {
    if (event.target.checked) {
        selectedPayrollIds.value.add(payrollId);
    } else {
        selectedPayrollIds.value.delete(payrollId);
    }
};

const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.payrolls?.data) {
            if (event.target.checked) {
                props.payrolls.data.forEach(payroll => {
                    selectedPayrollIds.value.add(payroll.payroll_id);
                });
            } else {
                props.payrolls.data.forEach(payroll => {
                    selectedPayrollIds.value.delete(payroll.payroll_id);
                });
            }
        }
    }
};

// ============================================================================
// MODAL METHODS
// ============================================================================
const openCreatePeriodModal = () => {
    showCreatePeriodModal.value = true;
    createPeriodForm.reset();
};

const closeCreatePeriodModal = () => {
    showCreatePeriodModal.value = false;
    createPeriodForm.reset();
};

const createPeriod = () => {
    createPeriodForm.post(route('payroll_management.create_period'), {
        onSuccess: () => {
            Swal.fire({
                title: 'Success!',
                text: 'Payroll period created successfully.',
                icon: 'success',
                confirmButtonColor: '#2563eb',
            });
            closeCreatePeriodModal();
            router.reload();
        },
        onError: () => {
            Swal.fire({
                title: 'Error!',
                text: 'Failed to create payroll period.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
        }
    });
};

const openGenerateModal = () => {
    showGenerateModal.value = true;
    generatePayrollForm.reset();
    generatePayrollForm.daily_wage = 615.00;
};

const closeGenerateModal = () => {
    showGenerateModal.value = false;
    generatePayrollForm.reset();
};

const generatePayroll = () => {
    generatePayrollForm.post(route('payroll_management.generate'), {
        onSuccess: (page) => {
            Swal.fire({
                title: 'Success!',
                text: page.props.flash.message || 'Payroll generated successfully.',
                icon: 'success',
                confirmButtonColor: '#2563eb',
            });
            closeGenerateModal();
            router.reload();
        },
        onError: () => {
            Swal.fire({
                title: 'Error!',
                text: 'Failed to generate payroll.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
        }
    });
};

const openUpdateStatusModal = () => {
    if (selectedPayrollIds.value.size === 0) {
        Swal.fire({
            title: 'No Selection',
            text: 'Please select payroll records to update.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
        });
        return;
    }

    showUpdateStatusModal.value = true;
    updateStatusForm.reset();
    updateStatusForm.payroll_ids = Array.from(selectedPayrollIds.value);
};

const closeUpdateStatusModal = () => {
    showUpdateStatusModal.value = false;
    updateStatusForm.reset();
};

const updateStatus = () => {
    updateStatusForm.post(route('payroll_management.update_status'), {
        onSuccess: () => {
            Swal.fire({
                title: 'Success!',
                text: 'Payroll status updated successfully.',
                icon: 'success',
                confirmButtonColor: '#2563eb',
            });
            closeUpdateStatusModal();
            clearAllSelections();
            router.reload();
        },
        onError: () => {
            Swal.fire({
                title: 'Error!',
                text: 'Failed to update payroll status.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
        }
    });
};

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    }).format(amount);
};

const getStatusColor = (status) => {
    switch (status) {
        case 'Pending': return 'bg-yellow-100 text-yellow-800';
        case 'Paid': return 'bg-green-100 text-green-800';
        case 'Failed': return 'bg-red-100 text-red-800';
        default: return 'bg-gray-100 text-gray-800';
    }
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => Array.from(selectedPayrollIds.value), () => {
    if (props.payrolls?.data) {
        const allCurrentPageSelected = props.payrolls.data.every(payroll =>
            selectedPayrollIds.value.has(payroll.payroll_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });

watch(() => props.payrolls?.current_page, () => {
    if (props.payrolls?.data) {
        checkAll.value = props.payrolls.data.every(payroll =>
            selectedPayrollIds.value.has(payroll.payroll_id)
        );
    }
}, { immediate: true });
</script>

<template>
    <Head title="PESO | Payroll Management"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Payroll Management" subtitle="Manage payroll calculations and payments for SPES scholars." />

                <!-- Action Buttons -->
                <div class="flex items-center space-x-3 mb-3 md:mb-0 ml-2">
                    <button @click="openCreatePeriodModal" class="button-primary px-4 py-2 text-sm rounded-lg font-medium">
                        Create Period
                    </button>
                    <button @click="openGenerateModal" class="button-secondary px-4 py-2 text-sm rounded-lg font-medium">
                        Generate Payroll
                    </button>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white p-4 rounded-lg shadow border">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Records</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ summary?.total_records || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded-lg shadow border">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Gross Pay</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ formatCurrency(totalGrossPay) }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded-lg shadow border">
                    <div class="flex items-center">
                        <div class="p-2 bg-red-100 rounded-lg">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4m16 0l-4-4m4 4l-4 4M4 12l4-4m-4 4l4 4"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Deductions</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ formatCurrency(totalDeductions) }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded-lg shadow border">
                    <div class="flex items-center">
                        <div class="p-2 bg-purple-100 rounded-lg">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Net Pay</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ formatCurrency(totalNetPay) }}</p>
                        </div>
                    </div>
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
                            <button @click="openUpdateStatusModal"
                                class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                Update Status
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
                            <Filter name="status" v-model="status" @change="updateTable">
                                <option value="All">All Status</option>
                                <option value="Pending">Pending</option>
                                <option value="Paid">Paid</option>
                                <option value="Failed">Failed</option>
                            </Filter>

                            <Filter name="period" v-model="period" @change="updateTable">
                                <option value="All">All Periods</option>
                                <option v-for="period in payrollPeriods" :key="period.period_id" :value="period.period_id">
                                    {{ period.period_name }}
                                </option>
                            </Filter>

                            <Sort name="sort" v-model="sort" @change="updateTable">
                                <option value="recent">Sort By</option>
                                <option value="recent">Recent</option>
                                <option value="oldest">Oldest</option>
                                <option value="name_asc">Name (A-Z)</option>
                                <option value="name_desc">Name (Z-A)</option>
                                <option value="amount_asc">Amount (Low-High)</option>
                                <option value="amount_desc">Amount (High-Low)</option>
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
                            <TableHead>SPES ID</TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Period</TableHead>
                            <TableHead>Days Worked</TableHead>
                            <TableHead>Gross Pay</TableHead>
                            <TableHead>Deductions</TableHead>
                            <TableHead>Net Pay</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Payment Date</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(payroll, index) in payrolls.data" :key="payroll.payroll_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedPayrollIds.has(payroll.payroll_id) }"
                            @click="handleRowClick($event, payroll.payroll_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + payroll.payroll_id" type="checkbox"
                                        :checked="selectedPayrollIds.has(payroll.payroll_id)"
                                        @change="handleCheckboxChange($event, payroll.payroll_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (payrolls.current_page - 1) * payrolls.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 font-semibold">
                                {{ payroll.spes_id_no }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ payroll.lastname }}, {{ payroll.firstname }}
                                {{ payroll.middle ? payroll.middle.charAt(0) + '.' : '' }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ payroll.period_name }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ payroll.days_worked }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ formatCurrency(payroll.gross_pay) }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ formatCurrency(payroll.total_deductions) }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 font-semibold">
                                {{ formatCurrency(payroll.net_pay) }}
                            </TableData>
                            <td class="px-4 py-3">
                                <span :class="getStatusColor(payroll.payment_status)" class="text-xs font-medium px-2 py-0.5 rounded-md">
                                    {{ payroll.payment_status }}
                                </span>
                            </td>
                            <TableData class="whitespace-nowrap">
                                {{ payroll.payment_date ? new Date(payroll.payment_date).toLocaleDateString() : '-' }}
                            </TableData>
                        </tr>
                    </template>
                </Table>

                <Pagination :prev-page-url="payrolls.prev_page_url"
                    :next-page-url="payrolls.next_page_url" :from="payrolls.from" :to="payrolls.to"
                    :total="payrolls.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>

    <!-- Create Period Modal -->
    <Transition name="fade">
        <div v-if="showCreatePeriodModal" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeCreatePeriodModal"></div>
    </Transition>

    <Transition name="modal">
        <div v-if="showCreatePeriodModal" class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[90vh] overflow-hidden">
                <ModalHeader>
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">Create Payroll Period</h3>
                        <p class="text-sm text-gray-600 mt-1">Define a new payroll period for SPES scholars</p>
                    </div>
                    <CloseButton @click="closeCreatePeriodModal"></CloseButton>
                </ModalHeader>

                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <form @submit.prevent="createPeriod" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="input-label text-xs">Period Name</label>
                                <input v-model="createPeriodForm.period_name" type="text" class="input-field py-2 text-sm rounded-md w-full" placeholder="e.g., May 1-15, 2024" required>
                            </div>

                            <div>
                                <label class="input-label text-xs">Period Type</label>
                                <select v-model="createPeriodForm.period_type" class="input-field py-2 text-sm rounded-md w-full" required>
                                    <option value="Weekly">Weekly</option>
                                    <option value="Bi-Weekly">Bi-Weekly</option>
                                    <option value="Monthly">Monthly</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="input-label text-xs">Start Date</label>
                                <input v-model="createPeriodForm.start_date" type="date" class="input-field py-2 text-sm rounded-md w-full" required>
                            </div>

                            <div>
                                <label class="input-label text-xs">End Date</label>
                                <input v-model="createPeriodForm.end_date" type="date" class="input-field py-2 text-sm rounded-md w-full" required>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="input-label text-xs">Cutoff Date</label>
                                <input v-model="createPeriodForm.cutoff_date" type="date" class="input-field py-2 text-sm rounded-md w-full" required>
                            </div>

                            <div>
                                <label class="input-label text-xs">Release Date</label>
                                <input v-model="createPeriodForm.release_date" type="date" class="input-field py-2 text-sm rounded-md w-full">
                            </div>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4 border-t">
                            <button type="button" @click="closeCreatePeriodModal"
                                class="button-secondary px-4 py-2 text-sm rounded-lg font-medium">
                                Cancel
                            </button>
                            <button type="submit" :disabled="createPeriodForm.processing"
                                class="button-primary px-4 py-2 text-sm rounded-lg font-medium">
                                <span v-if="createPeriodForm.processing">Creating...</span>
                                <span v-else>Create Period</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </Transition>

    <!-- Generate Payroll Modal -->
    <Transition name="fade">
        <div v-if="showGenerateModal" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeGenerateModal"></div>
    </Transition>

    <Transition name="modal">
        <div v-if="showGenerateModal" class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-lg w-full max-h-[90vh] overflow-hidden">
                <ModalHeader>
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">Generate Payroll</h3>
                        <p class="text-sm text-gray-600 mt-1">Generate payroll records for a specific period</p>
                    </div>
                    <CloseButton @click="closeGenerateModal"></CloseButton>
                </ModalHeader>

                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <form @submit.prevent="generatePayroll" class="space-y-4">
                        <div>
                            <label class="input-label text-xs">Payroll Period</label>
                            <select v-model="generatePayrollForm.period_id" class="input-field py-2 text-sm rounded-md w-full" required>
                                <option value="">Select a period...</option>
                                <option v-for="period in payrollPeriods" :key="period.period_id" :value="period.period_id">
                                    {{ period.period_name }} ({{ period.status }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="input-label text-xs">Daily Wage Rate (60/40 Split)</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-gray-500 text-sm">₱</span>
                                <input v-model="generatePayrollForm.daily_wage" type="number" step="0.01" class="input-field pl-8 py-2 text-sm rounded-md w-full" placeholder="615.00" required>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                SPES receives 60% (₱{{ (generatePayrollForm.daily_wage * 0.6).toFixed(2) }}), Government pays 40% (₱{{ (generatePayrollForm.daily_wage * 0.4).toFixed(2) }})
                            </p>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4 border-t">
                            <button type="button" @click="closeGenerateModal"
                                class="button-secondary px-4 py-2 text-sm rounded-lg font-medium">
                                Cancel
                            </button>
                            <button type="submit" :disabled="generatePayrollForm.processing"
                                class="button-primary px-4 py-2 text-sm rounded-lg font-medium">
                                <span v-if="generatePayrollForm.processing">Generating...</span>
                                <span v-else>Generate Payroll</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </Transition>

    <!-- Update Status Modal -->
    <Transition name="fade">
        <div v-if="showUpdateStatusModal" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeUpdateStatusModal"></div>
    </Transition>

    <Transition name="modal">
        <div v-if="showUpdateStatusModal" class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-lg w-full max-h-[90vh] overflow-hidden">
                <ModalHeader>
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">Update Payment Status</h3>
                        <p class="text-sm text-gray-600 mt-1">Update payment status for {{ selectedCount }} selected records</p>
                    </div>
                    <CloseButton @click="closeUpdateStatusModal"></CloseButton>
                </ModalHeader>

                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <form @submit.prevent="updateStatus" class="space-y-4">
                        <div>
                            <label class="input-label text-xs">Payment Status</label>
                            <select v-model="updateStatusForm.status" class="input-field py-2 text-sm rounded-md w-full" required>
                                <option value="Pending">Pending</option>
                                <option value="Paid">Paid</option>
                                <option value="Failed">Failed</option>
                            </select>
                        </div>

                        <div v-if="updateStatusForm.status === 'Paid'">
                            <label class="input-label text-xs">Payment Date</label>
                            <input v-model="updateStatusForm.payment_date" type="date" class="input-field py-2 text-sm rounded-md w-full" required>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4 border-t">
                            <button type="button" @click="closeUpdateStatusModal"
                                class="button-secondary px-4 py-2 text-sm rounded-lg font-medium">
                                Cancel
                            </button>
                            <button type="submit" :disabled="updateStatusForm.processing"
                                class="button-primary px-4 py-2 text-sm rounded-lg font-medium">
                                <span v-if="updateStatusForm.processing">Updating...</span>
                                <span v-else>Update Status</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </Transition>
</template>
