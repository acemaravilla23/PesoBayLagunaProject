<script setup>
import ScholarHeader from '@/Components/Modal/Components/ScholarHeader.vue';
import AccordionButton from '@/Components/Modal/Components/AccordionButton.vue';
import ModalText from '@/Components/Modal/Components/ModalText.vue';
import BoxText from '@/Components/Modal/Components/BoxText.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import ModalFooter from '@/Components/Modal/Components/ModalFooter.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import Img from '@/Components/ui/Img.vue';

import { ref, computed } from 'vue';
import { Transition } from 'vue';

// PROPS
const props = defineProps({
    title: String,
    isOpen: Boolean,
    scholar: Object,
});

// CLOSE MODAL
const emit = defineEmits(['close']);

// OPEN SECTIONS
const openSections = ref({
    personal: true,
    education: false,
    family: false,
    contact: false
});

// TOGGLE ACCORDION
const toggleSection = (section) => {
    openSections.value[section] = !openSections.value[section];
};

// CLOSE MODAL
const closeModal = () => {
    emit('close');
};

// FORMAT DATE
const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleDateString();
};

// GET AVAILMENT STATUS
const getAvailmentStatus = (availmentNumber) => {
    const currentAvail = parseInt(props.scholar?.avail_no || 0);
    const currentStatus = props.scholar?.status || '';

    // If this is an archived scholar (status = 'Archived'), show all availments as Complete
    if (currentStatus === 'Archived') {
        return 'Completed';
    }

    // For active scholars, use the original logic
    if (availmentNumber < currentAvail) {
        return 'Completed';
    } else if (availmentNumber === currentAvail) {
        return currentStatus;
    } else {
        return 'Not Started';
    }
};

// GET STATUS BADGE CLASS
const getStatusBadgeClass = (status) => {
    switch (status) {
        case 'Completed':
        case 'Completed':
            return 'bg-green-100 text-green-800';
        case 'Ongoing':
            return 'bg-blue-100 text-blue-800';
        case 'For Renewal':
            return 'bg-orange-100 text-orange-800';
        case 'Not Started':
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
                        Details
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>
                <!-- Modal Header End -->

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <div v-if="scholar" class="space-y-6">

                        <!-- Scholar Header -->
                        <ScholarHeader :profile-pic="scholar.profile_pic" :firstname="scholar.firstname"
                            :middle="scholar.middle" :lastname="scholar.lastname" :suffix="scholar.suffix"
                            :spes-id="scholar.spes_id" :type="scholar.type" :avail-no="scholar.avail_no"
                            :avail-type="scholar.avail_type" :status="scholar.status" :form="form"
                            :district="scholar.district" />
                        <!-- Scholar Header End -->

                        <!-- Availment Information -->
                        <div class="border border-gray-200 rounded-lg p-5">
                            <div class="flex items-center mb-4">
                                <Img src="/images/icons/availment.png" alt="Availment" class="w-6 h-6 mr-3" />
                                <h3 class="text-lg font-semibold text-gray-900">Availment Progress</h3>
                            </div>

                            <!-- College Availments -->
                            <div v-if="scholar.classification === 'College'" class="space-y-3">
                                <div class="flex items-center justify-between" v-for="availment in [1, 2, 3, 4]"
                                    :key="availment">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-md flex items-center justify-center text-sm font-medium mr-3"
                                            :class="getAvailmentStatus(availment) === 'Completed' || getAvailmentStatus(availment) === 'Completed' ? 'bg-green-100 text-green-800' :
                                                getAvailmentStatus(availment) === 'Ongoing' ? 'bg-blue-100 text-blue-800' :
                                                    getAvailmentStatus(availment) === 'For Renewal' ? 'bg-yellow-100 text-yellow-800' :
                                                        'bg-gray-100 text-gray-600'">
                                            {{ availment }}
                                        </div>
                                        <span class="text-sm font-medium text-gray-900">{{ availment }}{{ availment ===
                                            1 ? 'st' : availment === 2 ? 'nd' : availment === 3 ? 'rd' : 'th' }}
                                            Availment</span>
                                    </div>
                                    <span class="text-xs font-medium px-2 py-1 rounded-md"
                                        :class="getStatusBadgeClass(getAvailmentStatus(availment))">
                                        {{ getAvailmentStatus(availment) }}
                                    </span>
                                </div>
                            </div>

                            <!-- SHS Availments -->
                            <div v-if="scholar.classification === 'SHS'" class="space-y-3">
                                <div class="flex items-center justify-between" v-for="availment in [1, 2]"
                                    :key="availment">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-md flex items-center justify-center text-sm font-medium mr-3"
                                            :class="getAvailmentStatus(availment) === 'Completed' || getAvailmentStatus(availment) === 'Completed' ? 'bg-green-100 text-green-800' :
                                                getAvailmentStatus(availment) === 'Ongoing' ? 'bg-blue-100 text-blue-800' :
                                                    getAvailmentStatus(availment) === 'For Renewal' ? 'bg-yellow-100 text-yellow-800' :
                                                        getAvailmentStatus(availment) === 'Archived' ? 'bg-green-100 text-green-800' :
                                                            'bg-gray-100 text-gray-600'">
                                            {{ availment }}
                                            <span v-if="getAvailmentStatus(availment) === 'Archived'">
                                                Completed
                                            </span>
                                        </div>
                                        <span class="text-sm font-medium text-gray-900">{{ availment }}{{ availment ===
                                            1 ? 'st' : 'nd' }} Availment</span>
                                    </div>
                                    <span class="text-xs font-medium px-2 py-1 rounded-md"
                                        :class="getStatusBadgeClass(getAvailmentStatus(availment))">
                                        {{ getAvailmentStatus(availment) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <!-- Availment Information End -->

                        <!-- Accordion Sections -->

                        <!-- Personal Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <!-- Accordion Button -->
                            <AccordionButton label="Personal Information" :onClick="() => toggleSection('personal')"
                                :openSection="openSections.personal" src="/images/icons/personal.png"
                                alt="Personal Information" />
                            <Transition name="accordion">
                                <div v-show="openSections.personal" class="p-5 border-b border-gray-200">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <ModalText label="Age">
                                            {{ scholar.age }} years old
                                        </ModalText>
                                        <ModalText label="Sex">
                                            {{ scholar.sex }}
                                        </ModalText>
                                        <ModalText label="Civil Status">
                                            {{ scholar.civil_status }}
                                        </ModalText>
                                        <ModalText label="Birthdate" class="mb-4">
                                            {{ formatDate(scholar.birthdate) }}
                                        </ModalText>
                                        <div>
                                            <span
                                                class="text-xs font-medium px-2 py-0.5 rounded-sm inline-block align-middle"
                                                :class="{
                                                    'bg-yellow-100 text-yellow-800': scholar.address_type === 'Present',
                                                    'bg-blue-100 text-blue-800': scholar.address_type === 'Permanent',
                                                    'bg-red-100 text-red-800': !['Permanent', 'Present'].includes(scholar.address_type)
                                                }">
                                                {{ scholar.address_type }} Address
                                            </span>
                                        </div>
                                        <ModalText label="Address" class="md:col-span-2">
                                            {{ scholar.house_no }} Brgy. {{ scholar.barangay
                                            }}, {{
                                                scholar.municipality }}, {{ scholar.province }}
                                        </ModalText>
                                        <ModalText label="Region">
                                            {{ scholar.region }}
                                        </ModalText>
                                        <ModalText label="Postal Code" class="mb-6">
                                            {{ scholar.postal_code }}
                                        </ModalText>
                                        <div class="md:col-span-2 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                            <h3 class="font-bold text-gray-900 mb-3 pb-2 border-b border-gray-200">
                                                Skills</h3>
                                            <div>
                                                <p class="font-medium">{{ scholar.skill || 'None specified' }}</p>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </Transition>

                        </div>
                        <!-- Personal Information End -->

                        <!-- Education Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <AccordionButton label="Education Information" :onClick="() => toggleSection('education')"
                                :openSection="openSections.education" src="/images/icons/education.png"
                                alt="Education Information" />

                            <Transition name="accordion">
                                <div v-show="openSections.education" class="p-5 border-b border-gray-200 space-y-6">
                                    <!-- Elementary -->
                                    <BoxText title="Elementary School">
                                        <ModalText label="School">
                                            {{ scholar.elementary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ scholar.elementary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ scholar.elementary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ scholar.elementary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Secondary -->
                                    <BoxText title="Secondary School">
                                        <ModalText label="School">
                                            {{ scholar.secondary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ scholar.secondary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ scholar.secondary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ scholar.secondary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Tertiary -->
                                    <BoxText title="Tertiary School">
                                        <ModalText label="School">
                                            {{ scholar.tertiary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ scholar.tertiary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ scholar.tertiary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ scholar.tertiary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Technical/Vocational -->
                                    <BoxText title="Technical/Vocational School">
                                        <ModalText label="School">
                                            {{ scholar.techvoc_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ scholar.techvoc_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ scholar.techvoc_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ scholar.techvoc_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                </div>
                            </Transition>
                        </div>
                        <!-- Education Information End -->

                        <!-- Family Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <AccordionButton label="Family Information" :onClick="() => toggleSection('family')"
                                :openSection="openSections.family" src="/images/icons/family.png"
                                alt="Family Information" />
                            <Transition name="accordion">
                                <div v-show="openSections.family" class="p-5 border-b border-gray-200 space-y-6">

                                    <!-- GSIS Information -->
                                    <BoxText title="GSIS
                                            Beneficiary">
                                        <ModalText label="Year Level">
                                            {{ scholar.name || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Relationship">
                                            {{ scholar.relationship || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Mother's Information -->
                                    <BoxText title="Mother's Information">
                                        <ModalText label="Fullname">
                                            {{ scholar.mother_firstname }}
                                            {{ scholar.mother_middle }}
                                            {{ scholar.mother_lastname }}
                                            {{ scholar.mother_suffix ? ', ' + scholar.mother_suffix : '' }}
                                        </ModalText>
                                        <ModalText label="Occupation">
                                            {{ scholar.mother_occupation || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Contact">
                                            {{ scholar.mother_contact || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Father's Information -->
                                    <BoxText title="Father's Information">
                                        <ModalText label="Fullname">
                                            {{ scholar.father_firstname }}
                                            {{ scholar.father_middle }}
                                            {{ scholar.father_lastname }}
                                            {{ scholar.father_suffix ? ', ' + scholar.father_suffix : '' }}
                                        </ModalText>
                                        <ModalText label="Occupation">
                                            {{ scholar.father_occupation || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Contact">
                                            {{ scholar.father_contact || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                </div>
                            </Transition>
                        </div>
                        <!-- Family Information End -->

                        <!-- Contact Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <AccordionButton label="Contact Information" :onClick="() => toggleSection('contact')"
                                :openSection="openSections.contact" src="/images/icons/contact.png"
                                alt="Contact Information" />
                            <Transition name="accordion">
                                <div v-show="openSections.contact" class="p-5">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                        <ModalText label="Phone Number">
                                            <p class="font-medium">{{ scholar.phone || 'N/A' }}</p>
                                            <p class="text-xs text-green-500 mt-1">Status: {{ scholar.phone_status }}
                                            </p>
                                        </ModalText>
                                        <ModalText label="Email Address">
                                            <p class="font-medium">{{ scholar.email || 'N/A' }}</p>
                                            <p class="text-xs text-green-500 mt-1">Status: {{ scholar.email_status }}
                                            </p>
                                        </ModalText>
                                        <ModalText>
                                            <p class="text-sm text-gray-500">{{ scholar.socmed }}</p>
                                            <p class="font-medium">{{ scholar.socmed_name
                                                ||
                                                'N/A' }}</p>
                                            <p class="text-xs text-green-500 mt-1">Status: {{ scholar.socmed_status }}
                                            </p>
                                        </ModalText>

                                    </div>
                                </div>
                            </Transition>

                        </div>
                        <!-- Contact Information End -->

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

.accordion-enter-active,
.accordion-leave-active {
    transition: all 0.5s ease;
    overflow: hidden;
}

.accordion-enter-from,
.accordion-leave-to {
    max-height: 0;
    opacity: 0;
    padding-top: 0;
    padding-bottom: 0;
}

.accordion-enter-to,
.accordion-leave-from {
    max-height: 1000px;
    opacity: 1;
}
</style>
