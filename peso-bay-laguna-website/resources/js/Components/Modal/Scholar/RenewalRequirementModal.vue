<script setup>
import ScholarHeader from '@/Components/Modal/Components/ScholarHeader.vue';
import AccordionButton from '@/Components/Modal/Components/AccordionButton.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import ModalFooter from '@/Components/Modal/Components/ModalFooter.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import Img from '@/Components/ui/Img.vue';
import { ref, watch, computed } from 'vue';
import { Transition } from 'vue';
import { router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

// PROPS
const props = defineProps({
    isOpen: Boolean,
    scholar: Object,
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
        first_quarter_coe: 'Not Submitted'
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
        first_quarter_coe: '1st Quarter Certificate of Enrollment (3 Copies)'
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

    console.log(`isSubmitted check: ${folder}.${requirement} = "${status}" -> ${isChecked}`);

    // Consider these statuses as "submitted" (checked)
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

// SAVE REQUIREMENTS
const saveRequirements = async () => {
    if (!props.scholar?.scholar_id) {
        Swal.fire({
            title: 'Error!',
            text: 'No scholar selected.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
        });
        return;
    }

    loading.value = true;

    try {
        const response = await fetch(route('scholar_renewal.requirements.save', { scholar: props.scholar.scholar_id }), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                scholar_id: props.scholar.scholar_id,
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
            throw new Error(data.error || 'Failed to save renewal requirements');
        }
    } catch (error) {
        console.error('Save error:', error);
        Swal.fire({
            title: 'Error!',
            text: error.message || 'Failed to save renewal requirements. Please try again.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
        });
    } finally {
        loading.value = false;
    }
};

// LOAD REQUIREMENTS WHEN MODAL OPENS
const loadRequirements = async () => {
    if (!props.scholar?.scholar_id) return;

    loading.value = true;

    try {
        const response = await fetch(route('scholar_renewal.requirements.get', { scholar: props.scholar.scholar_id }));
        const data = await response.json();

        console.log('=== RENEWAL REQUIREMENTS DEBUG ===');
        console.log('Scholar ID:', props.scholar.scholar_id);
        console.log('Response status:', response.status);
        console.log('Raw response:', data);
        console.log('Requirements data:', data.requirements);

        // Check if we got an error response
        if (!response.ok) {
            console.error('Failed to fetch renewal requirements:', response.status, data);
            return;
        }

        if (data.requirements) {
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
                    first_quarter_coe: data.requirements.folder2?.['1st_quarter_coe'] || 'Not Submitted'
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

            console.log('Mapped requirements:', mappedRequirements);
            requirements.value = mappedRequirements;
            console.log('Final requirements.value:', requirements.value);
        }
    } catch (error) {
        console.error('Load requirements error:', error);
    } finally {
        loading.value = false;
    }
};

// WATCH FOR MODAL OPEN
watch(() => props.isOpen, (isOpen) => {
    console.log('Modal open state changed:', isOpen);
    if (isOpen && props.scholar) {
        console.log('Loading requirements for scholar:', props.scholar.scholar_id);
        loadRequirements();
    }
});

// Watch for scholar changes
watch(() => props.scholar, (newScholar) => {
    console.log('Scholar prop changed:', newScholar);
    if (props.isOpen && newScholar) {
        console.log('Reloading requirements due to scholar change');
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
            <div class="relative bg-white rounded-lg shadow-lg max-w-4xl w-full max-h-[90vh] overflow-hidden">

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
                    <div v-if="scholar" class="space-y-6">

                        <!-- Scholar Header -->
                        <ScholarHeader :profile-pic="scholar.profile_pic" :firstname="scholar.firstname"
                            :middle="scholar.middle" :lastname="scholar.lastname" :suffix="scholar.suffix"
                            :type="scholar.classification" :batch="scholar.batch" :avail-type="scholar.classification"
                            :status="scholar.status" :district="scholar.district" />
                        <!-- Scholar Header End -->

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
                            <span v-else>Save Requirements</span>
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
