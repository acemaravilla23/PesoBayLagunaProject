<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import { ref, computed, watch, nextTick } from 'vue';
import { Transition } from 'vue';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    isOpen: {
        type: Boolean,
        default: false
    },
    spesBatch: {
        type: Object,
        default: null
    },
    existingApplicationDates: {
        type: Object,
        default: () => ({})
    },
    reopenDistrict: {
        type: String,
        default: null
    },
    selectedDistrict: {
        type: String,
        default: null
    },
    selectedBatch: {
        type: String,
        default: null
    },
    selectedApplicationDate: {
        type: Object,
        default: null
    }
});

// ============================================================================
// EMITS
// ============================================================================
const emit = defineEmits(['close', 'updated']);

// ============================================================================
// FORM MANAGEMENT
// ============================================================================
const processing = ref(false);

const form = ref({
    district: 'Local',
    batch: 'Batch 1',
    application_date_from: '',
    application_date_to: '',
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const isFormValid = computed(() => {
    return form.value.district !== '' &&
           form.value.batch !== '' &&
           form.value.application_date_from !== '' &&
           form.value.application_date_to !== '';
});

const hasExistingData = computed(() => {
    return props.existingApplicationDates?.[form.value.district] !== undefined;
});

const isReopening = computed(() => {
    return props.reopenDistrict !== null;
});

// Available batch options (excluding existing ones)
const availableBatchOptions = computed(() => {
    const allBatches = ['Batch 1', 'Batch 2', 'Batch 3', 'Batch 4', 'Batch 5'];

    // If reopening, show all options
    if (isReopening.value) {
        return allBatches;
    }

    // For new creation, filter out existing batches for the selected district
    const existingBatches = [];
    if (props.existingApplicationDates && props.existingApplicationDates[form.value.district]) {
        const districtData = props.existingApplicationDates[form.value.district];
        Object.keys(districtData).forEach(batch => {
            existingBatches.push(batch);
        });
    }

    return allBatches.filter(batch => !existingBatches.includes(batch));
});

const reopenMode = computed(() => {
    if (!props.reopenDistrict) return null;
    if (props.reopenDistrict.startsWith('extend_')) return 'extend';
    if (props.reopenDistrict.startsWith('nextbatch_')) return 'nextbatch';
    return null;
});

const reopenDistrict = computed(() => {
    if (!props.reopenDistrict) return null;
    return props.reopenDistrict.replace('extend_', '').replace('nextbatch_', '');
});

const modalTitle = computed(() => {
    if (reopenMode.value === 'extend') return 'Extend Application Period';
    if (reopenMode.value === 'nextbatch') return 'Start Next Batch';
    return hasExistingData.value ? 'Update Application Date' : 'Set Application Date';
});

const submitButtonText = computed(() => {
    if (reopenMode.value === 'extend') return 'Extend Application';
    if (reopenMode.value === 'nextbatch') return 'Start Next Batch';
    return hasExistingData.value ? 'Update Date' : 'Set Date';
});

// ============================================================================
// METHODS
// ============================================================================
const validateDates = (form) => {
    if (form.application_date_from && form.application_date_to) {
        const fromDate = new Date(form.application_date_from);
        const toDate = new Date(form.application_date_to);

        if (fromDate >= toDate) {
            Swal.fire({
                title: 'Invalid Date Range',
                text: 'End date must be after the start date.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
            return false;
        }

        // Extract year from SPES batch (e.g., "SPES-AY-2024" -> 2024)
        const spesBatchYear = extractYearFromBatch(props.spesBatch?.spes_batch);

        if (spesBatchYear) {
            const fromYear = fromDate.getFullYear();
            const toYear = toDate.getFullYear();

            if (fromYear !== spesBatchYear) {
                Swal.fire({
                    title: 'Invalid Start Date Year',
                    text: `Start date must be in year ${spesBatchYear} to match ${props.spesBatch?.spes_batch}.`,
                    icon: 'error',
                    confirmButtonColor: '#ef4444',
                });
                return false;
            }

            if (toYear !== spesBatchYear) {
                Swal.fire({
                    title: 'Invalid End Date Year',
                    text: `End date must be in year ${spesBatchYear} to match ${props.spesBatch?.spes_batch}.`,
                    icon: 'error',
                    confirmButtonColor: '#ef4444',
                });
                return false;
            }
        }
    }
    return true;
};

const extractYearFromBatch = (spesBatch) => {
    if (!spesBatch) return null;
    const match = spesBatch.match(/SPES-AY-(\d{4})/);
    return match ? parseInt(match[1]) : null;
};

const submitForm = async () => {
    if (!isFormValid.value) {
        Swal.fire({
            title: 'Missing Required Fields',
            text: 'Please fill in all required fields.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
        });
        return;
    }

    if (!validateDates(form.value)) return;

    let action, actionText, confirmText;

    if (reopenMode.value === 'extend') {
        action = 'extend';
        actionText = 'Extend';
        confirmText = `This will extend the application period for ${form.value.district} district in ${props.spesBatch?.spes_batch} with new dates (same batch). A new record will be created.`;
    } else if (reopenMode.value === 'nextbatch') {
        action = 'start next batch';
        actionText = 'Start Next Batch';
        confirmText = `This will start ${form.value.batch} for ${form.value.district} district in ${props.spesBatch?.spes_batch}. A new record will be created.`;
    } else if (hasExistingData.value) {
        action = 'update';
        actionText = 'Update';
        confirmText = `This will update the application date for ${form.value.district} district in ${props.spesBatch?.spes_batch}. Renewal date will also be updated automatically.`;
    } else {
        action = 'set';
        actionText = 'Set';
        confirmText = `This will set the application date for ${form.value.district} district in ${props.spesBatch?.spes_batch}. Renewal date will also be set automatically.`;
    }

    const result = await Swal.fire({
        title: `${actionText} Application Date?`,
        text: confirmText,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: `Yes, ${actionText}!`
    });

    if (!result.isConfirmed) return;

    processing.value = true;

    try {
        const requestData = {
            spes_batch_id: props.spesBatch.spes_batch_id,
            dates: [form.value],
            is_reopen: props.reopenDistrict !== null, // Flag to indicate this is a reopen action
            reopen_mode: reopenMode.value // 'extend' or 'nextbatch'
        };

        // Debug the request data

        const response = await fetch(route('spes_batch.setApplicationDates'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(requestData)
        });

        const data = await response.json();

        if (data.success) {
            await Swal.fire({
                title: 'Success!',
                text: data.message,
                icon: 'success',
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'Okay',
            });
            closeModal();
            emit('updated');
        } else {
            throw new Error(data.message || 'Failed to set application date');
        }
    } catch (error) {
        Swal.fire({
            title: 'Error',
            text: error.message || 'Failed to set application date. Please try again.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Okay',
        });
    } finally {
        processing.value = false;
    }
};

const closeModal = () => {
    form.value = {
        district: 'Local',
        batch: 'Batch 1',
        application_date_from: '',
        application_date_to: '',
    };
    emit('close');
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => props.isOpen, (newValue) => {
    if (newValue && props.spesBatch) {
        nextTick(() => {
            // Get next batch number
            const getNextBatch = (currentBatch) => {
                const match = currentBatch.match(/Batch (\d+)/);
                if (match) {
                    const nextNum = parseInt(match[1]) + 1;
                    return `Batch ${nextNum}`;
                }
                return 'Batch 2';
            };

            // If selectedApplicationDate is provided, use it directly (for update mode)
            if (props.selectedApplicationDate && props.selectedDistrict && props.selectedBatch) {
                const appDate = props.selectedApplicationDate;

                // Format dates for date input (YYYY-MM-DD)
                let fromDate = appDate.application_date_from || '';
                let toDate = appDate.application_date_to || '';

                // If dates are in datetime format, extract just the date part
                if (fromDate && fromDate.includes(' ')) {
                    fromDate = fromDate.split(' ')[0];
                }
                if (toDate && toDate.includes(' ')) {
                    toDate = toDate.split(' ')[0];
                }

                form.value = {
                    district: props.selectedDistrict,
                    batch: props.selectedBatch,
                    application_date_from: fromDate,
                    application_date_to: toDate,
                };
                return;
            }

            // Determine initial district
            const initialDistrict = reopenDistrict.value || props.selectedDistrict || 'Local';

            // Debug district determination

            // Reset form with the initial district
            form.value = {
                district: initialDistrict,
                batch: 'Batch 1', // Always start with Batch 1 for first-time setup
                application_date_from: '',
                application_date_to: '',
            };

            if (reopenMode.value === 'extend') {
                // Extend mode - keep same batch, clear dates
                const existingData = props.existingApplicationDates?.[initialDistrict];
                if (existingData) {
                    form.value.batch = existingData.batch; // Keep same batch
                    form.value.application_date_from = '';
                    form.value.application_date_to = '';
                }
            } else if (reopenMode.value === 'nextbatch') {
                // Next batch mode - increment batch, clear dates
                const existingData = props.existingApplicationDates?.[initialDistrict];
                if (existingData) {
                    form.value.batch = getNextBatch(existingData.batch); // Increment batch
                    form.value.application_date_from = '';
                    form.value.application_date_to = '';
                }
            } else if (!props.reopenDistrict && props.existingApplicationDates?.[initialDistrict]) {
                // Normal update mode - load all existing data
                const districtData = props.existingApplicationDates[initialDistrict];
                form.value = {
                    district: initialDistrict,
                    batch: districtData.batch || 'Batch 1',
                    application_date_from: districtData.application_date_from || '',
                    application_date_to: districtData.application_date_to || '',
                };
            } else if (!props.reopenDistrict) {
                // First-time setup - ensure Batch 1
                form.value = {
                    district: initialDistrict,
                    batch: 'Batch 1',
                    application_date_from: '',
                    application_date_to: '',
                };
            }
        });
    }
});

// Watch district changes to load existing data (only if not reopening)
watch(() => form.value.district, (newDistrict) => {
    // Don't auto-load data when reopening - user should enter new values
    if (isReopening.value) return;

    if (props.existingApplicationDates?.[newDistrict]) {
        const districtData = props.existingApplicationDates[newDistrict];
        form.value.batch = districtData.batch || 'Batch 1';
        form.value.application_date_from = districtData.application_date_from || '';
        form.value.application_date_to = districtData.application_date_to || '';
    } else {
        // Reset to defaults if no existing data
        form.value.batch = 'Batch 1';
        form.value.application_date_from = '';
        form.value.application_date_to = '';
    }
});

// Watch available batch options to auto-select first available batch
watch(availableBatchOptions, (newOptions) => {
    if (!isReopening.value && newOptions.length > 0 && !newOptions.includes(form.value.batch)) {
        // If current batch is not available, select the first available one
        form.value.batch = newOptions[0];
    }
});

</script>

<template>
    <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeModal"></div>
    </Transition>

    <Transition name="modal">
        <div v-if="isOpen"
            class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-4xl w-full max-h-[95vh] overflow-hidden"
                @click.stop>

                <!-- Modal header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        {{ modalTitle }}
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>
                <!-- Modal Header End -->

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(90vh-120px)]">
                    <form @submit.prevent="submitForm">
                        <div class="space-y-6">

                            <!-- Note -->
                            <div v-if="reopenMode === 'extend'" class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <p class="text-sm text-blue-800">
                                    <strong>Extend Application:</strong> This will extend the application period with the same batch number but new dates. A new record will be created and the previous period will be closed. Renewal dates will also be updated.
                                </p>
                            </div>
                            <div v-else-if="reopenMode === 'nextbatch'" class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <p class="text-sm text-blue-800">
                                    <strong>Next Batch:</strong> This will start the next batch with an incremented batch number. A new record will be created and the previous batch will be closed. Renewal dates will also be set.
                                </p>
                            </div>
                            <div v-else class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <p class="text-sm text-blue-800">
                                    <strong>Note:</strong> Setting application dates will also automatically set the same dates for renewal applications.
                                </p>
                            </div>

                            <!-- Application Date Settings -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Application Period Details</h4>

                                <div class="space-y-4">
                                    <!-- District -->
                                    <div>
                                        <label for="district" class="input-label text-xs">
                                            District <span class="text-red-500">*</span>
                                        </label>
                                        <input v-model="form.district" type="text" id="district" readonly
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-gray-100 !text-gray-700" />
                                        <p v-if="reopenMode === 'extend'" class="mt-1 text-xs text-blue-600">
                                            Extending application for {{ form.district }} district
                                        </p>
                                        <p v-else-if="reopenMode === 'nextbatch'" class="mt-1 text-xs text-green-600">
                                            Starting next batch for {{ form.district }} district
                                        </p>
                                        <p v-else class="mt-1 text-xs text-gray-600">
                                            Setting up application for {{ form.district }} district
                                        </p>
                                    </div>

                                    <!-- Batch -->
                                    <div>
                                        <label for="batch" class="input-label text-xs">
                                            Batch <span class="text-red-500">*</span>
                                        </label>
                                        <input v-model="form.batch" type="text" id="batch" readonly
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-gray-100 !text-gray-700" />
                                        <p v-if="reopenMode === 'nextbatch'" class="mt-1 text-xs text-green-600">
                                            Auto-incremented to next batch
                                        </p>
                                        <p v-else-if="reopenMode === 'extend'" class="mt-1 text-xs text-blue-600">
                                            Extending with same batch number
                                        </p>
                                        <p v-else class="mt-1 text-xs text-gray-600">
                                            First batch for {{ form.district }} district
                                        </p>
                                    </div>


                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <!-- Start Date -->
                                        <div>
                                            <label for="date_from" class="input-label text-xs">
                                                Application Start Date <span class="text-red-500">*</span>
                                            </label>
                                            <input v-model="form.application_date_from" type="date" id="date_from" required
                                                class="input-field py-2.5 text-sm rounded-md w-full !bg-white" />
                                        </div>

                                        <!-- End Date -->
                                        <div>
                                            <label for="date_to" class="input-label text-xs">
                                                Application End Date <span class="text-red-500">*</span>
                                            </label>
                                            <input v-model="form.application_date_to" type="date" id="date_to" required
                                                class="input-field py-2.5 text-sm rounded-md w-full !bg-white" />
                                        </div>
                                    </div>
                                </div>
                            </div>



                        </div>
                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center space-x-2 justify-end p-4 border-t border-gray-200">
                    <SecondaryButton @click="closeModal" class="rounded-lg text-sm font-medium px-5 py-2.5">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton @click="submitForm" :disabled="processing || !isFormValid"
                        class="rounded-lg text-sm font-medium px-5 py-2.5"
                        :class="{ 'opacity-50 cursor-not-allowed': processing || !isFormValid }">
                        <span v-if="processing">
                            {{ reopenMode === 'extend' ? 'Extending...' : (reopenMode === 'nextbatch' ? 'Starting...' : (hasExistingData ? 'Updating...' : 'Setting...')) }}
                        </span>
                        <span v-else>{{ submitButtonText }}</span>
                    </PrimaryButton>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.modal-enter-active,
.modal-leave-active {
    transition: all 0.3s ease;
}

.modal-enter-from {
    opacity: 0;
    transform: translateY(-20px) scale(0.95);
}

.modal-leave-to {
    opacity: 0;
    transform: translateY(20px) scale(0.95);
}
</style>
