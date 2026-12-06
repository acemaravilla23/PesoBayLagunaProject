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
    announcement: {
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
           form.status !== '';
});

// ============================================================================
// METHODS
// ============================================================================
const formatDateForInput = (dateString) => {
    if (!dateString) return '';
    // Convert MySQL datetime (YYYY-MM-DD HH:MM:SS) to datetime-local format (YYYY-MM-DDTHH:MM)
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return '';
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${year}-${month}-${day}T${hours}:${minutes}`;
};

const validateDates = () => {
    if (form.publish_date && form.expiry_date) {
        const publishDate = new Date(form.publish_date);
        const expiryDate = new Date(form.expiry_date);

        if (publishDate > expiryDate) {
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

const submitForm = () => {
    // Validate required fields manually
    if (!form.title || form.title.trim() === '') {
        Swal.fire({
            title: 'Missing Required Fields',
            text: 'Please fill in the title field.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
        });
        return;
    }

    if (!form.content || form.content.trim() === '') {
        Swal.fire({
            title: 'Missing Required Fields',
            text: 'Please fill in the content field.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
        });
        return;
    }

    if (!validateDates()) {
        return;
    }

    Swal.fire({
        title: 'Update Announcement?',
        text: 'Are you sure you want to update this announcement?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Update!'
    }).then((result) => {
        if (result.isConfirmed) {
            form.put(route('announcements.update', props.announcement.announcement_id), {
                preserveScroll: true,
                onSuccess: () => {
                Swal.fire({
                    title: 'Success!',
                    text: 'Announcement updated successfully.',
                    icon: 'success',
                    confirmButtonColor: '#2563eb',
                });
                closeModal();
                emit('updated');
                },
                onError: (errors) => {
                let errorMessage = 'Please check the following errors:\n';
                    Object.values(errors).forEach(errorArray => {
                        if (Array.isArray(errorArray)) {
                        errorArray.forEach(error => {
                            errorMessage += `• ${error}\n`;
                        });
                        } else {
                            errorMessage += `• ${errorArray}\n`;
                        }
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
    if (newValue && props.announcement) {
        nextTick(() => {
            // Clear any existing errors first
            form.clearErrors();

            // Store original data for reference
            const originalData = {
                title: props.announcement.title || '',
                content: props.announcement.content || '',
                announcement_type: props.announcement.announcement_type || 'General',
                target_audience: props.announcement.target_audience || 'All',
                spes_batch_id: props.announcement.spes_batch_id || null,
                district: props.announcement.district || 'All',
                priority: props.announcement.priority || 'Normal',
                publish_date: formatDateForInput(props.announcement.publish_date),
                expiry_date: formatDateForInput(props.announcement.expiry_date),
                status: props.announcement.status || 'Published'
            };

            // Populate form with announcement data
            form.title = originalData.title;
            form.content = originalData.content;
            form.announcement_type = originalData.announcement_type;
            form.target_audience = originalData.target_audience;
            form.spes_batch_id = originalData.spes_batch_id;
            form.district = originalData.district;
            form.priority = originalData.priority;
            form.publish_date = originalData.publish_date;
            form.expiry_date = originalData.expiry_date;
            form.status = originalData.status;

            // Store original data for validation
            form.originalData = originalData;
        });
    }
});

// Watch for date changes to validate
watch(() => form.publish_date, () => {
    if (form.publish_date && form.expiry_date) {
        const publishDate = new Date(form.publish_date);
        const expiryDate = new Date(form.expiry_date);

        if (publishDate > expiryDate) {
            Swal.fire({
                title: 'Invalid Date Range',
                text: 'Publish date must be before or equal to expiry date.',
                icon: 'warning',
                confirmButtonColor: '#2563eb',
            });
            form.publish_date = '';
        }
    }
});

watch(() => form.expiry_date, () => {
    if (form.publish_date && form.expiry_date) {
        const publishDate = new Date(form.publish_date);
        const expiryDate = new Date(form.expiry_date);

        if (publishDate > expiryDate) {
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
                        Edit Announcement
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
                                        <label for="edit-title" class="input-label text-xs">
                                            Title <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            id="edit-title"
                                            v-model="form.title"
                                            type="text"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                            placeholder="Enter announcement title"
                                        />
                                        <div v-if="form.errors.title" class="text-red-500 text-xs">
                                            {{ form.errors.title }}
                                        </div>
                                    </div>

                                    <!-- Status is automatically managed - no need to show field -->

                                    <!-- Announcement Type -->
                                    <div>
                                        <label for="edit-announcement_type" class="input-label text-xs">
                                            Type <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="edit-announcement_type"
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
                                        <div v-if="form.errors.announcement_type" class="text-red-500 text-xs">
                                            {{ form.errors.announcement_type }}
                                        </div>
                                    </div>

                                    <!-- Target Audience -->
                                    <div>
                                        <label for="edit-target_audience" class="input-label text-xs">
                                            Target Audience <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="edit-target_audience"
                                            v-model="form.target_audience"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        >
                                            <option value="All">All</option>
                                            <option value="Applicants">Applicants</option>
                                            <option value="SPES">SPES</option>
                                            <option value="Staff">Staff</option>
                                        </select>
                                        <div v-if="form.errors.target_audience" class="text-red-500 text-xs">
                                            {{ form.errors.target_audience }}
                                        </div>
                                    </div>

                                    <!-- District -->
                                    <div>
                                        <label for="edit-district" class="input-label text-xs">
                                            District <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="edit-district"
                                            v-model="form.district"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        >
                                            <option value="All">All</option>
                                            <option value="Local">Local</option>
                                            <option value="Provincial">Provincial</option>
                                        </select>
                                        <div v-if="form.errors.district" class="text-red-500 text-xs">
                                            {{ form.errors.district }}
                                        </div>
                                    </div>

                                    <!-- Priority -->
                                    <div>
                                        <label for="edit-priority" class="input-label text-xs">
                                            Priority <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="edit-priority"
                                            v-model="form.priority"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        >
                                            <option value="Low">Low</option>
                                            <option value="Normal">Normal</option>
                                            <option value="High">High</option>
                                            <option value="Critical">Critical</option>
                                        </select>
                                        <div v-if="form.errors.priority" class="text-red-500 text-xs">
                                            {{ form.errors.priority }}
                                        </div>
                                    </div>

                                    <!-- Publish Date -->
                                    <div>
                                        <label for="edit-publish_date" class="input-label text-xs">
                                            Publish Date <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            id="edit-publish_date"
                                            v-model="form.publish_date"
                                            type="datetime-local"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        />
                                        <div v-if="form.errors.publish_date" class="text-red-500 text-xs">
                                            {{ form.errors.publish_date }}
                                        </div>
                                    </div>

                                    <!-- Expiry Date -->
                                    <div>
                                        <label for="edit-expiry_date" class="input-label text-xs">
                                            Expiry Date
                                        </label>
                                        <input
                                            id="edit-expiry_date"
                                            v-model="form.expiry_date"
                                            type="datetime-local"
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        />
                                        <div v-if="form.errors.expiry_date" class="text-red-500 text-xs">
                                            {{ form.errors.expiry_date }}
                                        </div>
                                    </div>

                                    <!-- Status -->
                                    <div class="md:col-span-2">
                                        <label for="edit-status" class="input-label text-xs">
                                            Status <span class="text-red-500">*</span>
                                        </label>
                                        <select
                                            id="edit-status"
                                            v-model="form.status"
                                            required
                                            class="input-field py-2.5 text-sm rounded-md w-full"
                                        >
                                            <option value="Published">Published</option>
                                            <option value="Unpublished">Unpublished</option>
                                            <option value="Archived">Archived</option>
                                        </select>
                                        <div v-if="form.errors.status" class="text-red-500 text-xs">
                                            {{ form.errors.status }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Content -->
                            <div class="">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Content</h4>

                                <div>
                                    <textarea
                                        id="edit-content"
                                        v-model="form.content"
                                        required
                                        rows="6"
                                        class="input-field py-2.5 text-sm rounded-md w-full"
                                        placeholder="Enter announcement content..."
                                    ></textarea>
                                    <div v-if="form.errors.content" class="text-red-500 text-xs">
                                        {{ form.errors.content }}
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
                        <span v-if="form.processing">Updating...</span>
                        <span v-else>Update Announcement</span>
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
