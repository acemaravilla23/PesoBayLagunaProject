<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import TextInput from '@/Components/ui/TextInput.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import { ref, computed, watch } from 'vue';
import { Transition } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS & EMITS
// ============================================================================
const props = defineProps({
    isOpen: Boolean,
    applicantIds: Array,
    applicantsData: Array,
    spesBatch: String,
});

const emit = defineEmits(['close', 'success']);

// ============================================================================
// FORM DATA
// ============================================================================
const form = useForm({
    applicant_ids: [],
    spes_ay_id: '',
    spes_id_no: 'PGL-SPES-',
});

// Separate refs for the digit inputs
const idDigits = ref('');

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const selectedApplicant = computed(() => {
    return props.applicantsData && props.applicantsData.length > 0 ? props.applicantsData[0] : null;
});

const modalTitle = computed(() => {
    if (selectedApplicant.value) {
        return `Assign SPES ID for ${selectedApplicant.value.firstname} ${selectedApplicant.value.lastname}`;
    }
    return 'Assign SPES ID';
});


// ============================================================================
// INPUT HANDLERS
// ============================================================================
const handleIdInput = (event) => {
    const value = event.target.value;
    // Allow only uppercase letters and digits after the fixed prefix
    const suffix = value.replace(/^PGL-SPES-/, '');
    const cleaned = suffix.replace(/[^A-Z0-9]/g, '').slice(0, 6);
    idDigits.value = cleaned;
    form.spes_id_no = 'PGL-SPES-' + cleaned;
};

const handleIdKeydown = (event) => {
    // Allow backspace, delete, tab, escape, enter, and arrow keys
    if ([8, 9, 27, 13, 46, 37, 38, 39, 40].indexOf(event.keyCode) !== -1 ||
        // Allow Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X
        (event.keyCode === 65 && event.ctrlKey === true) ||
        (event.keyCode === 67 && event.ctrlKey === true) ||
        (event.keyCode === 86 && event.ctrlKey === true) ||
        (event.keyCode === 88 && event.ctrlKey === true)) {
        return;
    }
    // Ensure that it is a number and stop the keypress
    if ((event.shiftKey || (event.keyCode < 48 || event.keyCode > 57)) && (event.keyCode < 96 || event.keyCode > 105)) {
        event.preventDefault();
    }
    // Limit suffix to 6 characters after fixed prefix
    if (event.target.value.replace(/^PGL-SPES-/, '').length >= 6) {
        event.preventDefault();
    }
};

// ============================================================================
// FORM METHODS
// ============================================================================
const closeModal = () => {
    form.reset();
    form.spes_ay_id = '';
    form.spes_id_no = 'PGL-SPES-';
    idDigits.value = '';
    emit('close');
};

const checkSpesIdExists = async (spesAyId, spesIdNumber) => {
    try {
        const response = await fetch(route('application_management.checkSpesId'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                spes_ay_id: spesAyId,
                spes_id_number: spesIdNumber
            })
        });

        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error checking SPES ID:', error);
        return { exists: false, error: true };
    }
};

const showSingleSelectionWarning = () => {
    return Swal.fire({
        title: 'Single Selection Required',
        text: 'Please select only one applicant to assign SPES ID.',
        icon: 'warning',
        confirmButtonColor: '#007bff',
        confirmButtonText: 'Okay'
    });
};

const showConfirmationDialog = () => {
    return Swal.fire({
        title: 'Confirm SPES ID Assignment',
        text: `You're about to assign SPES ID ${form.spes_ay_id} and ID Number ${form.spes_id_no} to ${selectedApplicant.value?.firstname} ${selectedApplicant.value?.lastname}. This action cannot be undone.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Assign SPES ID',
        cancelButtonText: 'Cancel'
    });
};

const showSuccessMessage = () => {
    Swal.fire({
        title: 'SPES ID Assigned Successfully!',
        text: `SPES ID ${form.spes_ay_id} and ID Number ${form.spes_id_no} have been assigned to ${selectedApplicant.value?.firstname} ${selectedApplicant.value?.lastname}.`,
        icon: 'success',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay'
    });
};

const showErrorMessage = (errors) => {
    const errorMessages = Object.values(errors).flat().join('\n');
    Swal.fire({
        title: 'Assignment Failed',
        text: errorMessages,
        icon: 'error',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay'
    });
};

const submitForm = async () => {
    // Check if only one applicant is selected
    if (!props.applicantIds || props.applicantIds.length !== 1) {
        await showSingleSelectionWarning();
        return;
    }

    // Validate that both fields have correct digit count
    if (idDigits.value.length !== 6) {
        Swal.fire({
            title: 'Invalid ID Number',
            text: 'SPES ID Number must be 6 uppercase letters/digits (suffix).',
            icon: 'error',
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Okay'
        });
        return;
    }

    // Check if SPES ID or ID Number already exists
    const existenceCheck = await checkSpesIdExists(form.spes_ay_id, form.spes_id_no);

    if (existenceCheck.error) {
        Swal.fire({
            title: 'Error',
            text: 'Failed to validate SPES ID. Please try again.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Okay'
        });
        return;
    }

    if (existenceCheck.exists) {
        Swal.fire({
            title: 'ID Already Exists',
            text: `SPES ID Number ${form.spes_id_no} is already taken. Please choose a different number.`,
            icon: 'warning',
            confirmButtonColor: '#f59e0b',
            confirmButtonText: 'Okay'
        });
        return;
    }

    form.applicant_ids = props.applicantIds;

    const result = await showConfirmationDialog();

    if (result.isConfirmed) {
        form.post(route('application_management.convertToSpes'), {
            preserveScroll: true,
            onSuccess: (page) => {
                if (page?.props?.flash?.error) {
                    Swal.fire({ title: 'Error', text: page.props.flash.error, icon: 'error', confirmButtonColor: '#ef4444', confirmButtonText: 'Okay' });
                    return;
                }
                if (page?.props?.flash?.info) {
                    Swal.fire({ title: 'Information', text: page.props.flash.info, icon: 'info', confirmButtonColor: '#2563eb', confirmButtonText: 'Okay' });
                    emit('success');
                    closeModal();
                    return;
                }
                // Default: success
                showSuccessMessage();
                emit('success');
                closeModal();
            },
            onError: (errors) => {
                showErrorMessage(errors);
            }
        });
    }
};

// Initialize form when modal opens
watch(() => props.isOpen, (newValue) => {
    if (newValue && props.applicantIds) {
        form.applicant_ids = props.applicantIds;
        // Auto-generate SPES batch ID from spesBatch prop (e.g., SPES-AY-2024)
        if (props.spesBatch) {
            form.spes_ay_id = props.spesBatch;
        }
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
            <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[90vh] overflow-hidden">

                <!-- Modal Header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        {{ modalTitle }}
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>

                <!-- Modal Body -->
                <form @submit.prevent="submitForm">
                    <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(95vh-120px)]">
                        <div class="space-y-4">

                            <!-- Information Banner -->
                            <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                                <div class="flex items-start">
                                    <svg class="w-5 h-5 text-blue-600 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                            clip-rule="evenodd"></path>
                                    </svg>
                                    <div class="text-sm">
                                        <p class="font-medium text-blue-800">SPES ID Assignment</p>
                                        <p class="text-blue-700 mt-1">
                                            Assign SPES ID and ID Number to the selected applicant.
                                            <span class="font-semibold">Only one applicant can be processed at a
                                                time.</span>
                                            Enter exactly <span class="font-semibold">4 digits for SPES ID</span> and
                                            <span class="font-semibold">8 digits for ID Number</span>.
                                        </p>
                                    </div>
                                </div>
                            </div>


                            <!-- Custom SPES ID Input -->
                            <div class="space-y-2">
                                <label for="spes_id_input" class="block text-xs font-medium text-gray-700">
                                    SPES Batch ID (auto) <span class="text-red-500">*</span>
                                </label>
                                <input id="spes_ay_id" type="text" v-model="form.spes_ay_id" readonly
                                    class="w-full input-field px-3 py-2 text-sm bg-gray-100 cursor-not-allowed" />
                                <div v-if="form.errors.spes_ay_id" class="text-red-500 text-sm">{{
                                    form.errors.spes_ay_id }}</div>
                            </div>

                            <!-- Custom ID Number Input -->
                            <div class="space-y-2">
                                <label for="id_number_input" class="block text-xs font-medium text-gray-700">
                                    SPES ID Number <span class="text-red-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input id="id_number_input" type="text" :value="form.spes_id_no"
                                        @input="handleIdInput" @keydown="handleIdKeydown" maxlength="16"
                                        placeholder="PGL-SPES-XXXXXX"
                                        class="flex-1 input-field rounded-md px-3 py-2 text-sm " required />
                                </div>
                                <div v-if="form.errors.spes_id_no" class="text-red-500 text-sm">
                                    {{ form.errors.spes_id_no }}
                                </div>
                            </div>

                        </div>

                        <!-- Modal Footer -->
                        <div class="flex items-center space-x-2 justify-end mt-6 pt-4 border-t border-gray-200">
                            <SecondaryButton @click="closeModal" type="button"
                                class="rounded-lg text-sm font-medium px-5 py-2.5">
                                Cancel
                            </SecondaryButton>
                            <PrimaryButton @click="submitForm" :disabled="form.processing"
                                class="rounded-lg text-sm font-medium px-5 py-2.5">
                                <span v-if="form.processing">Assigning...</span>
                                <span v-else>Assign SPES ID</span>
                            </PrimaryButton>
                        </div>
                    </div>
                </form>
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
