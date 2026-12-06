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

import { ref } from 'vue';
import { Transition } from 'vue';

// PROPS
const props = defineProps({
    title: String,
    isOpen: Boolean,
    spes: Object,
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
    const availmentMap = {
        1: '1st Availment',
        2: '2nd Availment',
        3: '3rd Availment',
        4: '4th Availment'
    };

    const currentAvailNo = props.spes?.avail_no || '1st Availment';
    const currentAvailNumber = parseInt(currentAvailNo.match(/\d+/)?.[0] || '1');
    const currentStatus = props.spes?.status || '';

    // If this is an archived SPES (status = 'Archived'), show all availments as Complete
    if (currentStatus === 'Archived') {
        return availmentNumber <= currentAvailNumber ? 'Completed' : 'Not Started';
    }

    // For active SPES, use the original logic
    if (availmentNumber < currentAvailNumber) {
        return 'Completed';
    } else if (availmentNumber === currentAvailNumber) {
        return currentStatus;
    } else {
        return 'Not Started';
    }
};

// GET STATUS BADGE CLASS
const getStatusBadgeClass = (status) => {
    switch (status) {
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
                        SPES Details
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>
                <!-- Modal Header End -->

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <div v-if="spes" class="space-y-6">

                        <!-- SPES Header -->
                        <ScholarHeader :profile-pic="spes.profile_pic" :firstname="spes.firstname"
                            :middle="spes.middle" :lastname="spes.lastname" :suffix="spes.suffix"
                            :spes-id="spes.spes_id_no" :avail-no="spes.avail_no"
                            :avail-type="spes.avail_type" :status="spes.status"
                            :district="spes.district" />
                        <!-- SPES Header End -->

                        <!-- Availment Information -->
                        <div class="border border-gray-200 rounded-lg p-5">
                            <div class="flex items-center mb-4">
                                <Img src="/images/icons/availment.png" alt="Availment" class="w-6 h-6 mr-3" />
                                <h3 class="text-lg font-semibold text-gray-900">Availment Progress</h3>
                            </div>

                            <!-- All Availments (Both SHS and College can have 1-4) -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between" v-for="availment in [1, 2, 3, 4]"
                                    :key="availment">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-md flex items-center justify-center text-sm font-medium mr-3"
                                            :class="getAvailmentStatus(availment) === 'Completed' ? 'bg-green-100 text-green-800' :
                                                getAvailmentStatus(availment) === 'Ongoing' ? 'bg-blue-100 text-blue-800' :
                                                    getAvailmentStatus(availment) === 'For Renewal' ? 'bg-yellow-100 text-yellow-800' :
                                                        'bg-gray-100 text-gray-600'">
                                            {{ availment }}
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
                                            {{ spes.age }} years old
                                        </ModalText>
                                        <ModalText label="Sex">
                                            {{ spes.sex }}
                                        </ModalText>
                                        <ModalText label="Civil Status">
                                            {{ spes.civil_status }}
                                        </ModalText>
                                        <ModalText label="Birthdate">
                                            {{ formatDate(spes.birthdate) }}
                                        </ModalText>
                                        <ModalText label="Birthplace">
                                            {{ spes.birthplace || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Citizenship">
                                            {{ spes.citizenship || 'N/A' }}
                                        </ModalText>
                                        <div>
                                            <span
                                                class="text-xs font-medium px-2 py-0.5 rounded-sm inline-block align-middle"
                                                :class="{
                                                    'bg-yellow-100 text-yellow-800': spes.address_type === 'Present',
                                                    'bg-blue-100 text-blue-800': spes.address_type === 'Permanent',
                                                    'bg-red-100 text-red-800': !['Permanent', 'Present'].includes(spes.address_type)
                                                }">
                                                {{ spes.address_type }} Address
                                            </span>
                                        </div>
                                        <ModalText label="Address" class="md:col-span-2">
                                            {{ spes.house_no }} Brgy. {{ spes.barangay }}, {{
                                                spes.municipality }}, {{ spes.province }}
                                        </ModalText>
                                        <ModalText label="Region">
                                            {{ spes.region }}
                                        </ModalText>
                                        <ModalText label="Postal Code" class="mb-6">
                                            {{ spes.postal_code }}
                                        </ModalText>
                                        <div class="md:col-span-2 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                            <h3 class="font-bold text-gray-900 mb-3 pb-2 border-b border-gray-200">
                                                Skills</h3>
                                            <div>
                                                <p class="font-medium">{{ spes.skill || 'None specified' }}</p>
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
                                            {{ spes.elementary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ spes.elementary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ spes.elementary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ spes.elementary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Secondary -->
                                    <BoxText title="Secondary School">
                                        <ModalText label="School">
                                            {{ spes.secondary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ spes.secondary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ spes.secondary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ spes.secondary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Tertiary -->
                                    <BoxText title="Tertiary School">
                                        <ModalText label="School">
                                            {{ spes.tertiary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ spes.tertiary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ spes.tertiary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ spes.tertiary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Technical/Vocational -->
                                    <BoxText title="Technical/Vocational School">
                                        <ModalText label="School">
                                            {{ spes.techvoc_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ spes.techvoc_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ spes.techvoc_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ spes.techvoc_date_attended || 'N/A' }}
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
                                    <BoxText title="GSIS Beneficiary">
                                        <ModalText label="Fullname">
                                            {{ spes.gsis_firstname }}
                                            {{ spes.gsis_middle }}
                                            {{ spes.gsis_lastname }}
                                            {{ spes.gsis_suffix ? ', ' + spes.gsis_suffix : '' }}
                                        </ModalText>
                                        <ModalText label="Relationship">
                                            {{ spes.gsis_relationship || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Beneficiary Status">
                                            {{ spes.beneficiary_status || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Mother's Information -->
                                    <BoxText title="Mother's Information">
                                        <ModalText label="Fullname">
                                            {{ spes.mother_firstname }}
                                            {{ spes.mother_middle }}
                                            {{ spes.mother_lastname }}
                                            {{ spes.mother_suffix ? ', ' + spes.mother_suffix : '' }}
                                        </ModalText>
                                        <ModalText label="Occupation">
                                            {{ spes.mother_occupation || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Contact">
                                            {{ spes.mother_contact || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Father's Information -->
                                    <BoxText title="Father's Information">
                                        <ModalText label="Fullname">
                                            {{ spes.father_firstname }}
                                            {{ spes.father_middle }}
                                            {{ spes.father_lastname }}
                                            {{ spes.father_suffix ? ', ' + spes.father_suffix : '' }}
                                        </ModalText>
                                        <ModalText label="Occupation">
                                            {{ spes.father_occupation || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Contact">
                                            {{ spes.father_contact || 'N/A' }}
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
                                            <p class="font-medium">{{ spes.phone || 'N/A' }}</p>
                                        </ModalText>
                                        <ModalText label="Email Address">
                                            <p class="font-medium">{{ spes.email || 'N/A' }}</p>
                                            <p v-if="spes.email_status" class="text-xs text-green-500 mt-1">Status: {{ spes.email_status }}</p>
                                        </ModalText>
                                        <ModalText>
                                            <p class="text-sm text-gray-500">{{ spes.socmed }}</p>
                                            <p class="font-medium">{{ spes.socmed_name || 'N/A' }}</p>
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

