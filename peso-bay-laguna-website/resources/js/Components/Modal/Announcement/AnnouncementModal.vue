<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import { computed } from 'vue';
import { Transition } from 'vue';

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
const emit = defineEmits(['close']);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const formattedCreatedAt = computed(() => {
    if (!props.announcement?.created_at) return 'N/A';
    return new Date(props.announcement.created_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
});

const formattedUpdatedAt = computed(() => {
    if (!props.announcement?.updated_at) return 'N/A';
    return new Date(props.announcement.updated_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
});

const formattedDueDateFrom = computed(() => {
    if (!props.announcement?.due_date_from) return 'No start date';
    return new Date(props.announcement.due_date_from).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
});

const formattedDueDateTo = computed(() => {
    if (!props.announcement?.due_date_to) return 'No end date';
    return new Date(props.announcement.due_date_to).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
});

const isCurrent = computed(() => {
    if (!props.announcement) return false;

    const now = new Date().toDateString();
    const from = props.announcement.due_date_from ? new Date(props.announcement.due_date_from).toDateString() : null;
    const to = props.announcement.due_date_to ? new Date(props.announcement.due_date_to).toDateString() : null;

    if (from && to) {
        return now >= from && now <= to;
    } else if (from) {
        return now >= from;
    } else if (to) {
        return now <= to;
    }

    return true; // If no dates set, consider it current
});

const statusColor = computed(() => {
    if (!props.announcement) return 'bg-gray-100 text-gray-800';

    switch (props.announcement.status) {
        case 'Active':
            return 'bg-green-100 text-green-800';
        case 'Inactive':
            return 'bg-red-100 text-red-800';
        case 'Archived':
            return 'bg-gray-100 text-gray-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
});

</script>

<template>
    <!-- Background Overlay -->
    <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="emit('close')"></div>
    </Transition>

    <!-- Modal -->
    <Transition name="modal">
        <div v-if="isOpen"
            class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[95vh] overflow-hidden">

                <!-- Modal Header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        Announcement Details
                    </h3>
                    <CloseButton @click="emit('close')"></CloseButton>
                </ModalHeader>

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(90vh-120px)]">

                    <!-- Content -->
                    <div v-if="announcement" class="space-y-6">
                        <!-- Title and Status -->
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <h2 class="text-2xl font-bold text-gray-900 mb-2">
                                    {{ announcement.title }}
                                </h2>
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="statusColor">
                                        {{ announcement.status }}
                                    </span>
                                    <span v-if="announcement.status === 'Active'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="isCurrent ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800'">
                                        {{ isCurrent ? 'Current' : 'Scheduled' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Image -->
                        <div v-if="announcement.picture" class="flex justify-center">
                            <img :src="announcement.picture_url" :alt="announcement.title" class="max-w-full h-auto max-h-96 rounded-lg shadow-md" />
                        </div>

                        <!-- Description -->
                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-2">Description</h4>
                            <div class="prose max-w-none">
                                <p class="text-gray-700 whitespace-pre-wrap">{{ announcement.description }}</p>
                            </div>
                        </div>

                        <!-- Date Information -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-900 mb-2">Date Range</h4>
                            <div class="space-y-1 text-sm text-gray-600">
                                <div>
                                    <span class="font-medium">Start:</span> {{ formattedDueDateFrom }}
                                </div>
                                <div>
                                    <span class="font-medium">End:</span> {{ formattedDueDateTo }}
                                </div>
                            </div>
                        </div>


                        <!-- Additional Information -->
                        <div class="bg-blue-50 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-blue-900 mb-2">Notice!</h4>
                            <div class="text-sm text-blue-800">
                                <p v-if="announcement.status === 'Active' && isCurrent">
                                    This announcement is currently active and visible to users.
                                </p>
                                <p v-else-if="announcement.status === 'Active' && !isCurrent">
                                    This announcement is scheduled to be active but is not yet within its date range.
                                </p>
                                <p v-else-if="announcement.status === 'Inactive'">
                                    This announcement is inactive and not visible to users.
                                </p>
                                <p v-else-if="announcement.status === 'Archived'">
                                    This announcement has been archived and is not visible to users.
                                </p>
                                <p v-else>
                                    This announcement status is unknown.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Loading State -->
                    <div v-else class="flex items-center justify-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center space-x-2 justify-end p-4 border-t border-gray-200">
                    <button @click="emit('close')"
                        class="button-primary rounded-lg text-sm font-medium px-5 py-2.5">
                        Close
                    </button>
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
