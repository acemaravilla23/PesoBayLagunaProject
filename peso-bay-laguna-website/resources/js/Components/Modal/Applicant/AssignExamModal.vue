<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import TextInput from '@/Components/ui/TextInput.vue';
import Select from '@/Components/ui/Select.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import ModalFooter from '@/Components/Modal/Components/ModalFooter.vue';
import { ref, computed, watch } from 'vue';
import { Transition } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Swal from 'sweetalert2';
import { locationData } from '@/data/locations';

// ============================================================================
// PROPS & EMITS
// ============================================================================
const props = defineProps({
    isOpen: Boolean,
    applicantIds: Array,
    applicantsData: Array,
});

const emit = defineEmits(['close', 'success']);

// ============================================================================
// FORM DATA
// ============================================================================
const form = useForm({
    applicant_ids: [],
    examinee: '',
    exam_batch: '',
    exam_schedule: '',
    exam_location: '',
    exam_building: '',
    exam_room: '',
});

// ============================================================================
// DROPDOWN OPTIONS
// ============================================================================
const examineeOptions = [
    'Sir Rafael Gonzalez',
    'Ma\'am Maria Santos',
    'Sir Juan Dela Cruz',
    'Ma\'am Ana Reyes',
    'Sir Pedro Martinez'
];

const locationOptions = Object.keys(locationData);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const applicantBatch = computed(() => {
    if (!props.applicantsData || props.applicantsData.length === 0) return '';
    // All applicants should be from the same batch, so we can use the first one
    return props.applicantsData[0].batch || '';
});

const buildingOptions = computed(() => {
    if (!form.exam_location || !locationData[form.exam_location]) return [];
    return Object.keys(locationData[form.exam_location]);
});

const roomOptions = computed(() => {
    if (!form.exam_location || !form.exam_building ||
        !locationData[form.exam_location] ||
        !locationData[form.exam_location][form.exam_building]) return [];
    return locationData[form.exam_location][form.exam_building];
});

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => props.isOpen, (newValue) => {
    if (newValue) {
        // Set the batch automatically when modal opens
        form.exam_batch = applicantBatch.value;
    }
});

watch(() => form.exam_location, (newValue) => {
    // Reset building and room when location changes
    form.exam_building = '';
    form.exam_room = '';
});

watch(() => form.exam_building, (newValue) => {
    // Reset room when building changes
    form.exam_room = '';
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
// No default batch selection - users must select manually

// ============================================================================
// FORM METHODS
// ============================================================================
const closeModal = () => {
    form.reset();
    emit('close');
};

const showConfirmationDialog = () => {
    return Swal.fire({
        title: 'Confirm Exam Assignment',
        text: `You're about to assign exams to ${props.applicantIds.length} applicant(s). This action cannot be undone.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Assign Exams',
        cancelButtonText: 'Cancel'
    });
};

const showSuccessMessage = () => {
    Swal.fire({
        title: 'Exams Assigned Successfully!',
        text: `${props.applicantIds.length} applicant(s) have been scheduled for examinations.`,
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
    form.applicant_ids = props.applicantIds;

    const result = await showConfirmationDialog();

    if (result.isConfirmed) {
        form.post(route('application_management.bulk.assign-exam'), {
            preserveScroll: true,
            onSuccess: () => {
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
                        Assign Examination to {{ applicantIds.length }} Applicant(s)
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
                                            s clip-rule="evenodd"></path>
                                    </svg>
                                    <div class="text-sm">
                                        <p class="font-medium text-blue-800">Exam Assignment Guidelines</p>
                                        <p class="text-blue-700 mt-1">
                                            Assign the exam to the new applicants.
                                            <span class="font-semibold">Ensure all required fields are filled.</span>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Examinee Selection -->
                            <Select id="examinee" label="Examinee" v-model="form.examinee"
                                placeholder="Select an examiner" :message="form.errors.examinee" required>
                                <option v-for="examiner in examineeOptions" :key="examiner" :value="examiner">
                                    {{ examiner }}
                                </option>
                            </Select>

                            <!-- Exam Batch (Read-only) -->
                            <TextInput id="exam_batch" label="Exam Batch" v-model="form.exam_batch"
                                :message="form.errors.exam_batch" readonly disabled />

                            <!-- Exam Schedule -->
                            <TextInput id="exam_schedule" label="Exam Schedule" type="datetime-local"
                                v-model="form.exam_schedule" :message="form.errors.exam_schedule" required />

                            <!-- Exam Location Selection -->
                            <Select id="exam_location" label="Exam Location" v-model="form.exam_location"
                                placeholder="Select exam location" :message="form.errors.exam_location" required>
                                <option v-for="location in locationOptions" :key="location" :value="location">
                                    {{ location }}
                                </option>
                            </Select>

                            <!-- Exam Building Selection -->
                            <Select id="exam_building" label="Exam Building" v-model="form.exam_building"
                                placeholder="Select exam building" :message="form.errors.exam_building"
                                :disabled="!form.exam_location" required>
                                <option v-for="building in buildingOptions" :key="building" :value="building">
                                    {{ building }}
                                </option>
                            </Select>

                            <!-- Exam Room Selection -->
                            <Select id="exam_room" label="Exam Room" v-model="form.exam_room"
                                placeholder="Select exam room" :message="form.errors.exam_room"
                                :disabled="!form.exam_building" required>
                                <option v-for="room in roomOptions" :key="room" :value="room">
                                    {{ room }}
                                </option>
                            </Select>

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
                                <span v-else>Assign Exams</span>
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
