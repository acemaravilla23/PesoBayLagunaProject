<script setup>
import ModalText from '@/Components/Modal/Components/ModalText.vue';
import BoxText from '@/Components/Modal/Components/BoxText.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import ModalFooter from '@/Components/Modal/Components/ModalFooter.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import ScholarHeader from '@/Components/Modal/Components/ScholarHeader.vue';
import Img from '@/Components/ui/Img.vue';
import { ref } from 'vue';
import { Transition } from 'vue';

// PROPS
const props = defineProps({
    title: String,
    isOpen: Boolean,
    applicant: Object,
});

// CLOSE MODAL
const emit = defineEmits(['close']);

// OPEN SECTIONS
const openSections = ref({
    personal: true,
    education: false,
    family: false,
    contact: false,
    exam: false,
    interview: false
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

// FORMAT DATE TIME
const formatDateTime = (dateString) => {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleString();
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
                        Applicant Details
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>
                <!-- Modal Header End -->

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <div v-if="applicant" class="space-y-6">

                        <!-- Applicant Header -->
                        <ScholarHeader :profile-pic="applicant.profile_pic" :firstname="applicant.firstname"
                            :middle="applicant.middle" :lastname="applicant.lastname" :suffix="applicant.suffix"
                            :type="applicant.type" :batch="applicant.batch" :avail-type="applicant.classification"
                            :status="applicant.status" :district="applicant.district" />
                        <!-- Applicant Header End -->

                        <!-- Accordion Sections -->

                        <!-- Personal Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <h2>
                                <button @click="toggleSection('personal')" type="button"
                                    class="flex items-center justify-between w-full p-5 font-medium text-left text-gray-900 bg-gray-100 border-b border-gray-200 focus:outline-none">
                                    <span class="flex items-center">
                                        <Img src="/images/icons/personal.png" alt="Personal Information"
                                            class="w-5 h-5 mr-2" />
                                        Personal Information
                                    </span>
                                    <svg class="w-3 h-3 transition-transform duration-200"
                                        :class="{ 'rotate-180': !openSections.personal }" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M9 5 5 1 1 5" />
                                    </svg>
                                </button>
                            </h2>
                            <Transition name="accordion" @enter="startAccordionTransition"
                                @after-enter="endAccordionTransition" @before-leave="startAccordionTransition"
                                @after-leave="endAccordionTransition">
                                <div v-show="openSections.personal" class="p-5 border-b border-gray-200">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <ModalText label="Age">
                                            {{ applicant.age }} years old
                                        </ModalText>
                                        <ModalText label="Sex">
                                            {{ applicant.sex }}
                                        </ModalText>
                                        <ModalText label="Civil Status">
                                            {{ applicant.civil_status }}
                                        </ModalText>
                                        <ModalText label="Birthdate">
                                            {{ formatDate(applicant.birthdate) }}
                                        </ModalText>
                                        <ModalText label="Birthplace">
                                            {{ applicant.birthplace || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Citizenship">
                                            {{ applicant.citizenship || 'N/A' }}
                                        </ModalText>
                                        <div>
                                            <span
                                                class="text-xs font-medium px-2 py-0.5 rounded-sm inline-block align-middle"
                                                :class="{
                                                    'bg-yellow-100 text-yellow-800': applicant.address_type === 'Present',
                                                    'bg-blue-100 text-blue-800': applicant.address_type === 'Permanent',
                                                    'bg-red-100 text-red-800': !['Permanent', 'Present'].includes(applicant.address_type)
                                                }">
                                                {{ applicant.address_type }} Address
                                            </span>
                                        </div>
                                        <ModalText label="Address" class="md:col-span-2">
                                            {{ applicant.house_no }} Brgy. {{ applicant.barangay
                                            }}, {{
                                                applicant.municipality }}, {{ applicant.province }}
                                        </ModalText>
                                        <!--
                                        <div class="md:col-span-2 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                            <h3 class="font-bold text-gray-900 mb-3 pb-2 border-b border-gray-200">
                                                Skills</h3>
                                            <div>
                                                <p class="font-medium">{{ applicant.skill || 'None specified' }}</p>
                                            </div>
                                        </div> -->

                                    </div>
                                </div>
                            </Transition>

                        </div>
                        <!-- Personal Information End -->

                        <!-- Education Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <h2>
                                <button @click="toggleSection('education')" type="button"
                                    class="flex items-center justify-between w-full p-5 font-medium text-left text-gray-900 bg-gray-100 border-b border-gray-200 focus:outline-none">
                                    <span class="flex items-center">
                                        <Img src="/images/icons/education.png" alt="Education Information"
                                            class="w-5 h-5 mr-2" />
                                        Education Information
                                    </span>
                                    <svg class="w-3 h-3 transition-transform duration-200"
                                        :class="{ 'rotate-180': !openSections.education }" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M9 5 5 1 1 5" />
                                    </svg>
                                </button>
                            </h2>
                            <Transition name="accordion" @enter="startAccordionTransition"
                                @after-enter="endAccordionTransition" @before-leave="startAccordionTransition"
                                @after-leave="endAccordionTransition">
                                <div v-show="openSections.education" class="p-5 border-b border-gray-200 space-y-6">
                                    <!-- Elementary -->
                                    <BoxText title="Elementary School">
                                        <ModalText label="School">
                                            {{ applicant.elementary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ applicant.elementary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ applicant.elementary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ applicant.elementary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Secondary -->
                                    <BoxText title="Secondary School">
                                        <ModalText label="School">
                                            {{ applicant.secondary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ applicant.secondary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ applicant.secondary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ applicant.secondary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Tertiary -->
                                    <BoxText title="Tertiary School">
                                        <ModalText label="School">
                                            {{ applicant.tertiary_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ applicant.tertiary_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ applicant.tertiary_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ applicant.tertiary_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Technical/Vocational -->
                                    <BoxText title="Technical/Vocational School">
                                        <ModalText label="School">
                                            {{ applicant.techvoc_school || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Degree">
                                            {{ applicant.techvoc_degree || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Year Level">
                                            {{ applicant.techvoc_year_lvl || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Date Attended">
                                            {{ applicant.techvoc_date_attended || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                </div>
                            </Transition>
                        </div>
                        <!-- Education Information End -->

                        <!-- Family Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <h2>
                                <button @click="toggleSection('family')" type="button"
                                    class="flex items-center justify-between w-full p-5 font-medium text-left text-gray-900 bg-gray-100 border-b border-gray-200 focus:outline-none">
                                    <span class="flex items-center">
                                        <Img src="/images/icons/family.png" alt="Family Information"
                                            class="w-5 h-5 mr-2" />
                                        Family Information
                                    </span>
                                    <svg class="w-3 h-3 transition-transform duration-200"
                                        :class="{ 'rotate-180': !openSections.family }" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M9 5 5 1 1 5" />
                                    </svg>
                                </button>
                            </h2>
                            <Transition name="accordion" @enter="startAccordionTransition"
                                @after-enter="endAccordionTransition" @before-leave="startAccordionTransition"
                                @after-leave="endAccordionTransition">
                                <div v-show="openSections.family" class="p-5 border-b border-gray-200 space-y-6">

                                    <!-- GSIS Information -->
                                    <BoxText title="GSIS Beneficiary">
                                        <ModalText label="Name">
                                            {{ applicant.gsis_firstname }}
                                            {{ applicant.gsis_middle }}
                                            {{ applicant.gsis_lastname }}
                                            {{ applicant.gsis_suffix ? ', ' + applicant.gsis_suffix : '' }}
                                        </ModalText>
                                        <ModalText label="Relationship">
                                            {{ applicant.gsis_relationship || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Mother's Information -->
                                    <BoxText title="Mother's Information">
                                        <ModalText label="Name">
                                            {{ applicant.mother_firstname }}
                                            {{ applicant.mother_middle }}
                                            {{ applicant.mother_lastname }}
                                            {{ applicant.mother_suffix ? ', ' + applicant.mother_suffix : '' }}
                                        </ModalText>
                                        <ModalText label="Occupation">
                                            {{ applicant.mother_occupation || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Contact">
                                            {{ applicant.mother_contact || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                    <!-- Father's Information -->
                                    <BoxText title="Father's Information">
                                        <ModalText label="Name">
                                            {{ applicant.father_firstname }}
                                            {{ applicant.father_middle }}
                                            {{ applicant.father_lastname }}
                                            {{ applicant.father_suffix ? ', ' + applicant.father_suffix : '' }}
                                        </ModalText>
                                        <ModalText label="Occupation">
                                            {{ applicant.father_occupation || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Contact">
                                            {{ applicant.father_contact || 'N/A' }}
                                        </ModalText>
                                    </BoxText>

                                </div>
                            </Transition>
                        </div>
                        <!-- Family Information End -->

                        <!-- Contact Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <h2>
                                <button @click="toggleSection('contact')" type="button"
                                    class="flex items-center justify-between w-full p-5 font-medium text-left text-gray-900 bg-gray-100 border-b border-gray-200 focus:outline-none">
                                    <span class="flex items-center">
                                        <Img src="/images/icons/contact.png" alt="Contact Information"
                                            class="w-5 h-5 mr-2" />
                                        Contact Information
                                    </span>
                                    <svg class="w-3 h-3 transition-transform duration-200"
                                        :class="{ 'rotate-180': !openSections.contact }" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M9 5 5 1 1 5" />
                                    </svg>
                                </button>
                            </h2>
                            <Transition name="accordion" @enter="startAccordionTransition"
                                @after-enter="endAccordionTransition" @before-leave="startAccordionTransition"
                                @after-leave="endAccordionTransition">
                                <div v-show="openSections.contact" class="p-5">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                        <ModalText label="Phone Number">
                                            <p class="font-medium">{{ applicant.phone || 'N/A' }}</p>
                                            <p class="text-xs text-green-500 mt-1">Status: {{ applicant.phone_status }}
                                            </p>
                                        </ModalText>
                                        <ModalText label="Email Address">
                                            <p class="font-medium">{{ applicant.email || 'N/A' }}</p>
                                            <p class="text-xs text-green-500 mt-1">Status: {{ applicant.email_status }}
                                            </p>
                                        </ModalText>
                                        <ModalText label="Social Media">
                                            <p class="text-sm text-gray-500">{{ applicant.socmed }}</p>
                                            <p class="font-medium">{{ applicant.socmed_name || 'N/A' }}</p>
                                            <p class="text-xs text-green-500 mt-1">Status: {{ applicant.socmed_status }}
                                            </p>
                                        </ModalText>

                                    </div>
                                </div>
                            </Transition>

                        </div>
                        <!-- Contact Information End -->

                        <!-- Examination Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <h2>
                                <button @click="toggleSection('exam')" type="button"
                                    class="flex items-center justify-between w-full p-5 font-medium text-left text-gray-900 bg-gray-100 border-b border-gray-200 focus:outline-none">
                                    <span class="flex items-center">
                                        <Img src="/images/icons/exam.png" alt="Examination Information"
                                            class="w-5 h-5 mr-2" />
                                        Examination Information
                                    </span>
                                    <svg class="w-3 h-3 transition-transform duration-200"
                                        :class="{ 'rotate-180': !openSections.exam }" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M9 5 5 1 1 5" />
                                    </svg>
                                </button>
                            </h2>
                            <Transition name="accordion" @enter="startAccordionTransition"
                                @after-enter="endAccordionTransition" @before-leave="startAccordionTransition"
                                @after-leave="endAccordionTransition">
                                <div v-show="openSections.exam" class="p-5 border-b border-gray-200">

                                    <!-- Pending Status -->
                                    <div v-if="applicant.exam_status === 'Pending'" class="text-center py-8">
                                        <div
                                            class="inline-flex items-center justify-center w-16 h-16 bg-yellow-100 rounded-full mb-4">
                                            <svg class="w-8 h-8 text-yellow-600" fill="currentColor"
                                                viewBox="0 0 20 20">
                                                <path fill-rule="evenodd"
                                                    d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                                    clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Examination Pending</h3>
                                        <p class="text-gray-500 max-w-sm mx-auto">
                                            This applicant has not been assigned an examination yet. Please wait for the
                                            admin to schedule the exam.
                                        </p>
                                    </div>

                                    <!-- Exam Details -->
                                    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <ModalText label="Examinee">
                                            {{ applicant.examinee || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Exam Batch">
                                            {{ applicant.exam_batch || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Schedule">
                                            {{ formatDateTime(applicant.exam_schedule) }}
                                        </ModalText>
                                        <ModalText label="Status">
                                            <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                                'bg-yellow-100 text-yellow-800': applicant.exam_status === 'Pending',
                                                'bg-blue-100 text-blue-800': applicant.exam_status === 'Ongoing',
                                                'bg-red-100 text-red-800': applicant.exam_status === 'Failed',
                                                'bg-green-100 text-green-800': applicant.exam_status === 'Passed',
                                            }">
                                                {{ applicant.exam_status }}
                                            </span>
                                        </ModalText>
                                        <ModalText label="Location" class="md:col-span-2">
                                            {{ applicant.exam_location || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Building">
                                            {{ applicant.exam_building || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Room">
                                            {{ applicant.exam_room || 'N/A' }}
                                        </ModalText>

                                        <!-- Exam Results (if available) -->
                                        <div v-if="applicant.exam_score && applicant.exam_out_of"
                                            class="md:col-span-2 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                            <h3 class="font-bold text-gray-900 mb-3 pb-2 border-b border-gray-200">
                                                Exam Results</h3>
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <ModalText label="Score">
                                                    {{ applicant.exam_score }} / {{ applicant.exam_out_of }}
                                                </ModalText>
                                                <ModalText label="Percentage">
                                                    {{ applicant.exam_percentage }}%
                                                </ModalText>
                                                <ModalText label="Result">
                                                    <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                                        'bg-green-100 text-green-800': applicant.exam_results === 'Passed',
                                                        'bg-red-100 text-red-800': applicant.exam_results === 'Failed',
                                                    }">
                                                        {{ applicant.exam_results }}
                                                    </span>
                                                </ModalText>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </Transition>
                        </div>
                        <!-- Examination Information End -->

                        <!-- Interview Information -->
                        <div
                            class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <h2>
                                <button @click="toggleSection('interview')" type="button"
                                    class="flex items-center justify-between w-full p-5 font-medium text-left text-gray-900 bg-gray-100 border-b border-gray-200 focus:outline-none">
                                    <span class="flex items-center">
                                        <Img src="/images/icons/interview.png" alt="Interview Information"
                                            class="w-5 h-5 mr-2" />
                                        Interview Information
                                    </span>
                                    <svg class="w-3 h-3 transition-transform duration-200"
                                        :class="{ 'rotate-180': !openSections.interview }" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M9 5 5 1 1 5" />
                                    </svg>
                                </button>
                            </h2>
                            <Transition name="accordion" @enter="startAccordionTransition"
                                @after-enter="endAccordionTransition" @before-leave="startAccordionTransition"
                                @after-leave="endAccordionTransition">
                                <div v-show="openSections.interview" class="p-5">

                                    <!-- Pending Status -->
                                    <div v-if="applicant.interview_status === 'Pending'" class="text-center py-8">
                                        <div
                                            class="inline-flex items-center justify-center w-16 h-16 bg-yellow-100 rounded-full mb-4">
                                            <svg class="w-8 h-8 text-yellow-600" fill="currentColor"
                                                viewBox="0 0 20 20">
                                                <path fill-rule="evenodd"
                                                    d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                                    clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Interview Pending</h3>
                                        <p class="text-gray-500 max-w-sm mx-auto">
                                            This applicant has not been assigned an interview yet. Please wait for the
                                            admin to schedule the interview.
                                        </p>
                                    </div>

                                    <!-- Interview Details -->
                                    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <ModalText label="Interviewer">
                                            {{ applicant.interviewee || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Interview Batch">
                                            {{ applicant.interview_batch || 'N/A' }}
                                        </ModalText>
                                        <ModalText label="Schedule">
                                            {{ formatDateTime(applicant.interview_schedule) }}
                                        </ModalText>
                                        <ModalText label="Status">
                                            <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                                'bg-yellow-100 text-yellow-800': applicant.interview_status === 'Pending',
                                                'bg-blue-100 text-blue-800': applicant.interview_status === 'Ongoing',
                                                'bg-red-100 text-red-800': applicant.interview_status === 'Failed',
                                                'bg-green-100 text-green-800': applicant.interview_status === 'Passed',
                                            }">
                                                {{ applicant.interview_status }}
                                            </span>
                                        </ModalText>
                                        <ModalText label="Location" class="md:col-span-2">
                                            {{ applicant.interview_location || 'N/A' }}
                                        </ModalText>

                                        <!-- Interview Results (if available) -->
                                        <div v-if="applicant.interview_score && applicant.interview_out_of"
                                            class="md:col-span-2 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                            <h3 class="font-bold text-gray-900 mb-3 pb-2 border-b border-gray-200">
                                                Interview Results</h3>
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <ModalText label="Score">
                                                    {{ applicant.interview_score }} / {{ applicant.interview_out_of }}
                                                </ModalText>
                                                <ModalText label="Percentage">
                                                    {{ applicant.interview_percentage }}%
                                                </ModalText>
                                                <ModalText label="Result">
                                                    <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                                        'bg-green-100 text-green-800': applicant.interview_results === 'Passed',
                                                        'bg-red-100 text-red-800': applicant.interview_results === 'Failed',
                                                    }">
                                                        {{ applicant.interview_results }}
                                                    </span>
                                                </ModalText>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </Transition>
                        </div>
                        <!-- Interview Information End -->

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
