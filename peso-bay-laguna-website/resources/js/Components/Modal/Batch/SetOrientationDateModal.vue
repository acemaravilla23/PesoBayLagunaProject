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
    existingOrientationDate: {
        type: Object,
        default: null
    },
    selectedDistrict: {
        type: String,
        default: null
    },
    selectedOrientationDate: {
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
    orientation_schedule: '',
    orientation_location: '',
    orientation_building: '',
    orientation_room: '',
    include_renewals: true,
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const isFormValid = computed(() => {
    return form.value.district !== '' &&
           form.value.orientation_schedule !== '' &&
           form.value.orientation_location !== '';
});

const modalTitle = computed(() => {
    return props.selectedOrientationDate ? 'Update Orientation Date' : 'Set Orientation Date';
});

const submitButtonText = computed(() => {
    return props.selectedOrientationDate ? 'Update Date' : 'Set Date';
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

    const action = props.existingOrientationDate ? 'update' : 'set';

    const result = await Swal.fire({
        title: `${action === 'update' ? 'Update' : 'Set'} Orientation Date?`,
        text: `This will ${action} the orientation date for ${props.spesBatch?.spes_batch}.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: `Yes, ${action === 'update' ? 'Update' : 'Set'}!`
    });

    if (!result.isConfirmed) return;

    processing.value = true;

    try {
        const response = await fetch(route('spes_batch.setOrientationDate'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                spes_batch_id: props.spesBatch.spes_batch_id,
                ...form.value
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
            // Parent page handles refresh via `updated` emit (Inertia SPA-friendly)
        } else {
            await Swal.fire({
                title: data.type === 'info' ? 'Information' : 'Error',
                text: data.message || 'Failed to set orientation date',
                icon: data.type === 'info' ? 'info' : 'error',
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'Okay',
            });
            return;
        }
    } catch (error) {
        Swal.fire({
            title: 'Error',
            text: error.message || 'Failed to set orientation date. Please try again.',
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
        orientation_schedule: '',
        orientation_location: '',
        orientation_building: '',
        orientation_room: '',
        include_renewals: true,
    };
    emit('close');
};

// ============================================================================
// WATCHERS
// ============================================================================
watch(() => props.isOpen, (newValue) => {
    if (newValue && props.spesBatch) {
        nextTick(() => {
            // If selectedOrientationDate is provided (update mode), use it directly
            if (props.selectedOrientationDate && props.selectedDistrict) {
                const orientDate = props.selectedOrientationDate;

                // Format datetime for datetime-local input (YYYY-MM-DDTHH:MM)
                let scheduleDatetime = orientDate.orientation_schedule || '';
                if (scheduleDatetime) {
                    // Convert from YYYY-MM-DD HH:MM:SS to YYYY-MM-DDTHH:MM format
                    scheduleDatetime = scheduleDatetime.replace(' ', 'T').substring(0, 16);
                }

                form.value = {
                    district: props.selectedDistrict,
                    orientation_schedule: scheduleDatetime,
                    orientation_location: orientDate.orientation_location || '',
                    orientation_building: orientDate.orientation_building || '',
                    orientation_room: orientDate.orientation_room || '',
                    include_renewals: true,
                };
                return;
            }

            // Default behavior for setting new orientation date
            const initialDistrict = props.selectedDistrict || 'Local';

            if (props.existingOrientationDate?.[initialDistrict]) {
                const orientDate = props.existingOrientationDate[initialDistrict];

                // Format datetime for datetime-local input (YYYY-MM-DDTHH:MM)
                let scheduleDatetime = orientDate.orientation_schedule || '';
                if (scheduleDatetime) {
                    // Convert from YYYY-MM-DD HH:MM:SS to YYYY-MM-DDTHH:MM format
                    scheduleDatetime = scheduleDatetime.replace(' ', 'T').substring(0, 16);
                }

                form.value = {
                    district: initialDistrict,
                    orientation_schedule: scheduleDatetime,
                    orientation_location: orientDate.orientation_location || '',
                    orientation_building: orientDate.orientation_building || '',
                    orientation_room: orientDate.orientation_room || '',
                    include_renewals: true,
                };
            } else {
                form.value = {
                    district: initialDistrict,
                    orientation_schedule: '',
                    orientation_location: '',
                    orientation_building: '',
                    orientation_room: '',
                    include_renewals: true,
                };
            }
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
                            <div v-if="reopenMode === 'extend'" class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <p class="text-sm text-blue-800">
                                    <strong>Extend Application:</strong> This will extend the application period with the same batch number but new dates. A new record will be created and the previous period will be closed. Renewal dates will also be updated.
                                </p>
                            </div>
                            <div v-else-if="reopenMode === 'nextbatch'" class="bg-green-50 border border-green-200 rounded-lg p-4">
                                <p class="text-sm text-green-800">
                                    <strong>Next Batch:</strong> This will start the next batch with an incremented batch number. A new record will be created and the previous batch will be closed. Renewal dates will also be set.
                                </p>
                            </div>
                            <div v-else class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <p class="text-sm text-blue-800">
                                    <strong>Note:</strong> Setting orientation dates will automatically include both approved applicants and renewal SPES scholars for the selected district.
                                </p>
                            </div>

                            <!-- Orientation Settings -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Orientation Details</h4>

                                <div class="space-y-4">
                                    <!-- District (Read-only) -->
                                    <div>
                                        <label for="district" class="input-label text-xs">
                                            District
                                        </label>
                                        <input v-model="form.district" type="text" id="district" readonly
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-gray-100 !text-gray-700" />
                                    </div>

                                    <!-- Schedule -->
                                    <div>
                                        <label for="schedule" class="input-label text-xs">
                                            Orientation Date & Time <span class="text-red-500">*</span>
                                        </label>
                                        <input v-model="form.orientation_schedule" type="datetime-local" id="schedule" required
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-white" />
                                    </div>

                                    <!-- Location -->
                                    <div>
                                        <label for="location" class="input-label text-xs">
                                            Location <span class="text-red-500">*</span>
                                        </label>
                                        <input v-model="form.orientation_location" type="text" id="location" required
                                            placeholder="e.g., PESO Bay Office"
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-white" />
                                    </div>

                                    <!-- Building -->
                                    <div>
                                        <label for="building" class="input-label text-xs">
                                            Building
                                        </label>
                                        <input v-model="form.orientation_building" type="text" id="building"
                                            placeholder="e.g., Municipal Hall"
                                            class="input-field py-2.5 text-sm rounded-md w-full !bg-white" />
                                    </div>

                                    <!-- Room -->
                                    <div>
                                        <label for="room" class="input-label text-xs">
                                            Room
                                        </label>
                                        <input v-model="form.orientation_room" type="text" id="room"
                                            placeholder="e.g., Conference Room A"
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
                        <span v-if="processing">{{ props.existingOrientationDate ? 'Updating...' : 'Setting...' }}</span>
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
