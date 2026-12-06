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
    }
});

// ============================================================================
// EMITS
// ============================================================================
const emit = defineEmits(['close', 'created']);

// ============================================================================
// FORM MANAGEMENT
// ============================================================================
const form = useForm({
    title: '',
    content: '',
    announcement_type: 'General',
    target_audience: 'All',
    spes_batch_id: null,
    district: 'All',
    priority: 'Normal',
    publish_date: '',
    expiry_date: '',
    status: 'Published',
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const isFormValid = computed(() => {
    return form.title.trim() !== '' &&
           form.content.trim() !== '' &&
           form.announcement_type !== '' &&
           form.target_audience !== '' &&
           form.district !== '' &&
           form.priority !== '' &&
           form.publish_date !== '';
});

// ============================================================================
// METHODS
// ============================================================================
const validateDates = () => {
    if (form.expiry_date && form.publish_date) {
        const publishDate = new Date(form.publish_date);
        const expiryDate = new Date(form.expiry_date);

        if (expiryDate < publishDate) {
            Swal.fire({
                title: 'Invalid Date Range',
                text: 'Expiry date must be after or equal to publish date.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
            return false;
        }
    }
    return true;
};

// Watch for date changes to validate
watch(() => form.publish_date, () => {
    if (form.publish_date && form.expiry_date) {
        const publishDate = new Date(form.publish_date);
        const expiryDate = new Date(form.expiry_date);

        if (expiryDate < publishDate) {
            form.expiry_date = '';
        }
    }
});

watch(() => form.expiry_date, () => {
    if (form.publish_date && form.expiry_date) {
        const publishDate = new Date(form.publish_date);
        const expiryDate = new Date(form.expiry_date);

        if (expiryDate < publishDate) {
            Swal.fire({
                title: 'Invalid Date Range',
                text: 'Expiry date must be after or equal to publish date.',
                icon: 'warning',
                confirmButtonColor: '#2563eb',
            });
            form.expiry_date = '';
        }
    }
});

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

    Swal.fire({
        title: 'Create Announcement?',
        text: 'Are you sure you want to create this announcement?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Create!'
    }).then((result) => {
        if (result.isConfirmed) {
            form.post(route('announcements.store'), {
                onSuccess: () => {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Announcement created successfully.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                    });
                    closeModal();
                    emit('created');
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
    if (newValue) {
        nextTick(() => {
            // Reset form when modal opens
            form.reset();
            form.announcement_type = 'General';
            form.target_audience = 'All';
            form.district = 'All';
            form.priority = 'Normal';
            form.status = 'Published';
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
            <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[95vh] overflow-hidden">

                <!-- Modal header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        Create New Announcement
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>
                <!-- Modal Header End -->

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(90vh-120px)]">
                    <form @submit.prevent="submitForm">
                        <div class="space-y-6">

                            <!-- Basic Information -->
                            <div class="">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h4>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <!-- Title -->
                                    <div class="md:col-span-2">
                                        <label for="create-title" class="input-label text-xs">
                                            Title <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            id="create-title"
                                            v-model="form.title"
                                            type="text"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                            placeholder="Enter announcement title"
                                        />
                                        <small v-if="form.errors.title" class="text-red-500 text-xs">
                                            {{ form.errors.title }}
                                        </small>
                                    </div>

                                    <!-- Announcement Type -->
                                    <div>
                                        <label for="create-announcement_type" class="input-label text-xs">
                                            Type <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="create-announcement_type"
                                            v-model="form.announcement_type"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        >
                                            <option value="General">General</option>
                                            <option value="Urgent">Urgent</option>
                                            <option value="Event">Event</option>
                                            <option value="Application">Application</option>
                                            <option value="Orientation">Orientation</option>
                                            <option value="Deployment">Deployment</option>
                                            <option value="Payroll">Payroll</option>
                                        </select>
                                        <small v-if="form.errors.announcement_type" class="text-red-500 text-xs">
                                            {{ form.errors.announcement_type }}
                                        </small>
                                    </div>

                                    <!-- Priority -->
                                    <div>
                                        <label for="create-priority" class="input-label text-xs">
                                            Priority <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="create-priority"
                                            v-model="form.priority"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        >
                                            <option value="Low">Low</option>
                                            <option value="Normal">Normal</option>
                                            <option value="High">High</option>
                                            <option value="Critical">Critical</option>
                                        </select>
                                        <small v-if="form.errors.priority" class="text-red-500 text-xs">
                                            {{ form.errors.priority }}
                                        </small>
                                    </div>

                                    <!-- Target Audience -->
                                    <div>
                                        <label for="create-target_audience" class="input-label text-xs">
                                            Target Audience <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="create-target_audience"
                                            v-model="form.target_audience"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        >
                                            <option value="All">All</option>
                                            <option value="Applicants">Applicants</option>
                                            <option value="SPES">SPES</option>
                                            <option value="Staff">Staff</option>
                                        </select>
                                        <small v-if="form.errors.target_audience" class="text-red-500 text-xs">
                                            {{ form.errors.target_audience }}
                                        </small>
                                    </div>

                                    <!-- District -->
                                    <div>
                                        <label for="create-district" class="input-label text-xs">
                                            District <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="create-district"
                                            v-model="form.district"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        >
                                            <option value="All">All</option>
                                            <option value="Local">Local</option>
                                            <option value="Provincial">Provincial</option>
                                        </select>
                                        <small v-if="form.errors.district" class="text-red-500 text-xs">
                                            {{ form.errors.district }}
                                        </small>
                                    </div>

                                    <!-- Publish Date -->
                                    <div>
                                        <label for="create-publish_date" class="input-label text-xs">
                                            Publish Date <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            id="create-publish_date"
                                            v-model="form.publish_date"
                                            type="date"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        />
                                        <small v-if="form.errors.publish_date" class="text-red-500 text-xs">
                                            {{ form.errors.publish_date }}
                                        </small>
                                    </div>

                                    <!-- Expiry Date -->
                                    <div>
                                        <label for="create-expiry_date" class="input-label text-xs">
                                            Expiry Date
                                        </label>
                                        <input
                                            id="create-expiry_date"
                                            v-model="form.expiry_date"
                                            type="date"
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        />
                                        <small v-if="form.errors.expiry_date" class="text-red-500 text-xs">
                                            {{ form.errors.expiry_date }}
                                        </small>
                                    </div>

                                    <!-- Status Selection -->
                                    <div class="md:col-span-2">
                                        <label for="create-status" class="block text-sm font-medium text-gray-700 mb-1">
                                            Status
                                        </label>
                                        <select
                                            id="create-status"
                                            v-model="form.status"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                        >
                                            <option value="Published">Published</option>
                                            <option value="Unpublished">Unpublished</option>
                                            <option value="Archived">Archived</option>
                                        </select>
                                        <small class="text-gray-500 text-xs">
                                            Published announcements are visible to users
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- Content -->
                            <div class="pt-4">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Content</h4>

                                <div>
                                    <textarea
                                        id="create-content"
                                        v-model="form.content"
                                        required
                                        rows="6"
                                        class="input-field py-2.5 text-sm rounded-md w-full"
                                        placeholder="Enter announcement content..."
                                    ></textarea>
                                    <small v-if="form.errors.content" class="text-red-500 text-xs">
                                        {{ form.errors.content }}
                                    </small>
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
                        <span v-if="form.processing">Creating...</span>
                        <span v-else>Create Announcement</span>
                    </PrimaryButton>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from, .fade-leave-to {
    opacity: 0;
}

.modal-enter-active, .modal-leave-active {
    transition: all 0.3s ease;
}

.modal-enter-from, .modal-leave-to {
    opacity: 0;
    transform: scale(0.9);
}
</style>
