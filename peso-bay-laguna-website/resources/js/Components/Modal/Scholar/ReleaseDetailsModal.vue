<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import ModalFooter from '@/Components/Modal/Components/ModalFooter.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import ScholarHeader from '@/Components/Modal/Components/ScholarHeader.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';

import { computed } from 'vue';
import { Transition } from 'vue';

// ============================================================================
// PROPS & EMITS
// ============================================================================
const props = defineProps({
    isOpen: Boolean,
    allowance: Object,
});

const emit = defineEmits(['close']);

// ============================================================================
// METHODS
// ============================================================================
const closeModal = () => {
    emit('close');
};

const formatDate = (date) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

const getStatusBadgeClass = (status) => {
    switch (status) {
        case 'Released':
            return 'bg-green-100 text-green-800';
        case 'Pending':
            return 'bg-yellow-100 text-yellow-800';
        case 'Not Released':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};
</script>

<template>
    <!-- Background Overlay -->
    <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeModal"></div>
    </Transition>

    <!-- Modal Start -->
    <Transition name="modal">
        <div v-if="isOpen"
            class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-4xl w-full max-h-[90vh] overflow-hidden">

                <!-- Modal header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        Release Details
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>
                <!-- Modal Header End -->

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <div v-if="allowance" class="space-y-6">

                        <!-- Scholar Header -->
                        <ScholarHeader :profile-pic="allowance.profile_pic" :firstname="allowance.firstname"
                            :middle="allowance.middle" :lastname="allowance.lastname" :suffix="allowance.suffix"
                            :spes-id="allowance.spes_id" :type="allowance.type" :avail-no="allowance.avail_no"
                            :avail-type="allowance.avail_type" :status="allowance.status" />
                        <!-- Scholar Header End -->

                        <!-- Allowance Details -->
                        <div class="border border-gray-200 rounded-lg p-4 bg-blue-50">
                            <h4 class="font-semibold text-gray-900 mb-3">Allowance Details</h4>
                            <div class="grid grid-cols-2 gap-3 text-sm">
                                <div><span class="font-medium text-gray-600">Availment: </span>
                                    <span class="text-gray-900">{{ allowance.avail_no }}</span>
                                </div>
                                <div><span class="font-medium text-gray-600">Semester: </span>
                                    <span class="text-gray-900">{{ allowance.semester }}</span>
                                </div>
                                <div class="col-span-2"><span class="font-medium text-gray-600">Status: </span>
                                    <span class="inline-block text-xs font-medium px-2 py-0.5 rounded-md ml-1"
                                        :class="getStatusBadgeClass(allowance.status)">
                                        {{ allowance.status }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Release Information (if released) -->
                        <div v-if="allowance.status === 'Released'"
                            class="border border-gray-200 rounded-lg p-4 bg-green-50">
                            <h4 class="font-semibold text-gray-900 mb-3">Release Information</h4>
                            <div class="space-y-2 text-sm">
                                <div><span class="font-medium text-gray-600">Released By:</span>
                                    <span class="text-gray-900">{{ allowance.release_by || 'N/A' }}</span>
                                </div>
                                <div><span class="font-medium text-gray-600">Position:</span>
                                    <span class="text-gray-900">{{ allowance.release_by_position || 'N/A' }}</span>
                                </div>
                                <div><span class="font-medium text-gray-600">Release Date:</span>
                                    <span class="text-gray-900">{{ formatDate(allowance.release_date) }}</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                <!-- Modal Body End -->

                <!-- Modal Footer -->
                <ModalFooter>
                    <PrimaryButton @click="closeModal" class="rounded-lg text-sm font-medium px-5 py-2.5">
                        Close
                    </PrimaryButton>
                </ModalFooter>
                <!-- Modal Footer End -->

            </div>
        </div>
    </Transition>
    <!-- MODAL END -->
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
