<script setup>
import ScholarHeader from '@/Components/Modal/Components/ScholarHeader.vue';
import ModalText from '@/Components/Modal/Components/ModalText.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import ModalFooter from '@/Components/Modal/Components/ModalFooter.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import Img from '@/Components/ui/Img.vue';

import { ref } from 'vue';
import { Transition } from 'vue';

// PROPS
const props = defineProps({
    title: String,
    isOpen: Boolean,
    deployment: Object,
});

// CLOSE MODAL
const emit = defineEmits(['close']);

// No accordion sections needed - display everything in one layout

// CLOSE MODAL
const closeModal = () => {
    emit('close');
};

// FORMAT DATE
const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleDateString();
};

// GET STATUS BADGE CLASS
const getStatusBadgeClass = (status) => {
    switch (status) {
        case 'Deployed':
            return 'bg-blue-100 text-blue-800';
        case 'Completed':
            return 'bg-green-100 text-green-800';
        case 'Terminated':
            return 'bg-red-100 text-red-800';
        case 'Undeployed':
            return 'bg-gray-100 text-gray-600';
        default:
            return 'bg-gray-100 text-gray-600';
    }
};

</script>

<template>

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
                        Deployment Details
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>
                <!-- Modal Header End -->

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <div v-if="deployment" class="space-y-6">

                        <!-- Deployment Header -->
                        <ScholarHeader
                            :profile-pic="deployment.profile_pic"
                            :firstname="deployment.firstname"
                            :middle="deployment.middle"
                            :lastname="deployment.lastname"
                            :suffix="deployment.suffix"
                            :spes-id="deployment.spes_id_no"
                            :avail-no="deployment.availment_label"
                            :avail-type="deployment.classification"
                            :status="deployment.deployment_status"
                            :district="deployment.district" />

                        <!-- Deployment Information - Single Section -->
                        <div class="border border-gray-200 rounded-lg p-5">
                            <div class="flex items-center mb-4">
                                <h3 class="text-lg font-semibold text-gray-900">Deployment Information</h3>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Deployment Details -->
                                <!-- Organization Details -->
                                <ModalText label="Organization Name" class="md:col-span-2 mt-2">
                                    {{ deployment.org_name || 'N/A' }}
                                </ModalText>
                                <ModalText label="Organization Type">
                                    {{ deployment.org_type || 'N/A' }}
                                </ModalText>
                                <ModalText label="Organization Address" class="">
                                    {{ deployment.org_address || 'N/A' }}
                                </ModalText>

                                <!-- Supervisor Details -->
                                <ModalText label="Supervisor Name">
                                    {{ deployment.supervisor_name || 'N/A' }}
                                </ModalText>
                                <ModalText label="Supervisor Contact">
                                    {{ deployment.supervisor_contact || 'N/A' }}
                                </ModalText>

                                <ModalText label="Position Title">
                                    {{ deployment.position_title || 'N/A' }}
                                </ModalText>
                                <ModalText label="Department">
                                    {{ deployment.department || 'N/A' }}
                                </ModalText>
                                <ModalText label="Start Date">
                                    {{ formatDate(deployment.start_date) }}
                                </ModalText>
                                <ModalText label="End Date">
                                    {{ formatDate(deployment.end_date) }}
                                </ModalText>
                                <ModalText label="Work Schedule">
                                    {{ deployment.work_schedule || 'N/A' }}
                                </ModalText>



                            </div>
                        </div>

                    </div>
                </div>
                <!-- Modal Body -->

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
