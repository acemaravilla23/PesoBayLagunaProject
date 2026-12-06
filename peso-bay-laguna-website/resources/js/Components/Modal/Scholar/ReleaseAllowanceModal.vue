<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import Select from '@/Components/ui/Select.vue';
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
    allowanceIds: Array,
    allowancesData: Array,
    isBulk: Boolean,
    singleAllowance: Object,
});

const emit = defineEmits(['close', 'success']);

// ============================================================================
// FORM DATA
// ============================================================================
const form = useForm({
    allowance_ids: [],
    allowance_id: null,
    release_by: '',
    release_by_position: '',
});

// ============================================================================
// DROPDOWN OPTIONS
// ============================================================================
const releaseByOptions = [
    'Sir Sonny Evangelista',
    'Ma\'am Antonette Amatorio',
];

// Position mapping based on selected person
const positionMapping = {
    'Sir Sonny Evangelista': 'Assistant Manager',
    'Ma\'am Antonette Amatorio': 'PESO Manager',
};

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const modalTitle = computed(() => {
    if (props.isBulk) {
        return `Release ${props.allowanceIds.length} Allowance(s)`;
    } else {
        return 'Release Allowance';
    }
});

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => props.isOpen, (newValue) => {
    if (newValue) {
        if (props.isBulk) {
            form.allowance_ids = [...props.allowanceIds];
            form.allowance_id = null;
        } else {
            form.allowance_ids = [];
            form.allowance_id = props.singleAllowance?.allowance_id || null;
        }
    }
});

// Auto-set position when release_by changes
watch(() => form.release_by, (newValue) => {
    if (newValue && positionMapping[newValue]) {
        form.release_by_position = positionMapping[newValue];
    } else {
        form.release_by_position = '';
    }
});

// ============================================================================
// FORM METHODS
// ============================================================================
const closeModal = () => {
    form.reset();
    emit('close');
};

const showConfirmationDialog = () => {
    const count = props.isBulk ? props.allowanceIds.length : 1;
    return Swal.fire({
        title: 'Confirm Allowance Release',
        text: `You're about to release ${count} allowance(s). This action cannot be undone.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Release',
        cancelButtonText: 'Cancel'
    });
};

const showSuccessMessage = () => {
    const count = props.isBulk ? props.allowanceIds.length : 1;
    Swal.fire({
        title: 'Allowances Released Successfully!',
        text: `${count} allowance(s) have been released successfully.`,
        icon: 'success',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay'
    });
};

const showErrorMessage = (errors) => {
    const errorMessages = Object.values(errors).flat().join('\n');
    Swal.fire({
        title: 'Release Failed',
        text: errorMessages,
        icon: 'error',
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Okay'
    });
};

const submitForm = async () => {
    const result = await showConfirmationDialog();

    if (result.isConfirmed) {
        const routeName = props.isBulk ? 'scholar_allowance.bulk_release' : 'scholar_allowance.release';

        form.post(route(routeName), {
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
                                        <p class="font-medium text-blue-800">Allowance Release Guidelines</p>
                                        <p class="text-blue-700 mt-1">
                                            Release the allowance to the scholars.
                                            <span class="font-semibold">Ensure all required fields are filled.</span>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Released By Selection -->
                            <Select id="release_by" label="Released By" v-model="form.release_by"
                                placeholder="Select who is releasing" :message="form.errors.release_by" required>
                                <option v-for="person in releaseByOptions" :key="person" :value="person">
                                    {{ person }}
                                </option>
                            </Select>

                            <!-- Position Display (Auto-filled) -->
                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-gray-700">Position</label>
                                <div
                                    class="px-3 py-2 bg-gray-50 border border-gray-300 rounded-md text-sm text-gray-900">
                                    {{ form.release_by_position || 'Select a person above to auto-fill position' }}
                                </div>
                                <input type="hidden" v-model="form.release_by_position" />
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
                                <span v-if="form.processing">Releasing...</span>
                                <span v-else>Release {{ props.isBulk ? 'Allowances' : 'Allowance' }}</span>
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
