<script setup>
// ============================================================================
// IMPORTS
// ============================================================================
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
import ApplicantDetailsModal from '@/Components/Modal/Applicant/ApplicantDetailsModal.vue';
import ConvertToScholarModal from '@/Components/Modal/Applicant/ConvertToScholarModal.vue';
import AssignExamModal from '@/Components/Modal/Applicant/AssignExamModal.vue';
import EvaluateExamModal from '@/Components/Modal/Applicant/EvaluateExamModal.vue';
import AssignInterviewModal from '@/Components/Modal/Applicant/AssignInterviewModal.vue';
import EvaluateInterviewModal from '@/Components/Modal/Applicant/EvaluateInterviewModal.vue';
import ExportModal from '@/Components/Modal/Applicant/ExportModal.vue';
import ImportModal from '@/Components/Modal/Applicant/ImportModal.vue';
import RequirementsModal from '@/Components/Modal/Applicant/RequirementsModal.vue';

import PrimaryButton from '@/Components/ui/PrimaryButton.vue';

import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';


// ============================================================================
// PROPS & REACTIVE DATA
// ============================================================================
const props = defineProps({
    applicants: Object,
    perPage: String,
    status: String,
    search: String,
    sort: String,
    classification: String,
    batch: String,
    spesBatch: String,
    spesBatchStatus: String,
    spesBatchRecord: Object,
    applicationDate: Object,
});

// Filters
const filters = {
    perPage: ref(props.perPage || '10'),
    status: ref(props.status || 'Pending'),
    search: ref(props.search || ''),
    sort: ref(props.sort || 'lastname_asc'),
    classification: ref(props.classification || 'All'),
    batch: ref(props.batch || 'All'),
};

// Reactive Data
const spesBatch = ref(props.spesBatch || 'SPES-AY-2024');
const district = ref('Local');
const selectedApplicantIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);

// Modals
const modals = {
    showDetails: ref(false),
    selectedApplicant: ref(null),
    showAssignExam: ref(false),
    selectedExamApplicants: ref([]),
    showEvaluateExam: ref(false),
    selectedEvaluateApplicants: ref([]),
    showAssignInterview: ref(false),
    selectedInterviewApplicants: ref([]),
    showEvaluateInterview: ref(false),
    selectedEvaluateInterviewApplicants: ref([]),
    selectedApplicantsData: ref([]),
    showExport: ref(false),
    showImport: ref(false),
    showConvertToScholar: ref(false),
    selectedConvertApplicants: ref([]),
    showRequirements: ref(false),
    selectedRequirementsApplicant: ref(null),
};

const showDataDropdown = ref(false);


// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
// All Checked
const allChecked = computed(() => {
    if (!props.applicants?.data || props.applicants.data.length === 0) {
        return false;
    }
    return props.applicants.data.every(applicant =>
        selectedApplicantIds.value.has(applicant.applicant_id)
    );
});

// Some Checked
const someChecked = computed(() => {
    if (!props.applicants?.data) return false;
    return props.applicants.data.some(applicant =>
        selectedApplicantIds.value.has(applicant.applicant_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => selectedApplicantIds.value.size);

// Batch Filter Visibility
const shouldShowBatchFilter = computed(() => {
    const examStatuses = ['For Examination', 'Scheduled Examination'];
    const interviewStatuses = ['For Interview', 'Scheduled Interview'];
    const pendingStatuses = ['Pending', 'For Verification', 'Approved', 'Rejected'];
    return examStatuses.includes(filters.status.value) ||
        interviewStatuses.includes(filters.status.value) ||
        pendingStatuses.includes(filters.status.value);
});

// Data Availability Checks
const hasApplicants = computed(() => {
    return props.applicants && props.applicants.data && props.applicants.data.length > 0;
});

// Total Applicants Check
const hasTotalApplicants = computed(() => {
    return props.applicants && props.applicants.total > 0;
});

// SPES Batch Status
const hasOngoingSpesBatch = computed(() => {
    return props.spesBatchStatus === 'Ongoing' && props.spesBatch;
});

// Application Date Status
const applicationDateStatus = computed(() => {
    if (!props.applicationDate) return 'Not Set';

    const today = new Date();
    const startDate = new Date(props.applicationDate.application_date_from);
    const endDate = new Date(props.applicationDate.application_date_to);

    if (props.applicationDate.status === 'Closed') {
        return 'Closed';
    }

    if (today < startDate) {
        return 'Scheduled';
    } else if (today >= startDate && today <= endDate) {
        return 'Open';
    } else {
        return 'Expired';
    }
});

const applicationDateColor = computed(() => {
    switch (applicationDateStatus.value) {
        case 'Open':
            return 'bg-green-100 text-green-800';
        case 'Scheduled':
            return 'bg-blue-100 text-blue-800';
        case 'Closed':
        case 'Expired':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
});

// Batch Filter Options
const batchFilterOptions = computed(() => {
    return [
        { value: 'All', label: 'All Batches' },
        { value: 'Batch 1', label: 'Batch 1' },
        { value: 'Batch 2', label: 'Batch 2' },
        { value: 'Batch 3', label: 'Batch 3' },
        { value: 'Batch 4', label: 'Batch 4' },
        { value: 'Batch 5', label: 'Batch 5' },
    ];
});

// Dynamic Page Content
const dynamicTitle = computed(() => {
    const statusTitles = {
        'Pending': 'Pending Applicants',
        'For Interview': 'Applicants for Interview',
        'Scheduled Interview': 'Scheduled for Interview',
        'For Examination': 'Applicants for Examination',
        'Scheduled Examination': 'Scheduled for Examination',
        'For Verification': 'Applicants for Verification',
        'Contract Signing': 'Contract Signing',
        'Approved': 'Approved Applicants',
        'Rejected': 'Rejected Applicants'
    };

    return statusTitles[filters.status.value] || 'Application Management';
});

// Dynamic Subtitle
const dynamicSubtitle = computed(() => {
    const statusSubtitles = {
        'Pending': 'Review and approve new applicants for SPES program.',
        'For Interview': 'Assign interview schedules to approved applicants.',
        'Scheduled Interview': 'Monitor and evaluate scheduled interviews.',
        'For Examination': 'Assign examination schedules to applicants who passed the interview.',
        'Scheduled Examination': 'Monitor and evaluate scheduled examinations.',
        'For Verification': 'Final verification and approval of qualified applicants.',
        'Contract Signing': 'Applicants ready to sign their SPES contracts.',
        'Approved': 'Successfully approved SPES recipients.',
        'Rejected': 'Applicants who did not meet the requirements.',
    };

    return statusSubtitles[filters.status.value] || 'Manage SPES program applications.';
});


// ============================================================================
// TABLE & FILTER FUNCTIONS
// ============================================================================
// Update Table
const updateTable = () => {
    router.get(route('application_management'), {
        perPage: filters.perPage.value,
        status: filters.status.value,
        search: filters.search.value,
        sort: filters.sort.value,
        classification: filters.classification.value,
        batch: filters.batch.value,
        spesBatch: spesBatch.value,
        district: district.value,
    }, { preserveState: true, preserveScroll: true });
};

const searchTable = debounce(updateTable, 500);

// Reset Filters
const resetFilters = () => {
    router.get(route('application_management'), {
        search: '',
        perPage: '10',
        status: 'Pending',
        sort: 'lastname_asc',
        classification: 'All',
        batch: 'All',
    }, { preserveScroll: true });
};

// Go to Page
const goToPage = (url) => {
    if (!url) return;

    router.get(url, {
        perPage: filters.perPage.value,
        status: filters.status.value,
        search: filters.search.value,
        sort: filters.sort.value,
        classification: filters.classification.value,
        batch: filters.batch.value,
        spesBatch: spesBatch.value,
    }, { preserveState: true, preserveScroll: true });
};


// ============================================================================
// SELECTION FUNCTIONS
// ============================================================================
// Toggle Selection
const toggleSelection = (applicantId) => {
    if (selectedApplicantIds.value.has(applicantId)) {
        selectedApplicantIds.value.delete(applicantId);
    } else {
        selectedApplicantIds.value.add(applicantId);
    }
};

// Handle Row Click
const handleRowClick = (event, applicantId) => {
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }
    toggleSelection(applicantId);
};

// Handle Checkbox Change
const handleCheckboxChange = (event, applicantId) => {
    if (event.target.checked) {
        selectedApplicantIds.value.add(applicantId);
    } else {
        selectedApplicantIds.value.delete(applicantId);
    }
};

// Handle Check All Change
const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value && props.applicants?.data) {
        if (event.target.checked) {
            props.applicants.data.forEach(applicant => {
                selectedApplicantIds.value.add(applicant.applicant_id);
            });
        } else {
            props.applicants.data.forEach(applicant => {
                selectedApplicantIds.value.delete(applicant.applicant_id);
            });
        }
    }
};

// Handle Select All Pages
const handleSelectAllPages = () => {
    isAllPageSelection.value = true;
    checkAll.value = true;

    if (props.applicants?.data) {
        props.applicants.data.forEach(applicant => {
            selectedApplicantIds.value.add(applicant.applicant_id);
        });
    }

    Swal.fire({
        title: 'All Items Selected',
        text: `All ${props.applicants.total} applicants have been selected across all pages.`,
        icon: 'info',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay',
    });
};

// Clear All Selections
const clearAllSelections = () => {
    selectedApplicantIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

// ============================================================================
// MODAL FUNCTIONS
// ============================================================================
// Open Applicant Details
const openApplicantDetails = (applicant) => {
    modals.selectedApplicant.value = applicant;
    modals.showDetails.value = true;

    axios.get(route('application_management.details', applicant.applicant_id))
        .then((resp) => {
            if (resp.data && resp.data.success) {
                modals.selectedApplicant.value = resp.data.data;
            }
        })
        .catch(() => {
            Swal.fire({
                title: 'Error',
                text: 'Failed to load applicant details.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay',
            });
        });
};

// Close Applicant Details
const closeApplicantDetails = () => {
    modals.showDetails.value = false;
};

// Open Requirements
const openRequirements = (applicant) => {
    modals.selectedRequirementsApplicant.value = applicant;
    modals.showRequirements.value = true;
};

// Close Requirements
const closeRequirements = () => {
    modals.showRequirements.value = false;
};

// ============================================================================
// DATA FUNCTIONS (IMPORT/EXPORT)
// ============================================================================
// Export Applicants
const exportApplicants = () => {
    modals.showExport.value = true;
    showDataDropdown.value = false;
};

// Import Applicants
const importApplicants = () => {
    modals.showImport.value = true;
    showDataDropdown.value = false;
};

// Toggle Data Dropdown
const toggleDataDropdown = () => {
    showDataDropdown.value = !showDataDropdown.value;
};

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================
// Handle Click Outside
const handleClickOutside = (event) => {
    const dropdown = event.target.closest('.relative');
    if (!dropdown) {
        showDataDropdown.value = false;
    }
};

// ============================================================================
// LIFECYCLE HOOKS
// ============================================================================
onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

// ============================================================================
// BULK ACTION FUNCTIONS
// ============================================================================
// Show Success Message
const showSuccessMessage = (count, action) => {
    Swal.fire({
        title: `${action} Successful!`,
        text: `${count} applicant(s) have been successfully ${action.toLowerCase()}.`,
        icon: 'success',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay',
    });
    clearAllSelections();
};

// Bulk Complete Requirements
const bulkCompleteRequirements = () => {
    if (selectedCount.value === 0) return;

    showConfirmDialog(
        'Complete Requirements?',
        `This will mark all requirement folders as Complete for ${selectedCount.value} selected applicant(s).`,
        () => {
            router.post(route('application_management.bulk.complete_requirements'), {
                ids: Array.from(selectedApplicantIds.value)
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        const msg = page.props.flash.error;
                        const isVerificationInfo = typeof msg === 'string' && (msg.includes('You must verify') || msg.includes('not yet uploaded'));
                        if (isVerificationInfo) {
                            Swal.fire({
                                title: 'Information',
                                text: msg,
                                icon: 'info',
                                confirmButtonColor: '#2563eb',
                                confirmButtonText: 'Okay'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    router.get(route('admin.document.schools'));
                                }
                            });
                        } else {
                            Swal.fire({ title: 'Error!', text: msg, icon: 'error', confirmButtonColor: '#ef4444', confirmButtonText: 'Okay' });
                        }
                        return;
                    }
                    Swal.fire({ title: 'Success!', text: page.props.flash?.success || 'Requirements completed.', icon: 'success', confirmButtonColor: '#2563eb', confirmButtonText: 'Okay' });
                    clearAllSelections();
                },
                onError: () => {
                    Swal.fire({ title: 'Error!', text: 'Failed to complete requirements.', icon: 'error', confirmButtonColor: '#ef4444', confirmButtonText: 'Okay' });
                }
            });
        }
    );
};

// Show Confirm Dialog
const showConfirmDialog = (title, text, callback) => {
    Swal.fire({
        title,
        text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, I confirm!'
    }).then((result) => {
        if (result.isConfirmed) {
            callback();
        }
    });
};

// Bulk Approve Applicant (Move to "For Interview")
const bulkApproveApplicant = () => {
    if (selectedCount.value === 0) return;

    showConfirmDialog(
        'Approve Applicant/s?',
        `This will approve ${selectedCount.value} selected applicants and move them to "For Interview" status.`,
        () => {
            router.post(route('application_management.bulk.approve'), {
                ids: Array.from(selectedApplicantIds.value)
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        Swal.fire({ title: 'Error', text: page.props.flash.error, icon: 'error', confirmButtonColor: '#ef4444', confirmButtonText: 'Okay' });
                        return;
                    }
                    if (page.props.flash?.info) {
                        Swal.fire({
                            title: 'Information',
                            text: page.props.flash.info,
                            icon: 'info',
                            confirmButtonColor: '#2563eb',
                            confirmButtonText: 'Okay'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                router.get(route('spes_batch'));
                            }
                        });
                        clearAllSelections();
                        return;
                    }
                    showSuccessMessage(selectedCount.value, 'Approved');
                },
                onError: (errors) => {
                    Swal.fire({
                        title: 'Error',
                        text: 'Failed to approve selected applicants.',
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                        confirmButtonText: 'Okay',
                    });
                }
            });
        }
    );
};

// Bulk Assign Interview
const bulkAssignInterview = () => {
    if (selectedCount.value === 0) return;

    const selectedApplicants = props.applicants.data.filter(applicant =>
        selectedApplicantIds.value.has(applicant.applicant_id)
    );

    modals.selectedInterviewApplicants.value = Array.from(selectedApplicantIds.value);
    modals.selectedApplicantsData.value = selectedApplicants;
    modals.showAssignInterview.value = true;
};

// Bulk Evaluate Interview
const bulkEvaluateInterview = () => {
    if (selectedCount.value === 0) return;

    const selectedApplicants = props.applicants.data.filter(applicant =>
        selectedApplicantIds.value.has(applicant.applicant_id)
    );

    modals.selectedEvaluateInterviewApplicants.value = Array.from(selectedApplicantIds.value);
    modals.selectedApplicantsData.value = selectedApplicants;
    modals.showEvaluateInterview.value = true;
};

// Bulk Assign Exam
const bulkAssignExam = () => {
    if (selectedCount.value === 0) return;

    const selectedApplicants = props.applicants.data.filter(applicant =>
        selectedApplicantIds.value.has(applicant.applicant_id)
    );

    modals.selectedExamApplicants.value = Array.from(selectedApplicantIds.value);
    modals.selectedApplicantsData.value = selectedApplicants;
    modals.showAssignExam.value = true;
};

// Bulk Evaluate Exam
const bulkEvaluateExam = () => {
    if (selectedCount.value === 0) return;

    const selectedApplicants = props.applicants.data.filter(applicant =>
        selectedApplicantIds.value.has(applicant.applicant_id)
    );

    modals.selectedEvaluateApplicants.value = Array.from(selectedApplicantIds.value);
    modals.selectedApplicantsData.value = selectedApplicants;
    modals.showEvaluateExam.value = true;
};

// Bulk Convert to SPES
const bulkConvertToSpes = () => {
    if (selectedCount.value === 0) return;

    const selectedApplicants = props.applicants.data.filter(applicant =>
        selectedApplicantIds.value.has(applicant.applicant_id)
    );

    modals.selectedConvertApplicants.value = Array.from(selectedApplicantIds.value);
    modals.selectedApplicantsData.value = selectedApplicants;
    modals.showConvertToScholar.value = true;
};

// Bulk Move to Contract Signing
const bulkMoveToContractSigning = () => {
    if (selectedCount.value === 0) return;

    showConfirmDialog(
        'Approve Application?',
        `This will approve ${selectedCount.value} selected applicants and move them to Contract Signing status.`,
        () => {
            router.post(route('application_management.bulk.moveToContractSigning'), {
                ids: Array.from(selectedApplicantIds.value)
            }, {
                preserveScroll: true,
                onSuccess: () => showSuccessMessage(selectedCount.value, 'Approved')
            });
        }
    );
};

// Bulk Approve Application (Final Approval)
const bulkApproveApplication = () => {
    if (selectedCount.value === 0) return;

    showConfirmDialog(
        'Contract Signed?',
        `This will mark ${selectedCount.value} selected applicants as having signed their contracts and move them to Approved status.`,
        () => {
            router.post(route('application_management.bulk.approveApplication'), {
                ids: Array.from(selectedApplicantIds.value)
            }, {
                preserveScroll: true,
                onSuccess: () => showSuccessMessage(selectedCount.value, 'Contract Signed')
            });
        }
    );
};

// Bulk Reject Application
const bulkRejectApplication = () => {
    if (selectedCount.value === 0) return;

    showConfirmDialog(
        'Reject Application?',
        `This will reject ${selectedCount.value} selected applicants.`,
        () => {
            router.post(route('application_management.bulk.rejectApplication'), {
                ids: Array.from(selectedApplicantIds.value)
            }, {
                preserveScroll: true,
                onSuccess: () => showSuccessMessage(selectedCount.value, 'Rejected')
            });
        }
    );
};

// ============================================================================
// WATCHERS
// ============================================================================
// Selected Applicants Check
watch(() => Array.from(selectedApplicantIds.value), () => {
    if (props.applicants?.data) {
        const allCurrentPageSelected = props.applicants.data.every(applicant =>
            selectedApplicantIds.value.has(applicant.applicant_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });

// Current Page Check
watch(() => props.applicants?.current_page, () => {
    if (props.applicants?.data) {
        checkAll.value = props.applicants.data.every(applicant =>
            selectedApplicantIds.value.has(applicant.applicant_id)
        );
    }
}, { immediate: true });

// Status Filter Check
watch(() => filters.status.value, (newStatus) => {
    if (!shouldShowBatchFilter.value) {
        filters.batch.value = 'All';
    }
    clearAllSelections();
});

// SPES Batch Check
watch(() => spesBatch.value, (newValue) => {
    if (newValue) {
        updateTable();
    }
});

// District Filter Check
watch(() => district.value, () => {
    updateTable();
});
</script>

<template>

    <Head title="PESO | Application Management"></Head>

    <AdminLayout>

    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">

        <!-- Title & Content -->
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle :title="dynamicTitle" :subtitle="dynamicSubtitle" />

                <!-- SPES Batch Display & District Filter -->
                <div class="flex items-center space-x-4 mb-3 md:mb-0 ml-2">
                    <div class="flex items-center space-x-2">
                        <template v-if="hasOngoingSpesBatch">
                            <label for="spes-batch" class="text-xs md:text-sm font-medium text-gray-700">SPES Batch:</label>
                            <input readonly id="spes-batch" v-model="spesBatch" type="text" placeholder="SPES-AY-2024"
                                class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-32 cursor-not-allowed bg-gray-50">
                        </template>
                        <template v-else>
                            <div class="px-3 py-2 text-xs md:text-sm text-gray-500 bg-gray-50 rounded-md">
                                No active SPES batch
                            </div>
                        </template>
                    </div>

                    <!-- District Filter -->
                    <div class="flex items-center space-x-2">
                        <label for="district-filter" class="text-xs md:text-sm font-medium text-gray-700">District:</label>
                        <select id="district-filter" v-model="district"
                            class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-32 border-gray-300 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                            <option value="Local">Local</option>
                            <option value="Provincial">Provincial</option>
                        </select>
                    </div>



                </div>
            </div>
            </div>

        <!-- Main Content -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

            <!-- Table Controls -->
            <div class="flex items-center justify-between flex-wrap space-x-2 gap-2">

                <!-- Bulk Actions -->
                <div class="flex items-center space-x-2 w-full sm:w-auto mb-0 sm:mb-0">
                    <span class="text-xs md:text-sm font-medium text-gray-400">
                        {{ selectedCount }} item(s) selected
                    </span>

                    <!-- Buttons -->
                    <div v-if="selectedCount > 0" class="flex space-x-2">
                        <!-- Bulk Complete Requirements -->
                        <button v-if="filters.status.value === 'Pending'" @click="bulkCompleteRequirements"
                            class="text-xs font-medium px-2 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">
                            Complete Requirements
                        </button>
                        <button v-if="filters.status.value === 'Pending'" @click="bulkApproveApplicant"
                            class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                            Approve
                        </button>

                        <button v-if="filters.status.value === 'For Interview'" @click="bulkAssignInterview"
                            class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                            Assign Interview
                        </button>

                        <button v-if="filters.status.value === 'Scheduled Interview'" @click="bulkEvaluateInterview"
                            class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                            Record Results
                        </button>

                        <button v-if="filters.status.value === 'For Examination'" @click="bulkAssignExam"
                            class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                            Assign Exam
                        </button>

                        <button v-if="filters.status.value === 'Scheduled Examination'" @click="bulkEvaluateExam"
                            class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                            Record Results
                        </button>

                        <template v-if="filters.status.value === 'For Verification'">
                            <button @click="bulkMoveToContractSigning"
                                class="text-xs font-medium px-2 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">
                                Approved
                            </button>
                            <button @click="bulkRejectApplication"
                                class="text-xs font-medium px-2 py-1 bg-red-100 text-red-800 rounded hover:bg-red-200">
                                Reject
                            </button>
                        </template>

                        <template v-if="filters.status.value === 'Contract Signing'">
                            <button @click="bulkApproveApplication"
                                class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                Signed Contract
                            </button>
                            <button @click="bulkRejectApplication"
                                class="text-xs font-medium px-2 py-1 bg-red-100 text-red-800 rounded hover:bg-red-200">
                                Reject
                            </button>
                        </template>

                        <button v-if="filters.status.value === 'Approved'" @click="bulkConvertToSpes"
                            class="text-xs font-medium px-2 py-1 bg-purple-100 text-purple-800 rounded hover:bg-purple-200">
                            Assign SPES ID
                        </button>

                        <button @click="clearAllSelections"
                            class="text-xs font-medium px-2 py-1 bg-gray-100 text-gray-800 rounded hover:bg-gray-200">
                            Clear
                        </button>
                    </div>
                </div>

                <!-- Table Controls - Search, Filter & Sort -->
                <div class="flex items-center space-x-2 flex-wrap">
                    <div class="flex items-center space-x-2 w-full sm:w-auto mb-2 md:mb-0">
                        <Search v-model="filters.search.value" @search="searchTable" />
                        <ResetButton @reset="resetFilters" />
                        <Entries v-model="filters.perPage.value" @change="updateTable" />

                        <!-- Status Filter -->
                        <Filter name="status" v-model="filters.status.value" @change="updateTable">
                            <option value="" disabled>Filter Status</option>
                            <option value="Pending">Pending</option>
                            <option value="For Interview">For Interview</option>
                            <option value="Scheduled Interview">Scheduled Interview</option>
                            <option value="For Examination">For Examination</option>
                            <option value="Scheduled Examination">Scheduled Examination</option>
                            <option value="For Verification">For Verification</option>
                            <option value="Contract Signing">Contract Signing</option>
                            <option value="Approved">Approved</option>
                            <option value="Rejected">Rejected</option>
                        </Filter>
                    </div>

                    <div class="flex items-center space-x-2 w-full sm:w-auto mb-2 md:mb-0">

                        <!-- Batch Filter -->
                        <Filter v-if="shouldShowBatchFilter" name="batch" v-model="filters.batch.value"
                            @change="updateTable">
                            <option value="" disabled>Filter Batch</option>
                            <option v-for="option in batchFilterOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </Filter>

                        <!-- Sort -->
                        <Sort name="sort" v-model="filters.sort.value" @change="updateTable">
                            <option value="" disabled>Sort By</option>
                            <option value="recent">Recent</option>
                            <option value="oldest">Oldest</option>
                            <option value="lastname_asc">Lastname (A-Z)</option>
                            <option value="lastname_desc">Lastname (Z-A)</option>
                            <option value="age_asc">Age (Low-High)</option>
                            <option value="age_desc">Age (High-Low)</option>
                            <option value="brgy_asc">Barangay (A-Z)</option>
                            <option value="brgy_desc">Barangay (Z-A)</option>
                            <option value="batch_asc">Batch (Low-High)</option>
                            <option value="batch_desc">Batch (High-Low)</option>
                        </Sort>

                        <!-- Data Dropdown -->
                        <div class="relative">
                            <button @click="toggleDataDropdown"
                                class="button-primary flex flex-row items-center gap-2 px-3 py-1.5 text-xs rounded-sm font-medium sm:py-2 sm:w-auto">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                                Data
                                <svg class="w-3 h-3 transition-transform" :class="{ 'rotate-180': showDataDropdown }"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div v-if="showDataDropdown"
                                class="absolute right-0 top-full mt-1 w-40 bg-white rounded-md shadow-lg border border-gray-200 z-10">
                                <div class="py-1">
                                    <button @click="exportApplicants"
                                        class="flex items-center w-full px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 hover:text-gray-900">
                                        <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Export
                                    </button>
                                    <button @click="importApplicants"
                                        class="flex items-center w-full px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 hover:text-gray-900">
                                        <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                            </div>
                        </th>
                        <TableHead>No</TableHead>
                        <TableHead class="whitespace-nowrap">Batch</TableHead>
                        <TableHead>Name</TableHead>
                        <TableHead>Sex</TableHead>
                        <TableHead>Age</TableHead>
                        <TableHead>District</TableHead>
                        <TableHead class="whitespace-nowrap">Classification</TableHead>
                        <TableHead class="whitespace-nowrap">Interview</TableHead>
                        <TableHead class="whitespace-nowrap">Examination</TableHead>

                        <!--
                        <TableHead class="whitespace-nowrap">Exam Score</TableHead> -->
                        <TableHead>Status</TableHead>
                        <TableHead>Action/s</TableHead>
                    </tr>
                </template>

                <template #body>
                    <tr v-for="(applicant, index) in applicants.data" :key="applicant.applicant_id"
                        class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                        :class="{ 'bg-blue-100': selectedApplicantIds.has(applicant.applicant_id) }"
                        @click="handleRowClick($event, applicant.applicant_id)">

                        <td class="px-4 py-3">
                            <div class="flex items-center">
                                <input :id="'checkbox-' + applicant.applicant_id" type="checkbox"
                                    :checked="selectedApplicantIds.has(applicant.applicant_id)"
                                    @change="handleCheckboxChange($event, applicant.applicant_id)" @click.stop
                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                            </div>
                        </td>

                        <TableData class=" text-gray-900 font-semibold">
                            {{ (applicants.current_page - 1) * applicants.per_page + index + 1 }}
                        </TableData>

                        <TableData class=" text-gray-900 font-semibold whitespace-nowrap">
                            {{ applicant.batch }}
                        </TableData>

                        <TableData class="whitespace-nowrap text-gray-900">
                            <span class="font-semibold">{{ applicant.lastname }}, </span>
                            {{ applicant.firstname }} {{ applicant.middle }}
                        </TableData>

                        <TableData>{{ applicant.sex }}</TableData>

                        <TableData class="whitespace-nowrap">
                            {{ applicant.age }} years old
                        </TableData>

                        <TableData>{{ applicant.applicant_district }}</TableData>

                        <TableData class="whitespace-nowrap">{{ applicant.classification }}</TableData>

                        <td class="px-4 py-3">
                            <span class="text-xs font-medium px-2 py-0.5 rounded-md whitespace-nowrap" :class="{
                                'bg-yellow-100 text-yellow-800': applicant.interview_status === 'Pending',
                                'bg-blue-100 text-blue-800': applicant.interview_status === 'Ongoing',
                                'bg-red-100 text-red-800': applicant.interview_status === 'Failed',
                                'bg-green-100 text-green-800': applicant.interview_status === 'Passed',
                                'bg-gray-100 text-gray-800': !['Pending', 'Passed', 'Failed', 'Ongoing'].includes(applicant.interview_status)
                            }">
                                {{ applicant.interview_status }}
                            </span>
                        </td>


                        <td class="px-4 py-3">
                            <span class="text-xs font-medium px-2 py-0.5 rounded-md whitespace-nowrap" :class="{
                                'bg-yellow-100 text-yellow-800': applicant.exam_status === 'Pending',
                                'bg-blue-100 text-blue-800': applicant.exam_status === 'Ongoing',
                                'bg-red-100 text-red-800': applicant.exam_status === 'Failed',
                                'bg-green-100 text-green-800': applicant.exam_status === 'Passed',
                                'bg-gray-100 text-gray-800': !['Pending', 'Passed', 'Failed', 'Ongoing'].includes(applicant.exam_status)
                            }">
                                {{ applicant.exam_status }}
                            </span>
                        </td>

                        <!--
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span v-if="applicant.classification === 'Local' && applicant.exam_score !== null && applicant.exam_out_of !== null">
                                {{ applicant.exam_score }} / {{ applicant.exam_out_of }}
                                <span class="text-gray-500">(</span>
                                {{ applicant.exam_percentage }}%
                                <span class="text-gray-500">)</span>
                            </span>
                            <span v-else>-</span>
                        </td> Exam Score (Local applicants only) -->

                        <td class="px-4 py-3">
                            <span class="text-xs font-medium px-2 py-0.5 rounded-md whitespace-nowrap" :class="{
                                'bg-yellow-100 text-yellow-800': applicant.status === 'Pending',
                                'bg-orange-100 text-orange-800': ['For Interview', 'Scheduled Interview'].includes(applicant.status),
                                'bg-purple-100 text-purple-800': ['For Examination', 'Scheduled Examination'].includes(applicant.status),
                                'bg-blue-100 text-blue-800': applicant.status === 'For Verification',
                                'bg-indigo-100 text-indigo-800': applicant.status === 'Contract Signing',
                                'bg-red-100 text-red-800': applicant.status === 'Rejected',
                                'bg-green-100 text-green-800': applicant.status === 'Approved',
                            }">
                                {{ applicant.status }}
                            </span>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex space-x-2">
                                <button @click.stop="openApplicantDetails(applicant)"
                                    class="text-xs font-medium text-blue-600 hover:underline hover:text-blue-600">
                                    Details
                                </button>
                                <button @click.stop="openRequirements(applicant)"
                                    class="text-xs font-medium text-yellow-500 hover:underline hover:text-yellow-500">
                                    Requirements
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>
            </Table>

            <!-- Modals -->
            <ApplicantDetailsModal :is-open="modals.showDetails.value" :applicant="modals.selectedApplicant.value"
                @close="closeApplicantDetails" />

            <AssignInterviewModal :is-open="modals.showAssignInterview.value"
                :applicant-ids="modals.selectedInterviewApplicants.value"
                :applicants-data="modals.selectedApplicantsData.value" @close="modals.showAssignInterview.value = false"
                @success="() => {
                    modals.showAssignInterview.value = false;
                    clearAllSelections();
                }" />

            <EvaluateInterviewModal :is-open="modals.showEvaluateInterview.value"
                :applicant-ids="modals.selectedEvaluateInterviewApplicants.value"
                :applicants-data="modals.selectedApplicantsData.value"
                @close="modals.showEvaluateInterview.value = false" @success="() => {
                    modals.showEvaluateInterview.value = false;
                    clearAllSelections();
                }" />

            <AssignExamModal :is-open="modals.showAssignExam.value" :applicant-ids="modals.selectedExamApplicants.value"
                :applicants-data="modals.selectedApplicantsData.value" @close="modals.showAssignExam.value = false"
                @success="() => {
                    modals.showAssignExam.value = false;
                    clearAllSelections();
                }" />

            <EvaluateExamModal :is-open="modals.showEvaluateExam.value"
                :applicant-ids="modals.selectedEvaluateApplicants.value"
                :applicants-data="modals.selectedApplicantsData.value"
                @close="modals.showEvaluateExam.value = false"
                @success="() => {
                    modals.showEvaluateExam.value = false;
                    clearAllSelections();
                }" />

            <ConvertToScholarModal :is-open="modals.showConvertToScholar.value"
                :applicant-ids="modals.selectedConvertApplicants.value"
                :applicants-data="modals.selectedApplicantsData.value" :spes-batch="spesBatch"
                @close="modals.showConvertToScholar.value = false" @success="() => {
                    modals.showConvertToScholar.value = false;
                    clearAllSelections();
                }" />

            <ExportModal
                :is-open="modals.showExport.value"
                :current-status="filters.status.value"
                :export-route="'application_management.export'"
                :entity-type="'applicant'"
                :filters="{
                    perPage: filters.perPage.value,
                    status: filters.status.value,
                    search: filters.search.value,
                    sort: filters.sort.value,
                    classification: filters.classification.value,
                    batch: filters.batch.value,
                    spesBatch: spesBatch,
                    district: district.value,
                }"
                @close="modals.showExport.value = false" />

            <ImportModal
                :is-open="modals.showImport.value"
                :import-route="'application_management.import'"
                :current-batch="applicationDate?.batch || null"
                :application-date="applicationDate"
                @close="modals.showImport.value = false"
            />

            <RequirementsModal :is-open="modals.showRequirements.value"
                :applicant="modals.selectedRequirementsApplicant.value" @close="closeRequirements" />

            <!-- Pagination -->
            <Pagination :prev-page-url="applicants.prev_page_url" :next-page-url="applicants.next_page_url"
                :from="applicants.from" :to="applicants.to" :total="applicants.total" @prev="goToPage"
                @next="goToPage" />
        </div>
    </div>

</template>
