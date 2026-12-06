<script setup>
import ScholarHeader from '@/Components/Modal/Components/ScholarHeader.vue';
import AccordionButton from '@/Components/Modal/Components/AccordionButton.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import ModalFooter from '@/Components/Modal/Components/ModalFooter.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import { ref, watch, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { Transition } from 'vue';
import Swal from 'sweetalert2';

// PROPS
const props = defineProps({
    isOpen: Boolean,
    spes: Object,
});

// EMITS
const emit = defineEmits(['close']);

// LOADING STATE
const loading = ref(false);

// OPEN SECTIONS
const openSections = ref({
    folder1: false,
    folder2: false,
    folder3: false,
    folder4: false
});

const openGoScanSection = ref(true);
const goScanDocuments = ref([]);

const processedGoScanDocuments = computed(() => {
    if (!Array.isArray(goScanDocuments.value)) return [];

    const requiredTypes = [
        'letter_of_verification',
        '1st_sem_regform',
        '2nd_sem_regform',
        '1st_sem_cog',
        'brgy_indigency'
    ];

    const existingDocsMap = {};
    const docKey = (doc) => {
        const id = Number(doc?.spes_document_id);
        if (Number.isFinite(id)) return id;
        const t = Date.parse((doc?.created_at || '').toString());
        return Number.isFinite(t) ? t : 0;
    };
    goScanDocuments.value.forEach(doc => {
        if (!doc || !doc.document_type) return;
        const prev = existingDocsMap[doc.document_type];
        if (!prev || docKey(doc) > docKey(prev)) {
            existingDocsMap[doc.document_type] = doc;
        }
    });

    const orderedDocs = requiredTypes.map(type => {
        if (existingDocsMap[type]) return existingDocsMap[type];
        return {
            spes_document_id: `temp_${type}`,
            document_type: type,
            confidence_score: null,
            results: null,
            captured_document: null,
            verifier_firstname: null,
            verifier_lastname: null,
            verified_at: null
        };
    });

    const extras = goScanDocuments.value.filter(doc => doc && doc.document_type && !requiredTypes.includes(doc.document_type));
    return [...orderedDocs, ...extras];
});

// REQUIREMENTS DATA
const requirements = ref({
    folder1: {
        application_form: 'Not Submitted',
        employment_cert: 'Not Submitted',
        school_cert: 'Not Submitted'
    },
    folder2: {
        first_sem_regform: 'Not Submitted',
        second_sem_regform: 'Not Submitted',
        first_sem_cog: 'Not Submitted',
        first_quarter_cog: 'Not Submitted',
        first_quarter_coe: 'Not Submitted',
        letter_of_verification: 'Not Submitted'
    },
    folder3: {
        brgy_indigency: 'Not Submitted',
        birth_cert: 'Not Submitted'
    },
    folder4: {
        endorsement_renewal: 'Not Submitted',
        application_form: 'Not Submitted',
        coe: 'Not Submitted',
        school_cert: 'Not Submitted',
        first_sem_regform: 'Not Submitted',
        second_sem_regform: 'Not Submitted',
        brgy_indigency: 'Not Submitted',
        first_sem_cog: 'Not Submitted',
        first_quarter_cog: 'Not Submitted',
        first_quarter_coe: 'Not Submitted',
        birth_cert: 'Not Submitted'
    }
});

// REQUIREMENT LABELS
const requirementLabels = {
    folder1: {
        application_form: 'Application Form (3 Copies)',
        employment_cert: 'Employment Certificate (3 Copies)',
        school_cert: 'School Certificate (3 Copies)'
    },
    folder2: {
        first_sem_regform: '1st Semester Registration Form (3 Copies)',
        second_sem_regform: '2nd Semester Registration Form (3 Copies)',
        first_sem_cog: '1st Semester Copy of Grade (3 Copies)',
        first_quarter_cog: '1st Quarter Copy of Grade (3 Copies)',
        first_quarter_coe: '1st Quarter Certificate of Enrollment (3 Copies)',
        letter_of_verification: 'Letter of Verification (3 Copies)'
    },
    folder3: {
        brgy_indigency: 'Barangay Indigency (1 Original & 2 Photocopy)',
        birth_cert: 'Birth Certificate (3 Copies)'
    },
    folder4: {
        endorsement_renewal: 'Endorsement for Renewal (1 Copy)',
        application_form: 'Application Form (1 Copy)',
        coe: 'Certificate of Employment (1 Copy)',
        school_cert: 'School Certification (1 Copy)',
        first_sem_regform: '1st Semester Registration Form (1 Copy)',
        second_sem_regform: '2nd Semester Registration Form (1 Copy)',
        brgy_indigency: 'Barangay Indigency (1 Copy)',
        first_sem_cog: '1st Semester Copy of Grade (1 Copy)',
        first_quarter_cog: '1st Quarter Copy of Grade (1 Copy)',
        first_quarter_coe: '1st Quarter Certificate of Enrollment (3 Copies)',
        birth_cert: 'Birth Certificate (1 Copy)'
    }
};

// COMPUTED PROPERTIES FOR SELECT ALL FUNCTIONALITY
const allFoldersSelected = computed(() => {
    return Object.values(requirements.value).every(folder =>
        Object.values(folder).every(status => status === 'Submitted')
    );
});

const allFoldersIndeterminate = computed(() => {
    const hasSubmitted = Object.values(requirements.value).some(folder =>
        Object.values(folder).some(status => status === 'Submitted')
    );
    return hasSubmitted && !allFoldersSelected.value;
});

const getFolderSelectAllState = (folderKey) => {
    const folder = requirements.value[folderKey];
    const submitted = Object.values(folder).filter(status => status === 'Submitted').length;
    const total = Object.values(folder).length;

    return {
        allSelected: submitted === total,
        indeterminate: submitted > 0 && submitted < total,
        noneSelected: submitted === 0
    };
};

// TOGGLE ACCORDION
const toggleSection = (section) => {
    openSections.value[section] = !openSections.value[section];
};

// CLOSE MODAL
const closeModal = () => {
    emit('close');
};

// TOGGLE REQUIREMENT STATUS
const toggleRequirement = (folder, requirement) => {
    const current = requirements.value[folder][requirement];
    requirements.value[folder][requirement] = current === 'Submitted' ? 'Not Submitted' : 'Submitted';
};

// CHECK IF REQUIREMENT IS SUBMITTED
const isSubmitted = (folder, requirement) => {
    const status = requirements.value[folder][requirement];
    const isChecked = status === 'Submitted' || status === 'Under Review' || status === 'Approved';
    return isChecked;
};

// TOGGLE ALL FOLDERS
const toggleAllFolders = (event) => {
    const isChecked = event.target.checked;
    Object.keys(requirements.value).forEach(folderKey => {
        Object.keys(requirements.value[folderKey]).forEach(requirementKey => {
            requirements.value[folderKey][requirementKey] = isChecked ? 'Submitted' : 'Not Submitted';
        });
    });
};

// TOGGLE FOLDER SELECT ALL
const toggleFolderSelectAll = (folderKey) => {
    const folder = requirements.value[folderKey];
    const allSelected = Object.values(folder).every(status => status === 'Submitted');

    Object.keys(folder).forEach(requirementKey => {
        requirements.value[folderKey][requirementKey] = allSelected ? 'Not Submitted' : 'Submitted';
    });
};

const formatDocType = (type) => {
    const types = {
        '1st_sem_regform': '1st Sem Registration Form',
        '2nd_sem_regform': '2nd Sem Registration Form',
        '1st_sem_cog': '1st Sem Copy of Grades',
        'brgy_indigency': 'Barangay Indigency',
        'letter_of_verification': 'Letter of Verification'
    };
    return types[type] || type;
};

const formatStatus = (status) => {
    if (!status) return 'Pending';
    if (status === 'High Confidence') return 'Verified';
    return status;
};

const getStatusClass = (status) => {
    if (status === 'Verified' || status === 'High Confidence') return 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800';
    if (status === 'Medium Confidence') return 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800';
    if (status === 'Low Confidence' || status === 'Rejected') return 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800';
    return 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-700';
};

const formatGoScanResult = (documentType, confidenceScore) => {
    if (documentType === 'letter_of_verification') return '-';
    const score = Number(confidenceScore);
    if (Number.isNaN(score)) return 'Pending';
    if (score >= 91) return 'High Confidence';
    if (score >= 75) return 'Medium Confidence';
    return 'Low Confidence';
};

const formatVerifiedAt = (dateString) => {
    if (!dateString) return '';
    const normalized = String(dateString).replace(' ', 'T');
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) return dateString;

    const months = [
        'Jan.', 'Feb.', 'Mar.', 'Apr.', 'May', 'Jun.',
        'Jul.', 'Aug.', 'Sep.', 'Oct.', 'Nov.', 'Dec.'
    ];

    const month = months[date.getMonth()];
    const day = date.getDate();
    const year = date.getFullYear();

    let hour = date.getHours();
    let period = 'AM';
    if (hour >= 12) {
        period = 'PM';
        if (hour > 12) hour -= 12;
    }
    if (hour === 0) hour = 12;

    const minute = String(date.getMinutes()).padStart(2, '0');

    return `${month} ${day}, ${year} at ${hour}:${minute} ${period}`;
};

// SAVE REQUIREMENTS
const saveRequirements = async () => {
    if (!props.spes?.spes_id) {
        Swal.fire({
            title: 'Error!',
            text: 'No SPES selected.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
        });
        return;
    }

    const lov = processedGoScanDocuments.value.find(d => d?.document_type === 'letter_of_verification') || null;
    const lovUploaded = !!(lov && (lov.captured_document || lov.processed_document));
    const lovVerified = !!(lov && lov.results === 'High Confidence');
    if (!lovUploaded) {
        const r = await Swal.fire({
            title: 'Not Uploaded',
            text: 'This SPES has not yet uploaded their Letter of Verification.',
            icon: 'warning',
            confirmButtonColor: '#2563eb',
        });
        if (r.isConfirmed) {
            router.get(route('admin.document.schools'));
        }
        return;
    }
    if (!lovVerified) {
        const r = await Swal.fire({
            title: 'Verification Required',
            text: 'You must verify first the Letter of Verification before saving.',
            icon: 'info',
            confirmButtonColor: '#2563eb',
        });
        if (r.isConfirmed) {
            router.get(route('admin.document.schools'));
        }
        return;
    }

    loading.value = true;

    try {
        const response = await fetch(route('renewal_management.requirements.save', { spes: props.spes.spes_id }), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                spes_id: props.spes.spes_id,
                requirements: requirements.value
            })
        });

        const data = await response.json();

        if (response.ok && data.success) {
            Swal.fire({
                title: 'Saved!',
                text: 'Renewal requirements have been updated successfully.',
                icon: 'success',
                confirmButtonColor: '#2563eb',
            });
            closeModal();
        } else {
            // Check if it's our custom verification error
            if (response.status === 422 && data.error && (data.error.includes('You must verify') || data.error.includes('not yet uploaded'))) {
                throw new Error(data.error); // This will be caught below
            }
            throw new Error(data.error || 'Failed to save renewal requirements');
        }
    } catch (error) {
        console.error('Save error:', error);

        // Check if it's a verification message
        const isVerificationError = error.message && (error.message.includes('You must verify') || error.message.includes('not yet uploaded'));

        Swal.fire({
            title: isVerificationError ? 'Verification Required' : 'Error!',
            text: error.message || 'Failed to save renewal requirements. Please try again.',
            icon: isVerificationError ? 'info' : 'error',
            confirmButtonColor: isVerificationError ? '#2563eb' : '#ef4444',
        }).then((r) => {
            if (isVerificationError && r.isConfirmed) {
                router.get(route('admin.document.schools'));
            }
        });
    } finally {
        loading.value = false;
    }
};

// LOAD REQUIREMENTS WHEN MODAL OPENS
const loadRequirements = async () => {
    if (!props.spes?.spes_id) return;

    loading.value = true;

    try {
        const response = await fetch(route('renewal_management.requirements.get', { spes: props.spes.spes_id }));
        const data = await response.json();

        if (!response.ok) {
            console.error('Failed to fetch renewal requirements:', response.status, data);
            return;
        }

        if (data.requirements) {
            goScanDocuments.value = data.requirements.goScanDocuments || [];
            // Map the database field names to the Vue component field names
            const mappedRequirements = {
                folder1: {
                    application_form: data.requirements.folder1?.application_form || 'Not Submitted',
                    employment_cert: data.requirements.folder1?.employment_cert || 'Not Submitted',
                    school_cert: data.requirements.folder1?.school_cert || 'Not Submitted'
                },
                folder2: {
                    first_sem_regform: data.requirements.folder2?.['1st_sem_regform'] || 'Not Submitted',
                    second_sem_regform: data.requirements.folder2?.['2nd_sem_regform'] || 'Not Submitted',
                    first_sem_cog: data.requirements.folder2?.['1st_sem_cog'] || 'Not Submitted',
                    first_quarter_cog: data.requirements.folder2?.['1st_quarter_cog'] || 'Not Submitted',
                    first_quarter_coe: data.requirements.folder2?.['1st_quarter_coe'] || 'Not Submitted',
                    letter_of_verification: data.requirements.folder2?.letter_of_verification || 'Not Submitted'
                },
                folder3: {
                    brgy_indigency: data.requirements.folder3?.brgy_indigency || 'Not Submitted',
                    birth_cert: data.requirements.folder3?.birth_cert || 'Not Submitted'
                },
                folder4: {
                    endorsement_renewal: data.requirements.folder4?.endorsement_renewal || 'Not Submitted',
                    application_form: data.requirements.folder4?.application_form || 'Not Submitted',
                    coe: data.requirements.folder4?.coe || 'Not Submitted',
                    school_cert: data.requirements.folder4?.school_cert || 'Not Submitted',
                    first_sem_regform: data.requirements.folder4?.['1st_sem_regform'] || 'Not Submitted',
                    second_sem_regform: data.requirements.folder4?.['2nd_sem_regform'] || 'Not Submitted',
                    brgy_indigency: data.requirements.folder4?.brgy_indigency || 'Not Submitted',
                    first_sem_cog: data.requirements.folder4?.['1st_sem_cog'] || 'Not Submitted',
                    first_quarter_cog: data.requirements.folder4?.['1st_quarter_cog'] || 'Not Submitted',
                    first_quarter_coe: data.requirements.folder4?.['1st_quarter_coe'] || 'Not Submitted',
                    birth_cert: data.requirements.folder4?.birth_cert || 'Not Submitted'
                }
            };

            requirements.value = mappedRequirements;
        }
    } catch (error) {
        console.error('Load requirements error:', error);
    } finally {
        loading.value = false;
    }
};

// WATCH FOR MODAL OPEN
watch(() => props.isOpen, (isOpen) => {
    if (isOpen && props.spes) {
        loadRequirements();
    }
});

// Watch for spes changes
watch(() => props.spes, (newSpes) => {
    if (props.isOpen && newSpes) {
        loadRequirements();
    }
}, { deep: true });
</script>

<template>
    <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeModal"></div>
    </Transition>

    <!-- Modal Start -->
    <Transition name="modal">
        <div v-if="isOpen"
            class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-7xl w-full max-h-[90vh] overflow-hidden">

                <!-- Modal header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        Renewal Requirements Checklist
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
                            :type="spes.spes_classification" :batch="spes.spes_batch" :avail-type="spes.spes_classification"
                            :status="spes.status" :district="spes.district" />
                        <!-- SPES Header End -->

                        <!-- Select All Folders -->
                        <div class="flex items-center justify-between p-4 bg-blue-50 rounded-lg border border-blue-200">
                            <div class="flex items-center space-x-3">
                                <input id="select-all-folders" type="checkbox" :checked="allFoldersSelected"
                                    :indeterminate.prop="allFoldersIndeterminate" @change="toggleAllFolders"
                                    class="w-5 h-5 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                <label for="select-all-folders"
                                    class="text-sm font-semibold text-gray-900 cursor-pointer">
                                    Select All Folders
                                </label>
                            </div>
                            <div class="text-sm text-gray-600">
                                {{
                                    Object.values(requirements).reduce((total, folder) =>
                                        total + Object.values(folder).filter(status => status === 'Submitted').length, 0)
                                }} / {{
                                    Object.values(requirements).reduce((total, folder) =>
                                        total + Object.values(folder).length, 0)
                                }} selected
                            </div>
                        </div>

                        <!-- GoScan Document Verification Accordion -->
                        <div class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <AccordionButton label="GoScan Document Verification" :onClick="() => openGoScanSection = !openGoScanSection"
                                :openSection="openGoScanSection" src="/images/icons/folder.png" alt="GoScan" />
                            <Transition name="accordion">
                                <div v-show="openGoScanSection" class="p-5 border-b border-gray-200">
                                    <div v-if="processedGoScanDocuments.length === 0" class="text-sm text-gray-600">
                                        No GoScan documents found for this SPES.
                                    </div>
                                    <div v-else class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Document Type</th>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">GoSCAN Result</th>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Verified By</th>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Verified at</th>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Preview</th>
                                                </tr>
                                            </thead>
                                            <tbody class="bg-white divide-y divide-gray-200">
                                                <tr v-for="doc in processedGoScanDocuments" :key="doc.spes_document_id">
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ formatDocType(doc.document_type) }}</td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                        {{ formatGoScanResult(doc.document_type, doc.confidence_score) }}
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <span :class="getStatusClass(formatStatus(doc.results))">
                                                            {{ formatStatus(doc.results) }}
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        <span v-if="doc.verifier_lastname">
                                                            {{ doc.verifier_lastname }}{{ doc.verifier_firstname ? `, ${doc.verifier_firstname}` : '' }}
                                                        </span>
                                                        <span v-else>-</span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        <span v-if="doc.verified_at">{{ formatVerifiedAt(doc.verified_at) }}</span>
                                                        <span v-else>-</span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                        <a v-if="doc.captured_document" :href="`/${doc.captured_document}`"
                                                            target="_blank"
                                                            class=" text-blue-600 hover:text-blue-800 text-xs font-medium hover:underline cursor-pointer">
                                                            View Document
                                                        </a>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </Transition>
                        </div>



                        <!-- Loading State -->
                        <div v-if="loading" class="text-center py-8">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto"></div>
                            <p class="mt-2 text-gray-600">Loading renewal requirements...</p>
                        </div>

                        <!-- Requirements Folders -->
                        <div v-else class="space-y-4">

                            <!-- Folder 1 -->
                            <div
                                class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                                <AccordionButton label="Folder 1" :onClick="() => toggleSection('folder1')"
                                    :openSection="openSections.folder1" src="/images/icons/folder.png" alt="Folder 1" />
                                <Transition name="accordion">
                                    <div v-show="openSections.folder1" class="p-5 border-b border-gray-200">
                                        <!-- Folder 1 Select All -->
                                        <div
                                            class="flex items-center justify-between mb-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
                                            <div class="flex items-center space-x-2">
                                                <input id="select-all-folder1" type="checkbox"
                                                    :checked="getFolderSelectAllState('folder1').allSelected"
                                                    :indeterminate.prop="getFolderSelectAllState('folder1').indeterminate"
                                                    @change="toggleFolderSelectAll('folder1')"
                                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                                <label for="select-all-folder1"
                                                    class="text-sm font-semibold text-gray-800 cursor-pointer">
                                                    Select All
                                                </label>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{Object.values(requirements.folder1).filter(status => status ===
                                                    'Submitted').length}} / {{ Object.keys(requirements.folder1).length }}
                                                selected
                                            </div>
                                        </div>

                                        <div class="space-y-3">
                                            <div v-for="(label, key) in requirementLabels.folder1" :key="key"
                                                class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                                <label :for="`folder1_${key}`"
                                                    class="text-sm font-medium text-gray-700 cursor-pointer">
                                                    {{ label }}
                                                </label>
                                                <input :id="`folder1_${key}`" type="checkbox"
                                                    :checked="isSubmitted('folder1', key)"
                                                    @change="toggleRequirement('folder1', key)"
                                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                            </div>
                                        </div>
                                    </div>
                                </Transition>
                            </div>

                            <!-- Folder 2 -->
                            <div
                                class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                                <AccordionButton label="Folder 2" :onClick="() => toggleSection('folder2')"
                                    :openSection="openSections.folder2" src="/images/icons/folder.png" alt="Folder 2" />
                                <Transition name="accordion">
                                    <div v-show="openSections.folder2" class="p-5 border-b border-gray-200">
                                        <!-- Folder 2 Select All -->
                                        <div
                                            class="flex items-center justify-between mb-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
                                            <div class="flex items-center space-x-2">
                                                <input id="select-all-folder2" type="checkbox"
                                                    :checked="getFolderSelectAllState('folder2').allSelected"
                                                    :indeterminate.prop="getFolderSelectAllState('folder2').indeterminate"
                                                    @change="toggleFolderSelectAll('folder2')"
                                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                                <label for="select-all-folder2"
                                                    class="text-sm font-semibold text-gray-800 cursor-pointer">
                                                    Select All
                                                </label>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{Object.values(requirements.folder2).filter(status => status ===
                                                    'Submitted').length}} / {{ Object.keys(requirements.folder2).length }}
                                                selected
                                            </div>
                                        </div>

                                        <div class="space-y-3">
                                            <div v-for="(label, key) in requirementLabels.folder2" :key="key"
                                                class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                                <label :for="`folder2_${key}`"
                                                    class="text-sm font-medium text-gray-700 cursor-pointer">
                                                    {{ label }}
                                                </label>
                                                <input :id="`folder2_${key}`" type="checkbox"
                                                    :checked="isSubmitted('folder2', key)"
                                                    @change="toggleRequirement('folder2', key)"
                                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                            </div>
                                        </div>
                                    </div>
                                </Transition>
                            </div>

                            <!-- Folder 3 -->
                            <div
                                class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                                <AccordionButton label="Folder 3" :onClick="() => toggleSection('folder3')"
                                    :openSection="openSections.folder3" src="/images/icons/folder.png" alt="Folder 3" />
                                <Transition name="accordion">
                                    <div v-show="openSections.folder3" class="p-5 border-b border-gray-200">
                                        <!-- Folder 3 Select All -->
                                        <div
                                            class="flex items-center justify-between mb-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
                                            <div class="flex items-center space-x-2">
                                                <input id="select-all-folder3" type="checkbox"
                                                    :checked="getFolderSelectAllState('folder3').allSelected"
                                                    :indeterminate.prop="getFolderSelectAllState('folder3').indeterminate"
                                                    @change="toggleFolderSelectAll('folder3')"
                                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                                <label for="select-all-folder3"
                                                    class="text-sm font-semibold text-gray-800 cursor-pointer">
                                                    Select All
                                                </label>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{Object.values(requirements.folder3).filter(status => status ===
                                                    'Submitted').length}} / {{ Object.keys(requirements.folder3).length }}
                                                selected
                                            </div>
                                        </div>

                                        <div class="space-y-3">
                                            <div v-for="(label, key) in requirementLabels.folder3" :key="key"
                                                class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                                <label :for="`folder3_${key}`"
                                                    class="text-sm font-medium text-gray-700 cursor-pointer">
                                                    {{ label }}
                                                </label>
                                                <input :id="`folder3_${key}`" type="checkbox"
                                                    :checked="isSubmitted('folder3', key)"
                                                    @change="toggleRequirement('folder3', key)"
                                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                            </div>
                                        </div>
                                    </div>
                                </Transition>
                            </div>

                            <!-- Folder 4 -->
                            <div
                                class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                                <AccordionButton label="Folder 4" :onClick="() => toggleSection('folder4')"
                                    :openSection="openSections.folder4" src="/images/icons/folder.png" alt="Folder 4" />
                                <Transition name="accordion">
                                    <div v-show="openSections.folder4" class="p-5 border-b border-gray-200">
                                        <!-- Folder 4 Select All -->
                                        <div
                                            class="flex items-center justify-between mb-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
                                            <div class="flex items-center space-x-2">
                                                <input id="select-all-folder4" type="checkbox"
                                                    :checked="getFolderSelectAllState('folder4').allSelected"
                                                    :indeterminate.prop="getFolderSelectAllState('folder4').indeterminate"
                                                    @change="toggleFolderSelectAll('folder4')"
                                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                                <label for="select-all-folder4"
                                                    class="text-sm font-semibold text-gray-800 cursor-pointer">
                                                    Select All
                                                </label>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{Object.values(requirements.folder4).filter(status => status ===
                                                    'Submitted').length}} / {{ Object.keys(requirements.folder4).length }}
                                                selected
                                            </div>
                                        </div>

                                        <div class="space-y-3">
                                            <div v-for="(label, key) in requirementLabels.folder4" :key="key"
                                                class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                                <label :for="`folder4_${key}`"
                                                    class="text-sm font-medium text-gray-700 cursor-pointer">
                                                    {{ label }}
                                                </label>
                                                <input :id="`folder4_${key}`" type="checkbox"
                                                    :checked="isSubmitted('folder4', key)"
                                                    @change="toggleRequirement('folder4', key)"
                                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500">
                                            </div>
                                        </div>
                                    </div>
                                </Transition>
                            </div>

                        </div>
                        <!-- Requirements Folders End -->

                    </div>
                </div>
                <!-- Modal Body End -->

                <!-- Modal Footer -->
                <ModalFooter>
                    <div class="flex justify-end space-x-3">
                        <button @click="closeModal" type="button"
                            class="px-4 py-2 text-sm font-medium button-secondary rounded-lg">
                            Cancel
                        </button>
                        <PrimaryButton @click="saveRequirements" :disabled="loading" class="rounded-lg text-sm font-medium px-5 py-2.5">
                            <span v-if="loading" class="flex items-center">
                                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Saving...
                            </span>
                            <span v-else>Save</span>
                        </PrimaryButton>
                    </div>
                </ModalFooter>
                <!-- Modal Footer End -->

            </div>
        </div>
    </Transition>
    <!-- Modal End -->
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

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
    transform: scale(0.9);
}

.accordion-enter-active,
.accordion-leave-active {
    transition: all 0.3s ease;
    overflow: hidden;
}

.accordion-enter-from,
.accordion-leave-to {
    max-height: 0;
    opacity: 0;
}
</style>
