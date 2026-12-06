<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import { ref, computed, watch, nextTick } from 'vue';
import { Transition } from 'vue';
import { useForm } from '@inertiajs/vue3';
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
    existingRenewalDate: {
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
const form = useForm({
    spes_batch_id: '',
    renewal_date_from: '',
    renewal_date_to: '',
    district: '',
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const isFormValid = computed(() => {
    return form.spes_batch_id !== '' &&
           form.renewal_date_from !== '' &&
           form.renewal_date_to !== '' &&
           form.district !== '';
});

const modalTitle = computed(() => {
    return props.existingRenewalDate ? 'Update Renewal Date' : 'Set Renewal Date';
});

const submitButtonText = computed(() => {
    return props.existingRenewalDate ? 'Update Renewal Date' : 'Set Renewal Date';
});

// ============================================================================
// METHODS
// ============================================================================
const validateDates = () => {
    if (form.renewal_date_from && form.renewal_date_to) {
        const fromDate = new Date(form.renewal_date_from);
        const toDate = new Date(form.renewal_date_to);

        if (fromDate >= toDate) {
            Swal.fire({
                title: 'Invalid Date Range',
                text: 'End date must be after the start date.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
            return false;
        }
    }
    return true;
};

const submitForm = () => {
    if (!isFormValid.value) {
        Swal.fire({
            title: 'Missing Required Fields',
            text: 'Please fill in all required fields.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
        });
        return;
    }

    if (!validateDates()) {
        return;
    }

    const action = props.existingRenewalDate ? 'update' : 'set';

    Swal.fire({
        title: `${action === 'update' ? 'Update' : 'Set'} Renewal Date?`,
        text: `Are you sure you want to ${action} the renewal date for ${props.spesBatch?.spes_batch}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: `Yes, ${action === 'update' ? 'Update' : 'Set'}!`
    }).then((result) => {
        if (result.isConfirmed) {
            form.post(route('spes_batch.setApplicationDates'), {
                onSuccess: () => {
                    Swal.fire({
                        title: 'Success!',
                        text: `Renewal date ${action}d successfully.`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    closeModal();
                    emit('updated');
                },
                onError: (errors) => {
                    let errorMessage = 'Please check the following errors:\n';
                    Object.values(errors).forEach(error => {
                        errorMessage += `• ${error}\n`;
                    });

                    Swal.fire({
                        title: 'Validation Error',
                        text: errorMessage,
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                        confirmButtonText: 'Okay',
                    });
                }
            });
        }
    });
};

const closeModal = () => {
    form.reset();
    emit('close');
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => props.isOpen, (newValue) => {
    if (newValue && props.spesBatch) {
        nextTick(() => {
            form.spes_batch_id = props.spesBatch.spes_batch_id;

            if (props.existingRenewalDate) {
                form.renewal_date_from = props.existingRenewalDate.renewal_date_from;
                form.renewal_date_to = props.existingRenewalDate.renewal_date_to;
                form.district = props.existingRenewalDate.district;
            } else {
                form.renewal_date_from = '';
                form.renewal_date_to = '';
                form.district = '';
            }
        });
    }
});

// Watch for date changes to validate
watch(() => form.renewal_date_from, () => {
    if (form.renewal_date_from && form.renewal_date_to) {
        const fromDate = new Date(form.renewal_date_from);
        const toDate = new Date(form.renewal_date_to);

        if (fromDate >= toDate) {
            form.renewal_date_to = '';
        }
    }
});

watch(() => form.renewal_date_to, () => {
    if (form.renewal_date_from && form.renewal_date_to) {
        const fromDate = new Date(form.renewal_date_from);
        const toDate = new Date(form.renewal_date_to);

        if (fromDate >= toDate) {
            Swal.fire({
                title: 'Invalid Date Range',
                text: 'End date must be after the start date.',
                icon: 'warning',
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'Okay',
            });
            form.renewal_date_to = '';
        }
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
            <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[95vh] overflow-hidden">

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

                            <!-- SPES Batch Info -->
                            <div class="bg-blue-50 rounded-lg p-4">
                                <h4 class="text-lg font-semibold text-blue-900 mb-2">SPES Batch</h4>
                                <p class="text-blue-800 font-medium">{{ props.spesBatch?.spes_batch }}</p>
                                <p class="text-sm text-blue-600">{{ props.spesBatch?.status }}</p>
                            </div>

                            <!-- Renewal Date Settings -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Renewal Period</h4>

                                <div class="space-y-4">
                                    <!-- District Selection -->
                                    <div>
                                        <label for="district" class="input-label text-xs">
                                            District <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="district"
                                            v-model="form.district"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-white"
                                        >
                                            <option value="" disabled>Select District</option>
                                            <option value="Local">Local</option>
                                            <option value="Provincial">Provincial</option>
                                        </select>
                                        <div v-if="form.errors.district" class="mt-1 text-sm text-red-600">
                                            {{ form.errors.district }}
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <!-- Start Date -->
                                        <div>
                                            <label for="renewal_date_from" class="input-label text-xs">
                                                Start Date <span class="text-red-500">*</span>
                                            </label>
                                            <input
                                                id="renewal_date_from"
                                                v-model="form.renewal_date_from"
                                                type="date"
                                                required
                                                class="input-field py-2.5 text-sm rounded-md w-full !bg-white"
                                            />
                                            <div v-if="form.errors.renewal_date_from" class="mt-1 text-sm text-red-600">
                                                {{ form.errors.renewal_date_from }}
                                            </div>
                                        </div>

                                        <!-- End Date -->
                                        <div>
                                            <label for="renewal_date_to" class="input-label text-xs">
                                                End Date <span class="text-red-500">*</span>
                                            </label>
                                            <input
                                                id="renewal_date_to"
                                                v-model="form.renewal_date_to"
                                                type="date"
                                                required
                                                class="input-field py-2.5 text-sm rounded-md w-full !bg-white"
                                            />
                                            <div v-if="form.errors.renewal_date_to" class="mt-1 text-sm text-red-600">
                                                {{ form.errors.renewal_date_to }}
                                            </div>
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
                    <PrimaryButton @click="submitForm" :disabled="form.processing || !isFormValid"
                        class="rounded-lg text-sm font-medium px-5 py-2.5"
                        :class="{ 'opacity-50 cursor-not-allowed': form.processing || !isFormValid }">
                        <span v-if="form.processing">{{ props.existingRenewalDate ? 'Updating...' : 'Setting...' }}</span>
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
