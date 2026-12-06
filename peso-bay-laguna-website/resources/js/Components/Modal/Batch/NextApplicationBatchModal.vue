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
    selectedDistrict: {
        type: String,
        default: null
    },
    existingApplicationDates: {
        type: Object,
        default: () => ({})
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
           form.value.application_date_from !== '' &&
           form.value.application_date_to !== '';
});

const modalTitle = computed(() => {
    return `Create Next Application Batch`;
});

const submitButtonText = computed(() => {
    return 'Create Next Batch';
});

// Get the next batch number automatically
const nextBatchNumber = computed(() => {
    if (!props.existingApplicationDates || !props.existingApplicationDates[props.selectedDistrict]) {
        return 'Batch 1';
    }

    const districtData = props.existingApplicationDates[props.selectedDistrict];
    const existingBatches = Object.keys(districtData);

    if (existingBatches.length === 0) {
        return 'Batch 1';
    }

    // Extract batch numbers and find the highest
    const batchNumbers = existingBatches.map(batch => {
        const match = batch.match(/Batch (\d+)/);
        return match ? parseInt(match[1]) : 0;
    });

    const maxBatchNumber = Math.max(...batchNumbers);
    return `Batch ${maxBatchNumber + 1}`;
});

// Check if current batch is closed (all application periods are closed)
const isCurrentBatchClosed = computed(() => {
    if (!props.existingApplicationDates || !props.existingApplicationDates[props.selectedDistrict]) {
        return true; // No existing dates means we can create new ones
    }

    const districtData = props.existingApplicationDates[props.selectedDistrict];
    const allPeriods = Object.values(districtData);

    // Check if all application periods are closed
    return allPeriods.every(period => period.status === 'Closed');
});

// ============================================================================
// METHODS
// ============================================================================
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

    // Validate date range
    const fromDate = new Date(form.value.application_date_from);
    const toDate = new Date(form.value.application_date_to);

    if (fromDate >= toDate) {
        Swal.fire({
            title: 'Invalid Date Range',
            text: 'End date must be after start date.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
        });
        return;
    }

    // Check if current batch is closed
    if (!isCurrentBatchClosed.value) {
        Swal.fire({
            title: 'Cannot Create Next Batch',
            text: 'Cannot create next application batch while current batch is still open. Please close all application periods first.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
        });
        return;
    }

    const result = await Swal.fire({
        title: 'Create Next Application Batch?',
        text: `This will create ${form.value.batch} for ${form.value.district} district.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Create!'
    });

    if (!result.isConfirmed) return;

    processing.value = true;

    try {
        const response = await fetch(route('spes_batch.setApplicationDates'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                spes_batch_id: props.spesBatch.spes_batch_id,
                dates: [{
                    district: form.value.district,
                    batch: form.value.batch,
                    application_date_from: form.value.application_date_from,
                    application_date_to: form.value.application_date_to,
                }],
                is_reopen: true,
                reopen_mode: 'nextbatch'
            })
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
            throw new Error(data.message || 'Failed to create next application batch');
        }
    } catch (error) {
        Swal.fire({
            title: 'Error',
            text: error.message || 'Failed to create next application batch. Please try again.',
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
    if (newValue && props.selectedDistrict) {
        nextTick(() => {
            form.value = {
                district: props.selectedDistrict,
                batch: nextBatchNumber.value,
                application_date_from: '',
                application_date_to: '',
            };
        });
    }
});

// Watch for changes in nextBatchNumber to update the form
watch(nextBatchNumber, (newValue) => {
    if (props.isOpen) {
        form.value.batch = newValue;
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
            <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[95vh] overflow-hidden"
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
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <p class="text-sm text-blue-800">
                                    <strong>Note:</strong> This will create the next application batch with an auto-incremented batch number. All current application periods must be closed before creating a new batch.
                                </p>
                            </div>


                            <!-- Application Settings -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Next Application Batch Details</h4>

                                <div class="space-y-4">
                                    <!-- District (Read-only) -->
                                    <div>
                                        <label for="district" class="input-label text-xs">
                                            District
                                        </label>
                                        <input v-model="form.district" type="text" id="district" readonly
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-gray-100 !text-gray-700" />
                                    </div>

                                    <!-- Batch (Auto-generated) -->
                                    <div>
                                        <label for="batch" class="input-label text-xs">
                                            Batch
                                        </label>
                                        <input v-model="form.batch" type="text" id="batch" readonly
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-gray-50 !text-gray-700" />
                                    </div>

                                    <!-- Start Date -->
                                    <div>
                                        <label for="start_date" class="input-label text-xs">
                                            Application Start Date <span class="text-red-500">*</span>
                                        </label>
                                        <input v-model="form.application_date_from" type="date" id="start_date" required
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-white" />
                                    </div>

                                    <!-- End Date -->
                                    <div>
                                        <label for="end_date" class="input-label text-xs">
                                            Application End Date <span class="text-red-500">*</span>
                                        </label>
                                        <input v-model="form.application_date_to" type="date" id="end_date" required
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-white" />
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
                    <PrimaryButton @click="submitForm" :disabled="processing || !isFormValid || !isCurrentBatchClosed"
                        class="rounded-lg text-sm font-medium px-5 py-2.5"
                        :class="{ 'opacity-50 cursor-not-allowed': processing || !isFormValid || !isCurrentBatchClosed }">
                        <span v-if="processing">Creating...</span>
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
