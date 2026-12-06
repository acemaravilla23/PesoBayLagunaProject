<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MainTitle from '@/Components/Admin/MainTitle.vue';
import NewBatchModal from '@/Components/Modal/Applicant/NewBatchModal.vue';
import SetApplicationDatesModal from '@/Components/Modal/Batch/SetApplicationDatesModal.vue';
import UpdateApplicationDatesModal from '@/Components/Modal/Batch/UpdateApplicationDatesModal.vue';
import NextApplicationBatchModal from '@/Components/Modal/Batch/NextApplicationBatchModal.vue';
import SetOrientationDateModal from '@/Components/Modal/Batch/SetOrientationDateModal.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';

import { ref, computed, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS & REACTIVE DATA
// ============================================================================
const props = defineProps({
    spesBatches: Array,
    ongoingBatch: Object,
    applicationDates: Object,
    renewalDates: Object,
    orientationDate: Object,
});

// Modal State
const showNewBatchModal = ref(false);
const showSetApplicationDatesModal = ref(false);
const showUpdateApplicationDatesModal = ref(false);
const showNextApplicationBatchModal = ref(false);
const showSetOrientationDateModal = ref(false);
const batchStatistics = ref({});
const loadingStatistics = ref(false);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const hasOngoingBatch = computed(() => {
    return props.ongoingBatch !== null;
});

const canStartNewBatch = computed(() => {
    return !hasOngoingBatch.value;
});

const canEndCurrentBatch = computed(() => {
    return hasOngoingBatch.value;
});

const completedBatches = computed(() => {
    // Only show completed batches in history
    const completed = props.spesBatches.filter(batch => batch.status === 'Completed');
    return completed.sort((a, b) => {
        return new Date(b.created_at) - new Date(a.created_at);
    });
});

const hasAnyApplicationDates = computed(() => {
    return props.applicationDates &&
        (props.applicationDates.Local !== undefined || props.applicationDates.Provincial !== undefined);
});

// ============================================================================
// BATCH MANAGEMENT FUNCTIONS
// ============================================================================
const openNewBatchModal = () => {
    showNewBatchModal.value = true;
};

const closeNewBatchModal = () => {
    showNewBatchModal.value = false;
};

const handleNewBatchSuccess = (newBatch) => {
    closeNewBatchModal();
    router.reload({ only: ['spesBatches', 'ongoingBatch', 'applicationDates', 'renewalDates', 'orientationDate'] });

    Swal.fire({
        title: 'New SPES Batch Started!',
        text: `SPES batch ${newBatch} has been started successfully.`,
        icon: 'success',
        confirmButtonColor: '#007bff',
        confirmButtonText: 'Okay'
    });
};

// Application Dates Modal State
const reopenDistrictRef = ref(null);
const selectedApplicationDate = ref(null);
const selectedDistrict = ref(null);
const selectedBatch = ref(null);

// Set Application Dates Modal (Original - for complex scenarios)
const openSetApplicationDatesModal = (district = null) => {
    reopenDistrictRef.value = null; // Clear reopen flag
    selectedDistrict.value = district;
    selectedBatch.value = null;
    selectedApplicationDate.value = null;
    showSetApplicationDatesModal.value = true;
};

const closeSetApplicationDatesModal = () => {
    showSetApplicationDatesModal.value = false;
    reopenDistrictRef.value = null; // Clear reopen flag when closing
    selectedDistrict.value = null;
    selectedBatch.value = null;
    selectedApplicationDate.value = null;
};

const handleApplicationDatesSuccess = () => {
    closeSetApplicationDatesModal();
    router.reload({ only: ['applicationDates', 'renewalDates'] });
};

// Update Application Dates Modal
const openUpdateApplicationDatesModal = (district, batch, appDate) => {
    selectedDistrict.value = district;
    selectedBatch.value = batch;
    selectedApplicationDate.value = appDate;
    showUpdateApplicationDatesModal.value = true;
};

const closeUpdateApplicationDatesModal = () => {
    showUpdateApplicationDatesModal.value = false;
    selectedDistrict.value = null;
    selectedBatch.value = null;
    selectedApplicationDate.value = null;
};

const handleApplicationDatesUpdated = () => {
    closeUpdateApplicationDatesModal();
    router.reload({ only: ['applicationDates', 'renewalDates'] });
};

// Next Application Batch Modal
const openNextApplicationBatchModal = (district) => {
    selectedDistrict.value = district;
    selectedBatch.value = null;
    selectedApplicationDate.value = null;
    showNextApplicationBatchModal.value = true;
};

const closeNextApplicationBatchModal = () => {
    showNextApplicationBatchModal.value = false;
    selectedDistrict.value = null;
    selectedBatch.value = null;
    selectedApplicationDate.value = null;
};

const handleNextApplicationBatchSuccess = () => {
    closeNextApplicationBatchModal();
    router.reload({ only: ['applicationDates', 'renewalDates'] });
};

// Orientation Date Modal
const selectedOrientationDistrict = ref(null);
const selectedOrientationDate = ref(null);

const hasApplicationDatesForDistrict = (district) => {
    const districtDates = props.applicationDates?.[district];
    return districtDates && Object.keys(districtDates).length > 0;
};

const hasOpenApplicationDatesForDistrict = (district) => {
    const districtDates = props.applicationDates?.[district];
    if (!districtDates) return false;

    // Single-record shape
    if (districtDates.actual_status) {
        return districtDates.actual_status === 'Open';
    }

    // Batch-keyed shape
    return Object.values(districtDates).some((appDate) => appDate?.actual_status === 'Open');
};

const openSetOrientationDateModal = (district = null, orientDate = null) => {
    if (district && !orientDate && !hasApplicationDatesForDistrict(district)) {
        Swal.fire({
            title: 'Set application date first',
            text: `You must set an application date for ${district} district before setting an orientation date.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Set Application Date',
            cancelButtonText: 'Close',
        }).then((result) => {
            if (result.isConfirmed) {
                openSetApplicationDatesModal(district);
            }
        });
        return;
    }

    if (district && hasOpenApplicationDatesForDistrict(district)) {
        Swal.fire({
            title: 'Close application period first',
            text: `You cannot set orientation date while the application period for ${district} district is still open.`,
            icon: 'info',
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Okay',
        });
        return;
    }

    selectedOrientationDistrict.value = district;
    selectedOrientationDate.value = orientDate;
    showSetOrientationDateModal.value = true;
};

const closeSetOrientationDateModal = () => {
    showSetOrientationDateModal.value = false;
    selectedOrientationDistrict.value = null;
    selectedOrientationDate.value = null;
};

const handleOrientationDateUpdated = () => {
    closeSetOrientationDateModal();
    router.reload({ only: ['orientationDate'] });
};

// Mark orientation as done
const markOrientationAsDone = async (district) => {
    const result = await Swal.fire({
        title: 'Mark Orientation as Done?',
        text: `This will mark the orientation as completed for ${district} district.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Mark as Done!'
    });

    if (!result.isConfirmed) return;

    try {
        const response = await fetch(route('spes_batch.markOrientationAsDone'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                spes_batch_id: props.ongoingBatch.spes_batch_id,
                district: district
            })
        });

        const data = await response.json();

        if (data.success) {
            await Swal.fire({
                title: 'Success!',
                text: data.message,
                icon: 'success',
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'Okay'
            });

            // Reload the page to update the orientation status
            router.reload({ only: ['orientationDate'] });
        } else {
            await Swal.fire({
                title: 'Error!',
                text: data.message || 'Failed to mark orientation as done',
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay'
            });
        }
    } catch (error) {
        await Swal.fire({
            title: 'Error!',
            text: 'An unexpected error occurred',
            icon: 'error',
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Okay'
        });
    }
};

// Reopen Application Period - creates a NEW record
const reopenApplicationPeriod = (district, batch = null) => {
    const batchText = batch ? ` (${batch})` : '';
    // Show options: Extend Application or Next Batch
    Swal.fire({
        title: 'Reopen Application Period?',
        html: `
            <p class="mb-4">Choose how to reopen the application for <strong>${district}</strong> district${batchText}:</p>
            <div class="space-y-2 text-left">
                <p class="text-sm text-gray-600"><strong>Extend Application:</strong> Continue with the same batch but new dates</p>
                <p class="text-sm text-gray-600"><strong>Next Batch:</strong> Start a new batch with incremented batch number</p>
            </div>
        `,
        icon: 'question',
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        denyButtonColor: '#10b981',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Extend Application',
        denyButtonText: 'Next Batch',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Extend Application - allows updating dates
            reopenDistrictRef.value = `extend_${district}_${batch}`;
            selectedDistrict.value = district;
            selectedBatch.value = batch;
            showSetApplicationDatesModal.value = true;
        } else if (result.isDenied) {
            // Next Batch - auto-increments batch
            reopenDistrictRef.value = `nextbatch_${district}_${batch}`;
            selectedDistrict.value = district;
            selectedBatch.value = batch;
            showSetApplicationDatesModal.value = true;
        }
    });
};

// Update Application Period
const updateApplicationPeriod = (district, batch, appDate) => {
    openUpdateApplicationDatesModal(district, batch, appDate);
};

// Close Application Period
const closeApplicationPeriod = async (district, batch = null) => {
    const batchText = batch ? ` (${batch})` : '';
    const result = await Swal.fire({
        title: 'Close Application Period?',
        text: `This will close the application period for ${district} district${batchText}. Applicants will no longer be able to apply.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Close!',
        cancelButtonText: 'Cancel'
    });

    if (!result.isConfirmed) return;

    try {
        let applicationDate;
        if (batch) {
            applicationDate = props.applicationDates[district]?.[batch];
        } else {
            applicationDate = props.applicationDates[district];
        }

        if (!applicationDate) return;

        const response = await fetch(route('spes_batch.closeApplicationDate'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                application_date_id: applicationDate.application_date_id,
                district: district,
                batch: batch
            })
        });

        const data = await response.json();

        if (data.success) {
            await Swal.fire({
                title: 'Success!',
                text: data.message,
                icon: 'success',
                confirmButtonColor: '#007bff',
                confirmButtonText: 'Okay'
            });
            router.reload({ only: ['applicationDates', 'renewalDates'] });
        } else {
            throw new Error(data.message || 'Failed to close application period');
        }
    } catch (error) {
        await Swal.fire({
            title: 'Error',
            text: error.message || 'Failed to close application period. Please try again.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Okay'
        });
    }
};

const endCurrentBatch = async () => {
    if (!props.ongoingBatch) {
        return;
    }

    try {
        const result = await Swal.fire({
            title: 'End SPES Batch Confirmation',
            text: `Are you sure you want to end the SPES batch ${props.ongoingBatch.spes_batch}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, End Batch!',
            cancelButtonText: 'Cancel'
        });

        if (!result.isConfirmed) {
            return;
        }

        Swal.fire({
            title: 'Processing...',
            text: 'Ending SPES batch...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const response = await fetch(route('spes_batch.endBatch'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                spes_batch: props.ongoingBatch.spes_batch
            })
        });

        const data = await response.json();

        if (data.success) {
            await Swal.fire({
                title: 'Batch Ended Successfully!',
                text: data.message,
                icon: 'success',
                confirmButtonColor: '#007bff',
                confirmButtonText: 'Okay'
            });

            router.reload({ only: ['spesBatches', 'ongoingBatch'] });
        } else {
            await Swal.fire({
                title: 'Cannot End Batch',
                text: data.message,
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay'
            });
        }

    } catch (error) {
        await Swal.fire({
            title: 'Error',
            text: 'Failed to end batch. Please try again.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Okay'
        });
    }
};

// ============================================================================
// STATISTICS FUNCTIONS
// ============================================================================
const loadBatchStatistics = async (spesBatch) => {
    if (!spesBatch || loadingStatistics.value) return;

    loadingStatistics.value = true;

    try {
        const response = await fetch(route('spes_batch.statistics') + `?spes_batch=${spesBatch}`, {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });

        const data = await response.json();

        if (data.success) {
            batchStatistics.value[spesBatch] = data.statistics;
        }
    } catch (error) {
    } finally {
        loadingStatistics.value = false;
    }
};

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================
const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

const getStatisticValue = (spesBatch, key) => {
    if (!batchStatistics.value[spesBatch]) return 0;
    return batchStatistics.value[spesBatch][key] || 0;
};

// ============================================================================
// LIFECYCLE HOOKS
// ============================================================================
onMounted(() => {
    // Load statistics for ongoing batch
    if (props.ongoingBatch) {
        loadBatchStatistics(props.ongoingBatch.spes_batch);
    }
});
</script>

<template>

    <Head title="PESO | SPES Batch Management"></Head>

    <AdminLayout>
    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
                <!-- Header -->
                <div class="flex items-center justify-between flex-wrap ">
                    <MainTitle title="SPES Batch Management"
                        subtitle="Manage SPES batches for summer employment program." />

                    <!-- Action Buttons -->
                    <div class="flex items-center space-x-3 ml-2 mb-3 md:ml-2">

                        <button v-if="canEndCurrentBatch" @click="endCurrentBatch"
                            class="button-primary px-4 py-2 text-xs rounded-sm md:text-sm md:rounded-md flex items-center gap-2"
                            title="End current SPES batch">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            End Current Batch
                        </button>

                        <!--
                        <button v-if="canStartNewBatch" @click="openNewBatchModal"
                            class="button-primary px-4 py-2 text-xs rounded-sm md:text-sm md:rounded-md flex items-center gap-2"
                            title="Start new SPES batch">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            Start New Batch
                        </button>Start New Batch Button -->
                    </div>
            </div>

                <!-- Current Status Card -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Current SPES Batch Status</h3>

                    <div v-if="hasOngoingBatch" class="space-y-4">
                        <!-- Ongoing Batch Info -->
                        <div class="flex items-center justify-between p-4 bg-blue-50 rounded-lg border border-blue-200">
                            <div>
                                <h4 class="text-lg font-semibold text-gray-900">
                                    {{ ongoingBatch.spes_batch }}
                                </h4>
                                <p class="text-sm text-gray-600">
                                    Program Period: {{ formatDate(ongoingBatch.start_date) }} - {{
                                        formatDate(ongoingBatch.end_date) }}
                                </p>
                            </div>
                            <span
                                class="px-3 py-1 text-xs font-medium rounded-md bg-blue-100 text-blue-800 border border-blue-200">
                                {{ ongoingBatch.status }}
                            </span>
                        </div>

                        <!-- Application Dates Preview -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Local District Applications -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-lg font-semibold text-gray-900">Local District Applications</h4>
                                    <button @click="openNextApplicationBatchModal('Local')"
                                        class="px-3 py-1 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                        Next Application Batch
                                    </button>
                                </div>
                                <div v-if="applicationDates?.Local && Object.keys(applicationDates.Local).length > 0"
                                    class="space-y-3">
                                    <div v-for="(appDate, batch) in applicationDates.Local" :key="`local-${batch}`"
                                        class="bg-white p-4 rounded-lg border border-gray-200">
                                        <div class="flex items-center justify-between mb-3">
                                            <h5 class="text-md font-semibold text-gray-900">{{ batch }}</h5>
                                            <span :class="[
                                                appDate.actual_status === 'Open' ? 'bg-green-100 text-green-800'
                                                    : appDate.actual_status === 'Pending' ? 'bg-yellow-100 text-yellow-800'
                                                    : 'bg-red-100 text-red-800',
                                                'px-2 py-1 text-xs font-medium rounded'
                                            ]">
                                                {{ appDate.actual_status }}
                                            </span>
                                        </div>
                                        <div class="space-y-2 text-sm">
                                            <p class="text-gray-600">
                                                <span class="font-medium">Application Period:</span>
                                                {{ formatDate(appDate.application_date_from) }} - {{
                                                    formatDate(appDate.application_date_to) }}
                                            </p>
                                        </div>
                                        <div class="flex gap-2 mt-3">
                                            <button @click="updateApplicationPeriod('Local', batch, appDate)"
                                                class="flex-1 px-3 py-2 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                                Update
                                            </button>
                                            <button v-if="appDate.actual_status === 'Open'"
                                                @click="closeApplicationPeriod('Local', batch)"
                                                class="flex-1 px-3 py-2 text-xs font-medium text-red-700 bg-red-50 border border-red-200 rounded hover:bg-red-100">
                                                Close
                                            </button>
                                            <!--
                                            <button v-if="appDate.status === 'Closed'"
                                                @click="reopenApplicationPeriod('Local', batch)"
                                                class="flex-1 px-3 py-2 text-xs font-medium text-green-700 bg-green-50 border border-green-200 rounded hover:bg-green-100">
                                                Reopen
                                            </button> -->
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="bg-white p-4 rounded-lg border border-gray-200 text-center">
                                    <div class="text-sm text-gray-500 mb-3">No application periods set for Local
                                        district.</div>
                                    <button @click="openSetApplicationDatesModal('Local')"
                                        class="px-4 py-2 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                        Set Application Date
                                    </button>
                                </div>
                            </div>

                            <!-- Provincial District Applications -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-lg font-semibold text-gray-900">Provincial District Applications
                                    </h4>
                                    <button @click="openNextApplicationBatchModal('Provincial')"
                                        class="px-3 py-1 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                        Next Application Batch
                                    </button>
                                </div>
                                <div v-if="applicationDates?.Provincial && Object.keys(applicationDates.Provincial).length > 0"
                                    class="space-y-3">
                                    <div v-for="(appDate, batch) in applicationDates.Provincial"
                                        :key="`provincial-${batch}`"
                                        class="bg-white p-4 rounded-lg border border-gray-200">
                                        <div class="flex items-center justify-between mb-3">
                                            <h5 class="text-md font-semibold text-gray-900">{{ batch }}</h5>
                                            <span :class="[
                                                appDate.actual_status === 'Open' ? 'bg-green-100 text-green-800'
                                                    : appDate.actual_status === 'Pending' ? 'bg-yellow-100 text-yellow-800'
                                                        : 'bg-red-100 text-red-800',
                                                'px-2 py-1 text-xs font-medium rounded'
                                            ]">
                                                {{ appDate.actual_status }}
                                            </span>
                                        </div>
                                        <div class="space-y-2 text-sm">
                                            <p class="text-gray-600">
                                                <span class="font-medium">Application Period:</span>
                                                {{ formatDate(appDate.application_date_from) }} - {{
                                                    formatDate(appDate.application_date_to) }}
                                            </p>
                                        </div>
                                        <div class="flex gap-2 mt-3">
                                            <button @click="updateApplicationPeriod('Provincial', batch, appDate)"
                                                class="flex-1 px-3 py-2 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                                Update
                                            </button>
                                            <button v-if="appDate.actual_status === 'Open'"
                                                @click="closeApplicationPeriod('Provincial', batch)"
                                                class="flex-1 px-3 py-2 text-xs font-medium text-red-700 bg-red-50 border border-red-200 rounded hover:bg-red-100">
                                                Close
                                            </button>
                                            <!--
                                            <button v-if="appDate.status === 'Closed'"
                                                @click="reopenApplicationPeriod('Provincial', batch)"
                                                class="flex-1 px-3 py-2 text-xs font-medium text-green-700 bg-green-50 border border-green-200 rounded hover:bg-green-100">
                                                Reopen
                                            </button> -->
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="bg-white p-4 rounded-lg border border-gray-200 text-center">
                                    <div class="text-sm text-gray-500 mb-3">No application periods set for Provincial
                                        district.</div>
                                    <button @click="openSetApplicationDatesModal('Provincial')"
                                        class="px-4 py-2 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                        Set Application Date
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Orientation Dates Preview -->
                        <div class="mt-6">
                            <h4 class="text-lg font-semibold text-gray-900 mb-3">Orientation Dates</h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Local District Orientation -->
                                <div class="space-y-3">
                                    <h5 class="text-md font-medium text-gray-700">Local District</h5>
                                    <div v-if="orientationDate && orientationDate.Local"
                                        class="bg-white p-4 rounded-lg border border-gray-200">
                                        <div class="flex items-center justify-between mb-3">
                                            <h6 class="font-medium text-gray-900">Local District Orientation</h6>
                                            <span :class="{
                                                'px-2 py-1 text-xs font-medium rounded-full': true,
                                                'bg-green-100 text-green-800': orientationDate.Local.results === 'Done',
                                                'bg-yellow-100 text-yellow-800': orientationDate.Local.results === 'Pending',
                                                'bg-blue-100 text-blue-800': orientationDate.Local.results === 'Ongoing'
                                            }">
                                                {{ orientationDate.Local.results || 'Pending' }}
                                            </span>
                                        </div>
                                        <div class="space-y-2 text-sm">
                                            <p class="text-gray-600">
                                                <span class="font-medium">Date:</span>
                                                {{ formatDate(orientationDate.Local.orientation_schedule) }}
                                            </p>
                                            <p class="text-gray-600">
                                                <span class="font-medium">Location:</span>
                                                {{ orientationDate.Local.orientation_location }}
                                            </p>
                                            <p v-if="orientationDate.Local.orientation_building" class="text-gray-600">
                                                <span class="font-medium">Building:</span>
                                                {{ orientationDate.Local.orientation_building }}
                                            </p>
                                            <p v-if="orientationDate.Local.orientation_room" class="text-gray-600">
                                                <span class="font-medium">Room:</span>
                                                {{ orientationDate.Local.orientation_room }}
                                            </p>
                                        </div>
                                        <div class="mt-3 space-x-2">
                                            <button @click="openSetOrientationDateModal('Local', orientationDate.Local)"
                                                class="px-3 py-1 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                                Update Orientation Date
                                            </button>
                                            <button
                                                v-if="orientationDate.Local.results === 'Pending' || orientationDate.Local.results === 'Ongoing'"
                                                @click="markOrientationAsDone('Local')"
                                                class="px-3 py-1 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                                Mark as Done
                                            </button>
                                        </div>
                                    </div>
                                    <div v-else class="bg-white p-4 rounded-lg border border-gray-200 text-center">
                                        <div class="text-sm text-gray-500 mb-3">No orientation date set for Local
                                            district.</div>
                                        <button @click="openSetOrientationDateModal('Local')"
                                            class="px-4 py-2 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                            Set Orientation Date
                                        </button>
                                    </div>
                                </div>

                                <!-- Provincial District Orientation -->
                                <div class="space-y-3">
                                    <h5 class="text-md font-medium text-gray-700">Provincial District</h5>
                                    <div v-if="orientationDate && orientationDate.Provincial"
                                        class="bg-white p-4 rounded-lg border border-gray-200">
                                        <div class="flex items-center justify-between mb-3">
                                            <h6 class="font-medium text-gray-900">Provincial District Orientation</h6>
                                            <span :class="{
                                                'px-2 py-1 text-xs font-medium rounded-full': true,
                                                'bg-green-100 text-green-800': orientationDate.Provincial.results === 'Done',
                                                'bg-yellow-100 text-yellow-800': orientationDate.Provincial.results === 'Pending',
                                                'bg-blue-100 text-blue-800': orientationDate.Provincial.results === 'Ongoing'
                                            }">
                                                {{ orientationDate.Provincial.results || 'Pending' }}
                                            </span>
                                        </div>
                                        <div class="space-y-2 text-sm">
                                            <p class="text-gray-600">
                                                <span class="font-medium">Date:</span>
                                                {{ formatDate(orientationDate.Provincial.orientation_schedule) }}
                                            </p>
                                            <p class="text-gray-600">
                                                <span class="font-medium">Location:</span>
                                                {{ orientationDate.Provincial.orientation_location }}
                                            </p>
                                            <p v-if="orientationDate.Provincial.orientation_building"
                                                class="text-gray-600">
                                                <span class="font-medium">Building:</span>
                                                {{ orientationDate.Provincial.orientation_building }}
                                            </p>
                                            <p v-if="orientationDate.Provincial.orientation_room" class="text-gray-600">
                                                <span class="font-medium">Room:</span>
                                                {{ orientationDate.Provincial.orientation_room }}
                                            </p>
                                        </div>
                                        <div class="mt-3 space-x-2">
                                            <button
                                                @click="openSetOrientationDateModal('Provincial', orientationDate.Provincial)"
                                                class="px-3 py-1 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                                Update Orientation Date
                                            </button>
                                            <button
                                                v-if="orientationDate.Provincial.results === 'Pending' || orientationDate.Provincial.results === 'Ongoing'"
                                                @click="markOrientationAsDone('Provincial')"
                                                class="px-3 py-1 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                                Mark as Done
                                            </button>

                                        </div>
                                    </div>
                                    <div v-else class="bg-white p-4 rounded-lg border border-gray-200 text-center">
                                        <div class="text-sm text-gray-500 mb-3">No orientation date set for Provincial
                                            district.</div>
                                        <button @click="openSetOrientationDateModal('Provincial')"
                                            class="px-4 py-2 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100">
                                            Set Orientation Date
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Statistics
                        <div v-if="batchStatistics[ongoingBatch.spes_batch]"
                            class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                                <div class="text-2xl font-bold text-blue-900">
                                    {{ getStatisticValue(ongoingBatch.spes_batch, 'total_renewal_spes') }}
                                </div>
                                <div class="text-sm text-blue-700">Total for Renewal SPES</div>
                            </div>
                            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                                <div class="text-2xl font-bold text-purple-900">
                                    {{ getStatisticValue(ongoingBatch.spes_batch, 'total_applicants') }}
                                </div>
                                <div class="text-sm text-purple-700">Total Applicants</div>
                            </div>
                            <div class="bg-orange-50 p-4 rounded-lg border border-orange-200">
                                <div class="text-2xl font-bold text-orange-900">
                                    {{ getStatisticValue(ongoingBatch.spes_batch, 'pending_applicants') }}
                                </div>
                                <div class="text-sm text-orange-700">Pending Applicants</div>
                            </div>
                            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                                <div class="text-2xl font-bold text-green-900">
                                    {{ getStatisticValue(ongoingBatch.spes_batch, 'approved_applicants') }}
                                </div>
                                <div class="text-sm text-green-700">Approved Applicants</div>
                            </div>
                        </div> -->
                    </div>

                    <div v-else class="text-center py-8">
                        <div class="text-gray-400 mb-4">
                            <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-gray-900 mb-2">No Active SPES Batch</h4>
                        <p class="text-gray-600 mb-4">There is currently no ongoing SPES batch.</p>
                        <button @click="openNewBatchModal"
                            class="button-primary px-6 py-2 rounded-lg flex items-center gap-2 mx-auto">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            Start New SPES Batch
                        </button>
                    </div>
                </div>

                <!-- Batch History -->
                <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg mt-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Completed SPES Batches History</h3>

                    <div v-if="completedBatches.length === 0" class="text-center py-8">
                        <div class="text-gray-400 mb-4">
                            <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                        <p class="text-gray-600">No completed SPES batches found.</p>
                    </div>

                    <div v-else class="space-y-3">
                        <div v-for="batch in completedBatches" :key="batch.spes_batch_id"
                            class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:bg-gray-50">

                            <!-- Batch Info -->
                            <div class="flex items-center space-x-4">
                                <div>
                                    <h4 class="text-lg font-semibold text-gray-900">
                                        {{ batch.spes_batch }}
                                    </h4>
                                    <p class="text-sm text-gray-500">
                                        Completed Period: {{ formatDate(batch.start_date) }} - {{
                                            formatDate(batch.end_date) }}
                                    </p>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="flex items-center space-x-3">
                                <span
                                    class="px-3 py-1 text-xs font-medium rounded-md border bg-green-100 text-green-800 border-green-200">
                                    Completed
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- New Batch Modal -->
        <NewBatchModal :is-open="showNewBatchModal" @close="closeNewBatchModal" @success="handleNewBatchSuccess" />

        <!-- Set Application Dates Modal (Original - for complex scenarios) -->
        <SetApplicationDatesModal :is-open="showSetApplicationDatesModal" :spes-batch="ongoingBatch"
            :existing-application-dates="applicationDates" :reopen-district="reopenDistrictRef"
            :selected-district="selectedDistrict" :selected-batch="selectedBatch"
            :selected-application-date="selectedApplicationDate" @close="closeSetApplicationDatesModal"
            @updated="handleApplicationDatesSuccess" />

        <!-- Update Application Dates Modal -->
        <UpdateApplicationDatesModal :is-open="showUpdateApplicationDatesModal" :spes-batch="ongoingBatch"
            :selected-district="selectedDistrict" :selected-batch="selectedBatch"
            :selected-application-date="selectedApplicationDate" @close="closeUpdateApplicationDatesModal"
            @updated="handleApplicationDatesUpdated" />

        <!-- Next Application Batch Modal -->
        <NextApplicationBatchModal :is-open="showNextApplicationBatchModal" :spes-batch="ongoingBatch"
            :selected-district="selectedDistrict" :existing-application-dates="applicationDates"
            @close="closeNextApplicationBatchModal" @updated="handleNextApplicationBatchSuccess" />

        <!-- Set Orientation Date Modal -->
        <SetOrientationDateModal :is-open="showSetOrientationDateModal" :spes-batch="ongoingBatch"
            :existing-orientation-date="orientationDate" :selected-district="selectedOrientationDistrict"
            :selected-orientation-date="selectedOrientationDate" @close="closeSetOrientationDateModal"
            @updated="handleOrientationDateUpdated" />
    </AdminLayout>
</template>
