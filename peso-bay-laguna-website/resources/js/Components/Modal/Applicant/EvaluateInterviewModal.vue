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
});

const emit = defineEmits(['close', 'success']);

// ============================================================================
// FORM DATA
// ============================================================================
const form = useForm({
    applicant_ids: [],
    results: 'Passed',
    score: '',
    out_of: '',
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const isLocalSelectionOnly = computed(() => {
    if (!props.applicantsData || props.applicantsData.length === 0) return false;
    return props.applicantsData.every(a => a.applicant_district === 'Local');
});

const isFormValid = computed(() => {
    // Local selections must use numeric scoring only
    if (isLocalSelectionOnly.value) {
        const score = parseFloat(form.score);
        const outOf = parseFloat(form.out_of);
        return (
            form.score !== '' && form.out_of !== '' &&
            !isNaN(score) && !isNaN(outOf) && outOf > 0 && score >= 0
        );
    }
    // Provincial/mixed can use either numeric or manual pass/fail
    const hasNumeric = form.score !== '' && form.out_of !== '';
    if (hasNumeric) {
        const score = parseFloat(form.score);
        const outOf = parseFloat(form.out_of);
        return !isNaN(score) && !isNaN(outOf) && outOf > 0 && score >= 0;
    }
    return !!form.results;
});

const percentage = computed(() => {
    const score = parseFloat(form.score);
    const outOf = parseFloat(form.out_of);
    if (!isLocalSelectionOnly.value || isNaN(score) || isNaN(outOf) || outOf <= 0) return null;
    return Math.round((score / outOf) * 10000) / 100; // 2 decimals
});

const autoResult = computed(() => {
    if (percentage.value === null) return null;
    return percentage.value >= 75 ? 'Passed' : 'Failed';
});

// ============================================================================
// WATCHERS
// ============================================================================
// Pass/Fail only

// ============================================================================
// FORM METHODS
// ============================================================================
const closeModal = () => {
    form.reset();
    emit('close');
};

const showConfirmationDialog = () => {
    return Swal.fire({
        title: 'Confirm Interview Evaluation',
        text: `You're about to evaluate interview results for ${props.applicantIds.length} applicant(s). This action cannot be undone.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Submit Evaluation',
        cancelButtonText: 'Cancel'
    });
};

const showSuccessMessage = () => {
    Swal.fire({
        title: 'Interviews Evaluated Successfully!',
        text: `${props.applicantIds.length} applicant(s) interview results have been recorded.`,
        icon: 'success',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay'
    });
};

const showErrorMessage = (errors) => {
    const errorMessages = Object.values(errors).flat().join('\n');
    Swal.fire({
        title: 'Evaluation Failed',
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
        // For Local, enforce numeric-only submission and ignore manual result
        if (isLocalSelectionOnly.value) {
            form.results = '';
        } else {
            // Non-local: ensure we don't accidentally send partial numeric fields
            const hasNumeric = form.score !== '' && form.out_of !== '';
            if (!hasNumeric) {
                form.score = '';
                form.out_of = '';
            }
        }
        form.post(route('application_management.bulk.evaluate-interview'), {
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
                        Evaluate Interviews for {{ applicantIds.length }} Applicant(s)
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>

                <!-- Modal Body -->
                <form @submit.prevent="submitForm">
                    <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(95vh-120px)]">
                        <div class="space-y-4">

                            <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                                <div class="text-sm">
                                    <p class="font-medium text-blue-800">Interview Evaluation</p>
                                    <p class="text-blue-700 mt-1">For Local applicants, you may enter a numeric score and total points. Result will be calculated automatically: 75% and above is Pass.</p>
                                </div>
                            </div>

                            <div v-if="isLocalSelectionOnly" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Score</label>
                                    <TextInput type="number" min="0" step="0.01" v-model="form.score" placeholder="e.g., 45" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Out of</label>
                                    <TextInput type="number" min="1" step="0.01" v-model="form.out_of" placeholder="e.g., 60" />
                                </div>
                            </div>

                            <div class="flex items-center gap-4 mt-2" v-if="percentage !== null">
                                <span class="text-sm text-gray-700">Percentage: <span class="font-semibold">{{ percentage }}%</span></span>
                                <span class="text-sm" :class="{
                                    'text-green-700': autoResult === 'Passed',
                                    'text-red-700': autoResult === 'Failed'
                                }">Auto Result: <span class="font-semibold">{{ autoResult }}</span></span>
                            </div>

                            <div class="mt-4" v-if="!isLocalSelectionOnly">
                                <p class="text-sm text-gray-600 mb-2">Select Pass or Fail when evaluating Provincial applicants or when no score is provided.</p>
                                <div class="flex gap-4">
                                    <label class="flex items-center gap-2">
                                        <input type="radio" value="Passed" v-model="form.results" />
                                        <span>Pass</span>
                                    </label>
                                    <label class="flex items-center gap-2">
                                        <input type="radio" value="Failed" v-model="form.results" />
                                        <span>Fail</span>
                                    </label>
                                </div>
                            </div>

                        </div>

                        <!-- Modal Footer -->
                        <div class="flex items-center space-x-2 justify-end mt-6 pt-4 border-t border-gray-200">
                            <SecondaryButton @click="closeModal" type="button"
                                class="rounded-lg text-sm font-medium px-5 py-2.5">
                                Cancel
                            </SecondaryButton>
                            <PrimaryButton @click="submitForm" :disabled="form.processing || !isFormValid"
                                class="rounded-lg text-sm font-medium px-5 py-2.5">
                                <span v-if="form.processing">Submitting...</span>
                                <span v-else>Submit Evaluation</span>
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
