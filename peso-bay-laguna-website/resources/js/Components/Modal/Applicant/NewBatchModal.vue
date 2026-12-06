<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import TextInput from '@/Components/ui/TextInput.vue';
import { ref, computed, watch } from 'vue';
import { Transition } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS & EMITS
// ============================================================================
const props = defineProps({
    isOpen: Boolean,
});

const emit = defineEmits(['close', 'success']);

// ============================================================================
// FORM DATA
// ============================================================================
const form = useForm({
    year: new Date().getFullYear(),
    start_date: '',
    end_date: '',
});

const currentYear = new Date().getFullYear();
const minYear = 2022;

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const isValidYear = computed(() => {
    return form.year >= minYear && form.year;
});

const isValidForm = computed(() => {
    return isValidYear.value && form.start_date && form.end_date &&
           !errors.value.year && !errors.value.start_date && !errors.value.end_date;
});

const spesBatch = computed(() => {
    if (form.year) {
        return `SPES-AY-${form.year}`;
    }
    return '';
});

const errors = ref({
    year: '',
    start_date: '',
    end_date: '',
});

// ============================================================================
// VALIDATION METHODS
// ============================================================================
const validateYear = () => {
    errors.value.year = '';

    if (!form.year) {
        errors.value.year = 'Year is required';
        return false;
    }

    if (form.year < minYear) {
        errors.value.year = `Year cannot be less than ${minYear}`;
        return false;
    }

    return true;
};

const validateStartDate = () => {
    errors.value.start_date = '';

    if (!form.start_date) {
        errors.value.start_date = 'Start date is required';
        return false;
    }

    // Validate that start date is in the same year as the batch
    if (form.year) {
        const startYear = new Date(form.start_date).getFullYear();
        if (startYear !== form.year) {
            errors.value.start_date = `Start date must be in year ${form.year} to match batch SPES-AY-${form.year}`;
            return false;
        }
    }

    return true;
};

const validateEndDate = () => {
    errors.value.end_date = '';

    if (!form.end_date) {
        errors.value.end_date = 'End date is required';
        return false;
    }

    // Validate that end date is in the same year as the batch
    if (form.year) {
        const endYear = new Date(form.end_date).getFullYear();
        if (endYear !== form.year) {
            errors.value.end_date = `End date must be in year ${form.year} to match batch SPES-AY-${form.year}`;
            return false;
        }
    }

    // Validate end date is after start date
    if (form.start_date && form.end_date) {
        const start = new Date(form.start_date);
        const end = new Date(form.end_date);

        if (end <= start) {
            errors.value.end_date = 'End date must be after start date';
            return false;
        }
    }

    return true;
};

const validateForm = () => {
    const yearValid = validateYear();
    const startDateValid = validateStartDate();
    const endDateValid = validateEndDate();
    return yearValid && startDateValid && endDateValid;
};

// ============================================================================
// FORM METHODS
// ============================================================================
const closeModal = () => {
    form.reset();
    form.year = currentYear;
    form.start_date = '';
    form.end_date = '';
    errors.value = { year: '', start_date: '', end_date: '' };
    emit('close');
};

const handleYearChange = () => {
    validateYear();
    // Re-validate dates if they're already filled
    if (form.start_date) {
        validateStartDate();
    }
    if (form.end_date) {
        validateEndDate();
    }
};

const handleStartDateChange = () => {
    validateStartDate();
    // Re-validate end date if it's already filled
    if (form.end_date) {
        validateEndDate();
    }
};

const handleEndDateChange = () => {
    validateEndDate();
};

const handleStartNewBatch = async () => {
    if (!validateForm()) {
        return;
    }

    try {
        const response = await fetch(route('spes_batch.startNewBatch'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                year: form.year,
                start_date: form.start_date,
                end_date: form.end_date
            })
        });

        const data = await response.json();

        if (data.success) {
            await Swal.fire({
                title: 'New SPES Batch Started!',
                text: data.message,
                icon: 'success',
                confirmButtonColor: '#007bff',
                confirmButtonText: 'Okay'
            });

            emit('success', spesBatch.value);
            closeModal();
        } else {
            await Swal.fire({
                title: 'Cannot Start New Batch',
                text: data.message,
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay'
            });
        }
    } catch (error) {
        console.error('Error starting new batch:', error);

        await Swal.fire({
            title: 'Error',
            text: 'Failed to start new batch. Please try again.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Okay'
        });
    }
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => props.isOpen, (newValue) => {
    if (newValue) {
        form.reset();
        form.year = currentYear;
        form.start_date = '';
        form.end_date = '';
        errors.value = { year: '', start_date: '', end_date: '' };
    }
});
</script>

<template>
    <!-- Background Overlay -->
    <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeModal"></div>
    </Transition>

    <!-- Modal -->
    <Transition name="modal">
        <div v-if="isOpen"
            class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-lg w-full max-h-[95vh] overflow-hidden">

                <!-- Modal Header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        Start New Batch
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(90vh-120px)]">

                    <!-- Instructions -->
                    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-center mb-2">
                            <svg class="w-5 h-5 text-blue-600 mt-0.5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <h4 class="text-sm font-medium text-blue-900">New SPES Batch Instructions:</h4>
                        </div>
                        <ul class="text-xs text-blue-800 space-y-1 mb-3 mt-4">
                            <li>• Enter the year for the new SPES batch</li>
                            <li>• Format will be SPES-AY-YYYY (e.g., SPES-AY-2025)</li>
                            <li>• Set the start and end dates for the summer program</li>
                            <li>• Cannot create batches older than existing batches</li>
                        </ul>
                    </div>

                    <!-- SPES Batch Year Form -->
                    <div class="space-y-4">
                        <TextInput id="year" v-model.number="form.year" type="number" label="Year *"
                            placeholder="e.g., 2025" :message="errors.year" @input="handleYearChange"
                            @blur="validateYear" />

                        <TextInput id="start_date" v-model="form.start_date" type="date" label="Start Date *"
                            :message="errors.start_date" @input="handleStartDateChange"
                            @blur="validateStartDate" />

                        <TextInput id="end_date" v-model="form.end_date" type="date" label="End Date *"
                            :message="errors.end_date" @input="handleEndDateChange"
                            @blur="validateEndDate" />

                        <!-- SPES Batch Preview -->
                        <div v-if="spesBatch" class="p-3 bg-blue-50 border border-blue-200 rounded-lg">
                            <div class="flex items-center mb-2">
                                <svg class="w-5 h-5 text-blue-600 mr-2" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="text-sm font-medium text-blue-900">SPES Batch:</span>
                                <span class="ml-2 text-sm font-bold text-blue-700">{{ spesBatch }}</span>
                            </div>
                            <div v-if="form.start_date && form.end_date" class="flex items-center text-xs text-gray-600">
                                <svg class="w-4 h-4 text-gray-500 mr-2" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>{{ new Date(form.start_date).toLocaleDateString() }} - {{ new Date(form.end_date).toLocaleDateString() }}</span>
                            </div>
                        </div>

                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="flex items-center space-x-2 justify-end p-4 border-t border-gray-200">
                    <SecondaryButton @click="closeModal" class="rounded-lg text-sm font-medium px-5 py-2.5">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton @click="handleStartNewBatch" :disabled="!isValidForm || form.processing"
                        class="rounded-lg text-sm font-medium px-5 py-2.5"
                        :class="{ 'opacity-50 cursor-not-allowed': !isValidForm || form.processing }">
                        <span v-if="form.processing">Starting...</span>
                        <span v-else>
                            Start SPES Batch
                        </span>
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
