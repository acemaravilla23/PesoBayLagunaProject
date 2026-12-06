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
import RenewalRequirementModal from '@/Components/Modal/Spes/RenewalRequirementModal.vue';

import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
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
    ongoingSpesBatch: String,
    decision: String,
});

// ============================================================================
// FILTERS MANAGEMENT
// ============================================================================
const filters = {
    perPage: ref(String(props.perPage) || '10'),
    search: ref(props.search || ''),
    sort: ref(props.sort || 'lastname_asc'),
    classification: ref(props.classification || 'All'),
    district: ref(props.district || 'Provincial'),
    decision: ref(props.decision || 'For Renewal'),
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
    showRenewalRequirements: ref(false),
};

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    if (!props.spesScholars?.data || props.spesScholars.data.length === 0) {
        return false;
    }
    return props.spesScholars.data.every(spes =>
        selectedSpesIds.value.has(spes.spes_id)
    );
});

// HELPER METHOD
const getCurrentAvailment = (spes) => {
    // Determine current availment based on status fields
    if (spes['1st_availment_status'] === 'For Renewal') {
        return '1st Availment';
    } else if (spes['2nd_availment_status'] === 'For Renewal') {
        return '2nd Availment';
    } else if (spes['3rd_availment_status'] === 'For Renewal') {
        return '3rd Availment';
    } else if (spes['4th_availment_status'] === 'For Renewal') {
        return '4th Availment';
    }
    return 'Unknown';
};

const someChecked = computed(() => {
    if (!props.spesScholars?.data) return false;
    return props.spesScholars.data.some(spes =>
        selectedSpesIds.value.has(spes.spes_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedSpesIds.value.size;
});

// SPES Batch Status
const hasSpesBatch = computed(() => {
    return props.ongoingSpesBatch !== null && props.ongoingSpesBatch !== undefined;
});

// ============================================================================
// TABLE UPDATE AND NAVIGATION
// ============================================================================
const updateTable = () => {
    router.get(route('renewal_management'), {
        perPage: filters.perPage.value,
        search: filters.search.value,
        sort: filters.sort.value,
        classification: filters.classification.value,
        district: filters.district.value,
        decision: filters.decision.value,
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
            decision: filters.decision.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('renewal_management'), {
        search: '',
        perPage: '10',
        sort: 'lastname_asc',
        classification: 'All',
        district: 'All',
        decision: 'For Renewal',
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
            selectedSpesIds.value.add(spes.spes_id);
        });
    }

    Swal.fire({
        title: 'All Items Selected',
        text: `All ${props.spesScholars.total} SPES scholars have been selected across all pages.`,
        icon: 'info',
        confirmButtonText: 'Okay',
        confirmButtonColor: '#2563eb',
    });
};

const clearAllSelections = () => {
    selectedSpesIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

// Navigate to Spes Batch (Orientation management)
const proceedToOrientation = () => {
    router.get(route('spes_batch'));
};

// Complete Renewal: move Contract Signed scholars to SPES (Ongoing)
const bulkCompleteRenewal = () => {
    // Require selection: only show/execute when checkboxes are selected
    if (selectedSpesIds.value.size === 0) return;
    const targetIds = Array.from(selectedSpesIds.value);

    Swal.fire({
        title: 'Complete Renewal?',
        text: `This will move ${targetIds.length} Contract Signed SPES scholar(s) back to SPES (Ongoing).`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Complete!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('renewal_management.bulk.complete_renewal'), {
                spes_ids: targetIds
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    // Prefer explicit flash handling to avoid false positives
                    if (page.props.flash?.error) {
                        Swal.fire({ title: 'Error!', text: page.props.flash.error, icon: 'error', confirmButtonColor: '#ef4444' });
                        return;
                    }
                    if (page.props.flash?.warning) {
                        Swal.fire({ title: 'Warning', text: page.props.flash.warning, icon: 'warning', confirmButtonColor: '#f59e0b' });
                        return;
                    }
                    if (page.props.flash?.info) {
                        Swal.fire({ title: 'Information', text: page.props.flash.info, icon: 'info', confirmButtonColor: '#2563eb' });
                        return;
                    }
                    if (page.props.flash?.success) {
                        Swal.fire({ title: 'Success!', text: page.props.flash.success, icon: 'success', confirmButtonColor: '#2563eb' });
                        clearAllSelections();
                        updateTable();
                    } else {
                        // No message provided; just refresh the table silently
                        updateTable();
                    }
                },
                onError: () => {
                    Swal.fire({ title: 'Error!', text: 'Failed to complete renewal.', icon: 'error', confirmButtonColor: '#ef4444' });
                }
            });
        }
    });
};

const toggleSelection = (spesId) => {
    if (selectedSpesIds.value.has(spesId)) {
        selectedSpesIds.value.delete(spesId);
    } else {
        selectedSpesIds.value.add(spesId);
    }
};

const handleRowClick = (event, spesId) => {
    // Ignore clicks on inputs, links, or buttons
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }

    toggleSelection(spesId);
};

const handleCheckboxChange = (event, spesId) => {
    if (event.target.checked) {
        selectedSpesIds.value.add(spesId);
    } else {
        selectedSpesIds.value.delete(spesId);
    }
};

const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.spesScholars?.data) {
            if (event.target.checked) {
                props.spesScholars.data.forEach(spes => {
                    selectedSpesIds.value.add(spes.spes_id);
                });
            } else {
                props.spesScholars.data.forEach(spes => {
                    selectedSpesIds.value.delete(spes.spes_id);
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

const bulkApplyRenewal = () => {
    if (selectedSpesIds.value.size === 0) return;

    // Require an ongoing SPES batch before continuing renewal
    if (!hasSpesBatch.value) {
        Swal.fire({
            title: 'No SPES Batch',
            text: 'SPES batch has not yet started. Please start a new SPES batch first before continuing renewal.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Okay'
        });
        return;
    }

    Swal.fire({
        title: 'Continue Renewal?',
        text: `This will change ${selectedSpesIds.value.size} selected SPES scholar(s) status from "For Renewal" to "Continued Renewal".`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Continue!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('renewal_management.bulk.apply_renewal'), {
                spes_ids: Array.from(selectedSpesIds.value)
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        Swal.fire({ title: 'Error!', text: page.props.flash.error, icon: 'error', confirmButtonColor: '#ef4444' });
                        return;
                    }
                    Swal.fire({ title: 'Success!', text: page.props.flash?.success || 'SPES scholars set to Continued Renewal.', icon: 'success', confirmButtonColor: '#2563eb' });
                    clearAllSelections();
                },
                onError: () => {
                    Swal.fire({ title: 'Error!', text: 'Failed to continue renewal.', icon: 'error', confirmButtonColor: '#ef4444' });
                }
            });
        }
    });
};

const bulkPauseRenewal = () => {
    if (selectedSpesIds.value.size === 0) return;

    // Require an ongoing SPES batch before pausing renewal
    if (!hasSpesBatch.value) {
        Swal.fire({
            title: 'No SPES Batch',
            text: 'SPES batch has not yet started. Please start a new SPES batch first before pausing renewal.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Okay'
        });
        return;
    }

    Swal.fire({
        title: 'Pause Renewal?',
        text: `This will set ${selectedSpesIds.value.size} selected SPES scholar(s) status to "Paused Renewal".`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Pause!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('renewal_management.bulk.pause_renewal'), {
                spes_ids: Array.from(selectedSpesIds.value)
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        Swal.fire({ title: 'Error!', text: page.props.flash.error, icon: 'error', confirmButtonColor: '#ef4444' });
                        return;
                    }
                    Swal.fire({ title: 'Success!', text: page.props.flash?.success || 'SPES scholars set to Paused Renewal.', icon: 'success', confirmButtonColor: '#2563eb' });
                    clearAllSelections();
                },
                onError: () => {
                    Swal.fire({ title: 'Error!', text: 'Failed to pause renewal.', icon: 'error', confirmButtonColor: '#ef4444' });
                }
            });
        }
    });
};

const bulkCompleteRenewalRequirements = () => {
    if (selectedSpesIds.value.size === 0) return;

    // Require an ongoing SPES batch before completing requirements
    if (!hasSpesBatch.value) {
        Swal.fire({
            title: 'No Ongoing SPES Batch',
            text: 'You must create or start a SPES batch before completing renewal requirements.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Okay'
        });
        return;
    }

    Swal.fire({
        title: 'Complete Renewal Requirements?',
        text: `This will mark all renewal requirement folders as Complete for ${selectedSpesIds.value.size} selected SPES scholar(s).`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Complete!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('renewal_management.bulk.complete_requirements'), {
                spes_ids: Array.from(selectedSpesIds.value)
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
                                confirmButtonText: 'OK',
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    router.get(route('admin.document.schools'));
                                }
                            });
                        } else {
                            Swal.fire({ title: 'Error!', text: msg, icon: 'error', confirmButtonColor: '#ef4444' });
                        }
                        return;
                    }
                    Swal.fire({ title: 'Success!', text: page.props.flash?.success || 'Renewal requirements completed. Scholars now appear under Verification.', icon: 'success', confirmButtonColor: '#2563eb' });
                    clearAllSelections();
                },
                onError: () => {
                    Swal.fire({ title: 'Error!', text: 'Failed to complete renewal requirements.', icon: 'error', confirmButtonColor: '#ef4444' });
                }
            });
        }
    });
};

const bulkApproveVerification = () => {
    if (selectedSpesIds.value.size === 0) return;

    Swal.fire({
        title: 'Approve Verification?',
        text: `This will move ${selectedSpesIds.value.size} selected SPES scholar(s) to "Contract Signing".`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Approve!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('renewal_management.bulk.approve_verification'), {
                spes_ids: Array.from(selectedSpesIds.value)
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        Swal.fire({ title: 'Error!', text: page.props.flash.error, icon: 'error', confirmButtonColor: '#ef4444' });
                        return;
                    }
                    Swal.fire({ title: 'Success!', text: page.props.flash?.success || 'Verification approved. Moved to Contract Signing.', icon: 'success', confirmButtonColor: '#2563eb' });
                    clearAllSelections();
                },
                onError: () => {
                    Swal.fire({ title: 'Error!', text: 'Failed to approve verification.', icon: 'error', confirmButtonColor: '#ef4444' });
                }
            });
        }
    });
};

const bulkRejectVerification = () => {
    if (selectedSpesIds.value.size === 0) return;

    Swal.fire({
        title: 'Reject Verification?',
        text: `This will move ${selectedSpesIds.value.size} selected SPES scholar(s) to "Paused Renewal".`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Reject!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('renewal_management.bulk.reject_verification'), {
                spes_ids: Array.from(selectedSpesIds.value)
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        Swal.fire({ title: 'Error!', text: page.props.flash.error, icon: 'error', confirmButtonColor: '#ef4444' });
                        return;
                    }
                    Swal.fire({ title: 'Success!', text: page.props.flash?.success || 'Verification rejected. Moved to Paused Renewal.', icon: 'success', confirmButtonColor: '#2563eb' });
                    clearAllSelections();
                },
                onError: () => {
                    Swal.fire({ title: 'Error!', text: 'Failed to reject verification.', icon: 'error', confirmButtonColor: '#ef4444' });
                }
            });
        }
    });
};

const bulkContractSigned = () => {
    if (selectedSpesIds.value.size === 0) return;

    Swal.fire({
        title: 'Mark Contract Signed?',
        text: `This will set ${selectedSpesIds.value.size} selected SPES scholar(s) status to "Contract Signed".`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Mark Signed!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('renewal_management.bulk.contract_signed'), {
                spes_ids: Array.from(selectedSpesIds.value)
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        Swal.fire({ title: 'Error!', text: page.props.flash.error, icon: 'error', confirmButtonColor: '#ef4444' });
                        return;
                    }
                    Swal.fire({ title: 'Success!', text: page.props.flash?.success || 'Contract signed.', icon: 'success', confirmButtonColor: '#2563eb' });
                    clearAllSelections();
                },
                onError: () => {
                    Swal.fire({ title: 'Error!', text: 'Failed to mark contract signed.', icon: 'error', confirmButtonColor: '#ef4444' });
                }
            });
        }
    });
};

const bulkRenewScholars = () => {
    if (selectedSpesIds.value.size === 0) return;

    // Check if there's an ongoing SPES batch first
    if (!hasSpesBatch.value) {
        Swal.fire({
            title: 'No SPES Batch',
            text: 'SPES batch has not yet started. Please start a new SPES batch first before renewing scholars.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Okay'
        });
        return;
    }

    Swal.fire({
        title: 'Renew SPES Scholars?',
        text: `This will renew ${selectedSpesIds.value.size} selected SPES scholars and change their status to "Ongoing". Are you sure you want to continue?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Renew!'
    }).then((result) => {
        if (result.isConfirmed) {
            // Get availment_ids from selected spes_ids
            const availmentIds = props.spesScholars.data
                .filter(spes => selectedSpesIds.value.has(spes.spes_id))
                .map(spes => spes.availment_id);

            router.post(route('renewal_management.bulk.renew'), {
                ids: availmentIds
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        Swal.fire({
                            title: 'Renewal Failed',
                            text: page.props.flash.error,
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                            confirmButtonText: 'Okay'
                        });
                        return;
                    }

                    if (page.props.flash?.info) {
                        Swal.fire({
                            title: 'Information',
                            text: page.props.flash.info,
                            icon: 'info',
                            confirmButtonColor: '#2563eb',
                            confirmButtonText: 'Okay'
                        });
                        return;
                    }

                    if (page.props.flash?.success) {
                        showSuccessMessage(selectedSpesIds.value.size, 'Renewed');
                        clearAllSelections();
                    }
                },
                onError: (errors) => {
                    if (errors.error) {
                        Swal.fire({
                            title: 'Renewal Failed',
                            text: errors.error,
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                            confirmButtonText: 'Okay'
                        });
                    } else {
                        Swal.fire({
                            title: 'Renewal Failed',
                            text: 'An error occurred while renewing SPES scholars. Please try again.',
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                            confirmButtonText: 'Okay'
                        });
                    }
                }
            });
        }
    });
};

const bulkRejectScholars = () => {
    if (selectedSpesIds.value.size === 0) return;

    // Check if there's an ongoing SPES batch first
    if (!hasSpesBatch.value) {
        Swal.fire({
            title: 'No SPES Batch',
            text: 'SPES batch has not yet started. Please start a new SPES batch first before rejecting scholars.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Okay'
        });
        return;
    }

    Swal.fire({
        title: 'Reject SPES Scholars?',
        text: `This will reject ${selectedSpesIds.value.size} selected SPES scholars and archive them. This action cannot be undone. Are you sure you want to continue?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Reject!'
    }).then((result) => {
        if (result.isConfirmed) {
            // Get availment_ids from selected spes_ids
            const availmentIds = props.spesScholars.data
                .filter(spes => selectedSpesIds.value.has(spes.spes_id))
                .map(spes => spes.availment_id);

            router.post(route('renewal_management.bulk.reject'), {
                ids: availmentIds
            }, {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (page.props.flash?.error) {
                        Swal.fire({
                            title: 'Rejection Failed',
                            text: page.props.flash.error,
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                            confirmButtonText: 'Okay'
                        });
                        return;
                    }

                    if (page.props.flash?.success) {
                        showSuccessMessage(selectedSpesIds.value.size, 'Rejected');
                    }
                },
                onError: (errors) => {
                    if (errors.error) {
                        Swal.fire({
                            title: 'Rejection Failed',
                            text: errors.error,
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                            confirmButtonText: 'Okay'
                        });
                    } else {
                        Swal.fire({
                            title: 'Rejection Failed',
                            text: 'An error occurred while rejecting SPES scholars. Please try again.',
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                            confirmButtonText: 'Okay'
                        });
                    }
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
};

const closeSpesDetails = () => {
    modals.showDetails.value = false;
};

// ============================================================================
// RENEWAL REQUIREMENTS FUNCTIONS
// ============================================================================
const openRenewalRequirements = (spes) => {
    modals.selectedSpes.value = spes;
    modals.showRenewalRequirements.value = true;
};

const closeRenewalRequirements = () => {
    modals.showRenewalRequirements.value = false;
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => Array.from(selectedSpesIds.value), () => {
    if (props.spesScholars?.data) {
        const allCurrentPageSelected = props.spesScholars.data.every(spes =>
            selectedSpesIds.value.has(spes.spes_id)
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
            selectedSpesIds.value.has(spes.spes_id)
        );
    }
}, { immediate: true });

</script>

<template>

    <Head title="PESO | Renewal Management"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Renewal Management" subtitle="Manage and process SPES scholars' renewal applications." />

                <!-- SPES Batch Display -->
                <div class="flex items-center space-x-2 mb-3 md:mb-0 ml-2">
                    <template v-if="hasSpesBatch">
                        <label for="spes-batch" class="text-xs md:text-sm font-medium text-gray-700">SPES Batch:</label>
                        <input readonly id="spes-batch" :value="ongoingSpesBatch" type="text"
                            placeholder="SPES-AY-0000"
                            class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-40 cursor-not-allowed bg-gray-50">

                        <!-- District Filter -->
                        <label for="district-filter" class="text-xs md:text-sm font-medium text-gray-700">District:</label>
                        <select id="district-filter" v-model="filters.district.value" @change="updateTable"
                            class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-32 cursor-pointer bg-white border border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                            <option value="All">All District</option>
                            <option value="Local">Local</option>
                            <option value="Provincial">Provincial</option>
                        </select>
                    </template>
                    <template v-else>
                        <div class="px-3 py-2 text-xs md:text-sm text-gray-500 bg-gray-50 rounded-md">
                            No active SPES batch
                        </div>
                    </template>
                </div>
            </div>

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

                <!-- Table Controls -->
                <div class="flex items-center justify-between flex-wrap space-x-2 ">
                    <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                        <span class="text-sm font-medium text-gray-400">{{ selectedCount }} item(s) selected</span>

                        <!-- Bulk Action Buttons -->
                        <div v-if="selectedCount > 0" class="flex space-x-2">
                            <template v-if="filters.decision.value === 'For Renewal'">
                                <button @click="bulkApplyRenewal"
                                    class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                    Continue Renewal
                                </button>
                                <button @click="bulkPauseRenewal"
                                    class="text-xs font-medium px-2 py-1 bg-yellow-100 text-yellow-800 rounded hover:bg-yellow-200">
                                    Pause Renewal
                                </button>
                            </template>
                            <template v-if="filters.decision.value === 'Continued Renewal'">
                                <button @click="bulkCompleteRenewalRequirements"
                                    class="text-xs font-medium px-2 py-1 bg-yellow-100 text-yellow-800 rounded hover:bg-yellow-200">
                                    Complete Requirements
                                </button>
                            </template>
                            <template v-if="filters.decision.value === 'For Verification'">
                                <button @click="bulkApproveVerification"
                                    class="text-xs font-medium px-2 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">
                                    Approve
                                </button>
                                <button @click="bulkRejectVerification"
                                    class="text-xs font-medium px-2 py-1 bg-red-100 text-red-800 rounded hover:bg-red-200">
                                    Reject
                                </button>
                            </template>
                            <template v-if="filters.decision.value === 'Contract Signing'">
                                <button @click="bulkContractSigned"
                                    class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                    Contract Signed
                                </button>
                            </template>
                            <template v-if="filters.decision.value === 'Contract Signed'">
                                <button @click="bulkCompleteRenewal"
                                    class="text-xs font-medium px-2 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">
                                    Complete Renewal
                                </button>
                            </template>
                            <button @click="clearAllSelections"
                                class="text-xs font-medium px-2 py-1 bg-gray-100 text-gray-800 rounded hover:bg-gray-200">
                                Clear
                            </button>
                        </div>

                        <!-- Orientation Navigation (visible without selection) -->
                        <template v-if="filters.decision.value === 'Contract Signed'">
                            <button @click="proceedToOrientation"
                                class="text-xs font-medium px-2 py-1 bg-indigo-100 text-indigo-800 rounded hover:bg-indigo-200">
                                Proceed to Orientation
                            </button>
                        </template>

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

                            <Filter name="decision" v-model="filters.decision.value" @change="updateTable">
                                <option value="For Renewal">For Renewal</option>
                                <option value="Continued Renewal">Continued Renewal</option>
                                <option value="For Verification">For Verification</option>
                                <option value="Contract Signing">Contract Signing</option>
                                <option value="Contract Signed">Contract Signed</option>
                                <option value="Paused Renewal">Paused Renewal</option>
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
                            <TableHead>SPES ID</TableHead>
                            <TableHead>Fullname</TableHead>
                            <TableHead>Sex</TableHead>
                            <TableHead class="whitespace-nowrap">District</TableHead>
                            <TableHead>Classification</TableHead>
                            <TableHead class="whitespace-nowrap">Current Availment</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Action</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(spes, index) in spesScholars.data" :key="spes.spes_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedSpesIds.has(spes.spes_id) }"
                            @click="handleRowClick($event, spes.spes_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + spes.spes_id" type="checkbox"
                                        :checked="selectedSpesIds.has(spes.spes_id)"
                                        @change="handleCheckboxChange($event, spes.spes_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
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
                            <TableData>
                                {{ spes.sex }}
                            </TableData>


                            <TableData>
                                {{ spes.district || 'N/A' }}
                            </TableData>
                            <TableData>
                                {{ spes.spes_classification }}
                            </TableData>

                            <TableData class="whitespace-nowrap">
                                {{ getCurrentAvailment(spes) }}
                            </TableData>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md"
                                    :class="{
                                        'bg-orange-100 text-orange-800': spes.spes_status === 'For Renewal',
                                        'bg-blue-100 text-blue-800': spes.spes_status === 'Continued Renewal',
                                        'bg-indigo-100 text-indigo-800': spes.spes_status === 'For Verification',
                                        'bg-purple-100 text-purple-800': spes.spes_status === 'Contract Signing',
                                        'bg-green-100 text-green-800': spes.spes_status === 'Contract Signed',
                                        'bg-gray-100 text-gray-800': spes.spes_status === 'Paused Renewal'
                                    }">
                                    {{ spes.spes_status }}
                                </span>
                            </td>

                            <td class="px-4 py-3 flex items-center space-x-2">
                                <button @click.stop="openSpesDetails(spes)"
                                    class="text-xs font-medium text-blue-600 hover:underline hover:text-blue-600 whitespace-nowrap">
                                    View Details
                                </button>
                                <button v-if="spes.spes_status === 'Continued Renewal'" @click.stop="openRenewalRequirements(spes)"
                                    class="text-xs font-medium text-yellow-500 hover:underline hover:text-yellow-500 whitespace-nowrap">
                                    Requirements
                                </button>
                            </td>

                        </tr>
                    </template>
                </Table>

                <!-- Modals -->
                <SpesDetailsModal :is-open="modals.showDetails.value" :spes="modals.selectedSpes.value"
                    @close="closeSpesDetails" />

                <RenewalRequirementModal :is-open="modals.showRenewalRequirements.value" :spes="modals.selectedSpes.value"
                    @close="closeRenewalRequirements" />

                <Pagination :prev-page-url="spesScholars.prev_page_url" :next-page-url="spesScholars.next_page_url"
                    :from="spesScholars.from" :to="spesScholars.to" :total="spesScholars.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>
</template>
