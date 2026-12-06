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
    return form.value.application_date_from !== '' &&
           form.value.application_date_to !== '';
});

const modalTitle = computed(() => {
    return `Update Application Dates - ${props.selectedDistrict} ${props.selectedBatch}`;
});

const submitButtonText = computed(() => {
    return 'Update Dates';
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

    const result = await Swal.fire({
        title: 'Update Application Dates?',
        text: `This will update the application dates for ${props.selectedDistrict} ${props.selectedBatch}.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Update!'
    });

    if (!result.isConfirmed) return;

    processing.value = true;

    try {
        const response = await fetch(route('spes_batch.updateApplicationDates'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                spes_batch_id: props.spesBatch.spes_batch_id,
                district: props.selectedDistrict,
                batch: props.selectedBatch,
                application_date_from: form.value.application_date_from,
                application_date_to: form.value.application_date_to,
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
            throw new Error(data.message || 'Failed to update application dates');
        }
    } catch (error) {
        Swal.fire({
            title: 'Error',
            text: error.message || 'Failed to update application dates. Please try again.',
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
    if (newValue && props.selectedApplicationDate) {
        nextTick(() => {
            form.value = {
                district: props.selectedDistrict,
                batch: props.selectedBatch,
                application_date_from: props.selectedApplicationDate.application_date_from || '',
                application_date_to: props.selectedApplicationDate.application_date_to || '',
            };
        });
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
                                    <strong>Note:</strong> Updating application dates will affect both application and renewal periods for this district and batch.
                                </p>
                            </div>

                            <!-- Application Settings -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Application Date Details</h4>

                                <div class="space-y-4">
                                    <!-- District (Read-only) -->
                                    <div>
                                        <label for="district" class="input-label text-xs">
                                            District
                                        </label>
                                        <input v-model="form.district" type="text" id="district" readonly
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-gray-100 !text-gray-700" />
                                    </div>

                                    <!-- Batch (Read-only) -->
                                    <div>
                                        <label for="batch" class="input-label text-xs">
                                            Batch
                                        </label>
                                        <input v-model="form.batch" type="text" id="batch" readonly
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-gray-100 !text-gray-700" />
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
                    <PrimaryButton @click="submitForm" :disabled="processing || !isFormValid"
                        class="rounded-lg text-sm font-medium px-5 py-2.5"
                        :class="{ 'opacity-50 cursor-not-allowed': processing || !isFormValid }">
                        <span v-if="processing">Updating...</span>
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
