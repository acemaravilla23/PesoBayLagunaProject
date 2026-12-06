<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import Img from '@/Components/ui/Img.vue';
import { ref, computed, watch } from 'vue';
import { Transition } from 'vue';
import { router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS & EMITS
// ============================================================================
const props = defineProps({
    isOpen: Boolean,
    currentStatus: String,
    filters: Object,
    exportRoute: {
        type: String,
        default: 'new_applicant.export'
    },
    entityType: {
        type: String,
        default: 'applicant'
    },
});

const emit = defineEmits(['close']);

// ============================================================================
// REACTIVE DATA
// ============================================================================
// Initialize selected columns based on entity type
const getInitialSelectedColumns = () => {
    if (props.entityType === 'scholar') {
        return {
            no: true,

            // Basic Information - commonly selected
            spes_batch: true,
            spes_id: true,
            classification: true,
            lastname: true,
            firstname: true,
            middle: true,
            suffix: true,
            sex: true,
            age: true,
            civil_status: true,
            birthdate: true,
            skill: false,

            // Contact Information
            house_no: false,
            barangay: true,
            municipality: false,
            province: false,
            district: true,
            phone: false,
            email: false,
            socmed: false,
            socmed_name: false,

            // Family Information
            name: false,
            relationship: false,
            mother_firstname: false,
            mother_middle: false,
            mother_lastname: false,
            mother_suffix: false,
            mother_occupation: false,
            mother_contact: false,
            father_firstname: false,
            father_middle: false,
            father_lastname: false,
            father_suffix: false,
            father_occupation: false,
            father_contact: false,

            // Education Information
            elementary_school: false,
            secondary_school: false,
            tertiary_school: false,
            techvoc_school: false,
            elementary_degree: false,
            secondary_degree: false,
            tertiary_degree: false,
            techvoc_degree: false,
            elementary_year_lvl: false,
            secondary_year_lvl: false,
            tertiary_year_lvl: false,
            techvoc_year_lvl: false,
            elementary_date_attended: false,
            secondary_date_attended: false,
            tertiary_date_attended: false,
            techvoc_date_attended: false,
        };
    } else {
        return {
            // Application Status
            no: true,

            spes_batch: false,
            batch: false,
            status: false,
            exam_status: false,
            interview_status: false,

            // Personal Information
            classification: true,
            lastname: true,
            firstname: true,
            middle: true,
            suffix: true,
            sex: true,
            age: true,
            civil_status: true,
            birthdate: true,
            birthplace: false,
            citizenship: false,

            // Contact & Address Information
            house_no: true,
            barangay: true,
            municipality: true,
            province: true,
            district: true,
            phone: true,
            email: true,
            socmed: true,
            socmed_name: true,

            // Family Information
            gsis_firstname: false,
            gsis_middle: false,
            gsis_lastname: false,
            gsis_suffix: false,
            gsis_relationship: false,
            beneficiary_status: false,
            mother_firstname: false,
            mother_middle: false,
            mother_lastname: false,
            mother_suffix: false,
            mother_occupation: false,
            mother_contact: false,
            father_firstname: false,
            father_middle: false,
            father_lastname: false,
            father_suffix: false,
            father_occupation: false,
            father_contact: false,

            // Education Information
            elementary_school: false,
            elementary_degree: false,
            elementary_year_lvl: false,
            elementary_date_attended: false,
            secondary_school: false,
            secondary_degree: false,
            secondary_year_lvl: false,
            secondary_date_attended: false,
            tertiary_school: false,
            tertiary_degree: false,
            tertiary_year_lvl: false,
            tertiary_date_attended: false,
            techvoc_school: false,
            techvoc_degree: false,
            techvoc_year_lvl: false,
            techvoc_date_attended: false,

            // Examination Details
            examinee: false,
            exam_batch: false,
            exam_schedule: false,
            exam_location: false,
            exam_building: false,
            exam_room: false,
            exam_score: false,
            exam_out_of: false,
            exam_percentage: false,
            exam_results: false,

            // Interview Details
            interviewee: false,
            interview_batch: false,
            interview_schedule: false,
            interview_location: false,
            interview_score: false,
            interview_out_of: false,
            interview_percentage: false,
            interview_results: false,
        };
    }
};

const selectedColumns = ref(getInitialSelectedColumns());

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const allChecked = computed(() => {
    return Object.values(selectedColumns.value).every(value => value);
});

const someChecked = computed(() => {
    const values = Object.values(selectedColumns.value);
    return values.some(value => value) && !values.every(value => value);
});

const selectedCount = computed(() => {
    return Object.values(selectedColumns.value).filter(value => value).length;
});

// Dynamic title based on current status and entity type
const dynamicTitle = computed(() => {
    const entityName = props.entityType === 'scholar' ? 'Scholars' : 'Applicants';

    if (props.entityType === 'scholar') {
        const statusTitles = {
            'Ongoing': `Export Ongoing ${entityName} to CSV`,
            'Completed': `Export Completed ${entityName} to CSV`
        };
        return statusTitles[props.currentStatus] || `Export ${entityName} to CSV`;
    } else {
        const statusTitles = {
            'Pending': `Export Pending ${entityName} to CSV`,
            'For Examination': `Export ${entityName} for Examination to CSV`,
            'Scheduled Examination': `Export Scheduled Examination ${entityName} to CSV`,
            'For Interview': `Export ${entityName} for Interview to CSV`,
            'Scheduled Interview': `Export Scheduled Interview ${entityName} to CSV`,
            'For Verification': `Export ${entityName} for Verification to CSV`,
            'Approved': `Export Approved ${entityName} to CSV`,
            'Rejected': `Export Rejected ${entityName} to CSV`
        };
        return statusTitles[props.currentStatus] || `Export ${entityName} to CSV`;
    }
});

// Group-specific computed properties for checking if all items in a group are selected
const getGroupCheckedState = (group) => {
    const groupColumns = group.columns.map(col => col.key);
    const allChecked = groupColumns.every(key => selectedColumns.value[key]);
    const someChecked = groupColumns.some(key => selectedColumns.value[key]) && !allChecked;

    return { allChecked, someChecked };
};

// ============================================================================
// COLUMN DEFINITIONS
// ============================================================================
const getColumnGroups = () => {
    if (props.entityType === 'scholar') {
        return [
            {
                title: 'Personal Information',
                img: '/images/icons/personal.png',
                columns: [
                    { key: 'no', label: 'No.' },
                    { key: 'spes_batch', label: 'SPES Batch' },
                    { key: 'spes_id', label: 'SPES ID No.' },
                    { key: 'firstname', label: 'First Name' },
                    { key: 'middle', label: 'Middle Name' },
                    { key: 'lastname', label: 'Last Name' },
                    { key: 'suffix', label: 'Suffix' },
                    { key: 'sex', label: 'Sex' },
                    { key: 'age', label: 'Age' },
                    { key: 'civil_status', label: 'Civil Status' },
                    { key: 'birthdate', label: 'Birthdate' },
                    { key: 'classification', label: 'Classification' },
                    { key: 'skill', label: 'Skills' },
                ]
            },
            {
                title: 'Contact Information',
                img: '/images/icons/contact.png',
                columns: [
                    { key: 'house_no', label: 'House No.' },
                    { key: 'barangay', label: 'Barangay' },
                    { key: 'municipality', label: 'Municipality' },
                    { key: 'province', label: 'Province' },
                    { key: 'district', label: 'District' },
                    { key: 'phone', label: 'Phone Number' },
                    { key: 'email', label: 'Email Address' },
                    { key: 'socmed', label: 'Social Media' },
                    { key: 'socmed_name', label: 'Social Media Name' },
                ]
            },
            {
                title: 'Family Information',
                img: '/images/icons/family.png',
                columns: [
                    { key: 'name', label: 'GSIS Beneficiary' },
                    { key: 'relationship', label: 'GSIS Relationship' },
                    { key: 'mother_firstname', label: 'Mother\'s First Name' },
                    { key: 'mother_middle', label: 'Mother\'s Middle Name' },
                    { key: 'mother_lastname', label: 'Mother\'s Last Name' },
                    { key: 'mother_suffix', label: 'Mother\'s Suffix' },
                    { key: 'mother_occupation', label: 'Mother\'s Occupation' },
                    { key: 'mother_contact', label: 'Mother\'s Contact' },
                    { key: 'father_firstname', label: 'Father\'s First Name' },
                    { key: 'father_middle', label: 'Father\'s Middle Name' },
                    { key: 'father_lastname', label: 'Father\'s Last Name' },
                    { key: 'father_suffix', label: 'Father\'s Suffix' },
                    { key: 'father_occupation', label: 'Father\'s Occupation' },
                    { key: 'father_contact', label: 'Father\'s Contact' },
                ]
            },
            {
                title: 'Education Information',
                img: '/images/icons/education.png',
                columns: [
                    { key: 'elementary_school', label: 'Elementary School' },
                    { key: 'secondary_school', label: 'Secondary School' },
                    { key: 'tertiary_school', label: 'Tertiary School' },
                    { key: 'techvoc_school', label: 'TechVoc School' },
                    { key: 'elementary_degree', label: 'Elementary Degree' },
                    { key: 'secondary_degree', label: 'Secondary Degree' },
                    { key: 'tertiary_degree', label: 'Tertiary Degree' },
                    { key: 'techvoc_degree', label: 'TechVoc Degree' },
                    { key: 'elementary_year_lvl', label: 'Elementary Year Level' },
                    { key: 'secondary_year_lvl', label: 'Secondary Year Level' },
                    { key: 'tertiary_year_lvl', label: 'Tertiary Year Level' },
                    { key: 'techvoc_year_lvl', label: 'TechVoc Year Level' },
                    { key: 'elementary_date_attended', label: 'Elementary Date Attended' },
                    { key: 'secondary_date_attended', label: 'Secondary Date Attended' },
                    { key: 'tertiary_date_attended', label: 'Tertiary Date Attended' },
                    { key: 'techvoc_date_attended', label: 'TechVoc Date Attended' },
                ]
            }
        ];
    } else {
        return [
            {
                title: 'Application Status',
                img: '/images/icons/personal.png',
                columns: [
                    { key: 'status', label: 'Application Status' },
                    { key: 'exam_status', label: 'Examination Status' },
                    { key: 'interview_status', label: 'Interview Status' },
                    { key: 'spes_batch', label: 'SPES Batch' },
                    { key: 'batch', label: 'Batch' },
                ]
            },
            {
                title: 'Personal Information',
                img: '/images/icons/personal.png',
                columns: [
                    { key: 'no', label: 'No.' },
                    { key: 'classification', label: 'Classification' },
                    { key: 'lastname', label: 'Last Name' },
                    { key: 'firstname', label: 'First Name' },
                    { key: 'middle', label: 'Middle Name' },
                    { key: 'suffix', label: 'Suffix' },
                    { key: 'sex', label: 'Sex' },
                    { key: 'age', label: 'Age' },
                    { key: 'civil_status', label: 'Civil Status' },
                    { key: 'birthdate', label: 'Birthdate' },
                    { key: 'birthplace', label: 'Birthplace' },
                    { key: 'citizenship', label: 'Citizenship' },
                ]
            },
            {
                title: 'Contact Information',
                img: '/images/icons/contact.png',
                columns: [
                    { key: 'house_no', label: 'House No.' },
                    { key: 'barangay', label: 'Barangay' },
                    { key: 'municipality', label: 'Municipality' },
                    { key: 'province', label: 'Province' },
                    { key: 'district', label: 'District' },
                    { key: 'phone', label: 'Phone Number' },
                    { key: 'email', label: 'Email Address' },
                    { key: 'socmed', label: 'Social Media' },
                    { key: 'socmed_name', label: 'Social Media Name' },
                ]
            },
            {
                title: 'Family Information',
                img: '/images/icons/family.png',
                columns: [
                    { key: 'gsis_firstname', label: 'GSIS First Name' },
                    { key: 'gsis_middle', label: 'GSIS Middle Name' },
                    { key: 'gsis_lastname', label: 'GSIS Last Name' },
                    { key: 'gsis_suffix', label: 'GSIS Suffix' },
                    { key: 'gsis_relationship', label: 'GSIS Relationship' },
                    { key: 'beneficiary_status', label: 'Beneficiary Status' },
                    { key: 'mother_firstname', label: 'Mother\'s First Name' },
                    { key: 'mother_middle', label: 'Mother\'s Middle Name' },
                    { key: 'mother_lastname', label: 'Mother\'s Last Name' },
                    { key: 'mother_suffix', label: 'Mother\'s Suffix' },
                    { key: 'mother_occupation', label: 'Mother\'s Occupation' },
                    { key: 'mother_contact', label: 'Mother\'s Contact' },
                    { key: 'father_firstname', label: 'Father\'s First Name' },
                    { key: 'father_middle', label: 'Father\'s Middle Name' },
                    { key: 'father_lastname', label: 'Father\'s Last Name' },
                    { key: 'father_suffix', label: 'Father\'s Suffix' },
                    { key: 'father_occupation', label: 'Father\'s Occupation' },
                    { key: 'father_contact', label: 'Father\'s Contact' },
                ]
            },
            {
                title: 'Education Information',
                img: '/images/icons/education.png',
                columns: [
                    { key: 'elementary_school', label: 'Elementary School' },
                    { key: 'secondary_school', label: 'Secondary School' },
                    { key: 'tertiary_school', label: 'Tertiary School' },

                    { key: 'elementary_degree', label: 'Elementary Degree' },
                    { key: 'secondary_degree', label: 'Secondary Degree' },
                    { key: 'tertiary_degree', label: 'Tertiary Degree' },

                    { key: 'elementary_year_lvl', label: 'Elementary Year Level' },
                    { key: 'secondary_year_lvl', label: 'Secondary Year Level' },
                    { key: 'tertiary_year_lvl', label: 'Tertiary Year Level' },

                    { key: 'elementary_date_attended', label: 'Elementary Date Attended' },
                    { key: 'secondary_date_attended', label: 'Secondary Date Attended' },
                    { key: 'tertiary_date_attended', label: 'Tertiary Date Attended' },

                    { key: 'techvoc_school', label: 'TechVoc School' },
                    { key: 'techvoc_degree', label: 'TechVoc Degree' },
                    { key: 'techvoc_year_lvl', label: 'TechVoc Year Level' },
                    { key: 'techvoc_date_attended', label: 'TechVoc Date Attended' },
                ]
            },
            {
                title: 'Examination Details',
                img: '/images/icons/exam.png',
                columns: [
                    { key: 'examinee', label: 'Examinee' },
                    { key: 'exam_batch', label: 'Exam Batch' },
                    { key: 'exam_schedule', label: 'Exam Schedule' },
                    { key: 'exam_location', label: 'Exam Location' },
                    { key: 'exam_building', label: 'Exam Building' },
                    { key: 'exam_room', label: 'Exam Room' },
                    { key: 'exam_results', label: 'Exam Results' },
                ]
            },
            {
                title: 'Interview Details',
                img: '/images/icons/interview.png',
                columns: [
                    { key: 'interviewee', label: 'Interviewee' },
                    { key: 'interview_batch', label: 'Interview Batch' },
                    { key: 'interview_schedule', label: 'Interview Schedule' },
                    { key: 'interview_location', label: 'Interview Location' },
                    { key: 'interview_building', label: 'Interview Building' },
                    { key: 'interview_room', label: 'Interview Room' },
                    { key: 'interview_results', label: 'Interview Results' },
                ]
            }
        ];
    }
};

const columnGroups = computed(() => getColumnGroups());

// ============================================================================
// FORM METHODS
// ============================================================================
const closeModal = () => {
    emit('close');
};

const toggleAll = (checked) => {
    Object.keys(selectedColumns.value).forEach(key => {
        selectedColumns.value[key] = checked;
    });
};

// Toggle all columns in a specific group
const toggleGroup = (group, checked) => {
    group.columns.forEach(column => {
        selectedColumns.value[column.key] = checked;
    });
};

const handleExport = () => {
    const selectedKeys = Object.keys(selectedColumns.value).filter(
        key => selectedColumns.value[key]
    );

    if (selectedKeys.length === 0) {
        Swal.fire({
            title: 'No Columns Selected',
            text: 'Please select at least one column to export.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Okay'
        });
        return;
    }

    Swal.fire({
        title: 'Export Data',
        text: `Export ${selectedKeys.length} columns to CSV?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Export',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Create form data for POST request
            const formData = new FormData();
            formData.append('columns', selectedKeys.join(','));

            // Add filters to form data
            Object.keys(props.filters).forEach(key => {
                formData.append(key, props.filters[key]);
            });

            // Create a temporary form to submit POST request
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = route(props.exportRoute);
            form.target = '_blank'; // Add target="_blank" back for proper download handling

            // Add CSRF token
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            if (csrfToken) {
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = csrfToken.getAttribute('content');
                form.appendChild(csrfInput);
            }

            // Add form data as hidden inputs
            for (let [key, value] of formData.entries()) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value;
                form.appendChild(input);
            }

            // Submit form
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);

            Swal.fire({
                title: 'Export Started',
                text: 'Your CSV file is being generated and will download shortly.',
                icon: 'success',
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'Okay'
            });

            closeModal();
        }
    });
};
</script>

<template>
    <!-- Background Overlay -->
    <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeModal"></div>
    </Transition>

    <!-- Modal -->
    <Transition name="modal">
        <div v-if="isOpen"
            class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-4xl w-full max-h-[95vh] overflow-hidden">

                <!-- Modal Header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        {{ dynamicTitle }}
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(90vh-120px)]">

                    <!-- Instructions -->
                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg mb-6">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mt-0.5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <div class="text-sm">
                                <p class="font-medium text-blue-800">Export Instructions</p>
                                <p class="text-blue-700 mt-1">
                                    Select the columns you want to include in your CSV export. The export will include
                                    all {{ props.entityType === 'scholar' ? 'scholars' : 'applicants' }} matching your
                                    current filters.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Check All -->
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <div class="flex items-center">
                            <input id="check-all" type="checkbox" :checked="allChecked"
                                :indeterminate.prop="someChecked" @change="toggleAll($event.target.checked)"
                                class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                            <label for="check-all" class="ml-3 text-sm font-medium text-gray-900">
                                Select All Columns ({{ selectedCount }} selected)
                            </label>
                        </div>
                    </div>

                    <!-- Column Groups -->
                    <div class="space-y-6">
                        <div v-for="group in columnGroups" :key="group.title"
                            class="border border-gray-200 rounded-lg overflow-hidden">
                            <div
                                class="bg-gray-50 px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <Img :src="group.img" alt="Group Icon" class="w-4 h-4" />
                                    <h4 class="text-sm font-semibold text-gray-900">{{ group.title }}</h4>
                                </div>
                                <div class="flex items-center">
                                    <input :id="'group-' + group.title.replace(/\s+/g, '-').toLowerCase()"
                                        type="checkbox" :checked="getGroupCheckedState(group).allChecked"
                                        :indeterminate.prop="getGroupCheckedState(group).someChecked"
                                        @change="toggleGroup(group, $event.target.checked)"
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                    <label :for="'group-' + group.title.replace(/\s+/g, '-').toLowerCase()"
                                        class="ml-2 text-xs text-gray-600 cursor-pointer">
                                        Select All
                                    </label>
                                </div>
                            </div>
                            <div class="p-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                    <div v-for="column in group.columns" :key="column.key" class="flex items-center">
                                        <input :id="column.key" type="checkbox" v-model="selectedColumns[column.key]"
                                            class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                        <label :for="column.key" class="ml-2 text-sm text-gray-700">
                                            {{ column.label }}
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center space-x-2 justify-end p-4 border-t border-gray-200">
                    <SecondaryButton @click="closeModal" class="rounded-lg text-sm font-medium px-5 py-2.5">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton @click="handleExport" class="rounded-lg text-sm font-medium px-5 py-2.5">
                        Export to CSV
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
