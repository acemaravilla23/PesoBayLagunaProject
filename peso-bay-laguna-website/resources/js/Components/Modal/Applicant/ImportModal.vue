<script setup>
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import Img from '@/Components/ui/Img.vue';
import Select from '@/Components/ui/Select.vue';
import { ref, computed, watch } from 'vue';
import { Transition } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS & EMITS
// ============================================================================
const props = defineProps({
    isOpen: Boolean,
    importRoute: {
        type: String,
        default: 'new_applicant.import'
    },
    entityType: {
        type: String,
        default: 'applicant'
    },
    currentBatch: {
        type: String,
        default: null
    },
    applicationDate: {
        type: Object,
        default: null
    },
    ongoingSpesBatch: {
        type: Object,
        default: null
    },
});

const emit = defineEmits(['close']);

// ============================================================================
// FORM DATA
// ============================================================================
const form = useForm({
    file: null,
    // Scholar-specific fields - auto-filled from SPES batch
    status: props.entityType === 'scholar' ? 'Ongoing' : '',
    availment_number: props.entityType === 'scholar' ? '1st Availment' : '',
    availment_type: props.entityType === 'scholar' ? 'SHS' : '',
    // These will be auto-filled from ongoingSpesBatch
    availment_from: props.entityType === 'scholar' && props.ongoingSpesBatch ? props.ongoingSpesBatch.start_date : '',
    availment_to: props.entityType === 'scholar' && props.ongoingSpesBatch ? props.ongoingSpesBatch.end_date : '',
});

const fileInput = ref(null);
const fileName = ref('');
const dragOver = ref(false);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const isValidFile = computed(() => {
    if (!form.file) return false;

    // Check file extension
    const ext = form.file.name.toLowerCase().split('.').pop();
    const validExtensions = ['csv', 'xlsx', 'xls'];

    // Check MIME type
    const validMimeTypes = [
        'text/csv',
        'application/vnd.ms-excel', // .xls
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // .xlsx
        'application/octet-stream' // Some systems use this for Excel files
    ];

    return validExtensions.includes(ext) || validMimeTypes.includes(form.file.type);
});

const isFormValid = computed(() => {
    const baseValid = isValidFile.value;

    if (props.entityType === 'scholar') {
        // Status, availment_from, and availment_to are auto-filled from SPES batch
        return baseValid &&
            !!form.availment_number &&
            !!form.availment_type;
    }

    return baseValid;
});

// No batch selection needed - auto-assigned based on district and capacity
const showBatchSelection = computed(() => {
    return false;
});

// Application Date Info
const applicationDateInfo = computed(() => {
    if (!props.applicationDate) return null;

    const fromDate = new Date(props.applicationDate.application_date_from);
    const toDate = new Date(props.applicationDate.application_date_to);

    return {
        from: fromDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }),
        to: toDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }),
        status: props.applicationDate.status,
        batch: props.applicationDate.batch,
        district: props.applicationDate.district,
    };
});

const availableAvailmentNumbers = computed(() => {
    // All SPES (both SHS and College) can have up to 4 availments total
    // Classification is just their current educational level, not a limit on availments
    return [
        { value: '1st Availment', label: '1st Availment' },
        { value: '2nd Availment', label: '2nd Availment' },
        { value: '3rd Availment', label: '3rd Availment' },
        { value: '4th Availment', label: '4th Availment' }
    ];
});

// ============================================================================
// FORM METHODS
// ============================================================================
const closeModal = () => {
    resetForm();
    emit('close');
};

const resetForm = () => {
    form.reset();
    fileName.value = '';
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const handleFileSelect = (event) => {
    const file = event.target.files[0];
    if (file) {
        // Check file extension
        const ext = file.name.toLowerCase().split('.').pop();
        const validExtensions = ['csv', 'xlsx', 'xls'];

        // Check MIME type
        const validMimeTypes = [
            'text/csv',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/octet-stream'
        ];

        if (validExtensions.includes(ext) || validMimeTypes.includes(file.type)) {
            form.file = file;
            fileName.value = file.name;
        } else {
            Swal.fire({
                title: 'Invalid File Type',
                text: 'Please select a CSV or Excel file (.csv, .xlsx, .xls).',
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay',
            });
            event.target.value = ''; // Clear the file input
        }
    }
};

const handleDrop = (event) => {
    event.preventDefault();
    dragOver.value = false;

    const files = event.dataTransfer.files;
    if (files.length > 0) {
        const file = files[0];
        // Check file extension
        const ext = file.name.toLowerCase().split('.').pop();
        const validExtensions = ['csv', 'xlsx', 'xls'];

        // Check MIME type
        const validMimeTypes = [
            'text/csv',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/octet-stream'
        ];

        if (validExtensions.includes(ext) || validMimeTypes.includes(file.type)) {
            form.file = file;
            fileName.value = file.name;
        } else {
            Swal.fire({
                title: 'Invalid File Type',
                text: 'Please select a CSV or Excel file (.csv, .xlsx, .xls).',
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay',
            });
        }
    }
};

const handleDragOver = (event) => {
    event.preventDefault();
    dragOver.value = true;
};

const handleDragLeave = () => {
    dragOver.value = false;
};

const removeFile = () => {
    form.file = null;
    fileName.value = '';
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const handleImport = () => {
    // Debug: Log form validation state
    console.log('=== FORM VALIDATION DEBUG ===');
    console.log('Form file:', form.file);
    console.log('Form batch:', form.batch);
    console.log('Form status:', form.status);
    console.log('Form availment_number:', form.availment_number);
    console.log('Form availment_type:', form.availment_type);
    console.log('Form availment_from:', form.availment_from);
    console.log('Form availment_to:', form.availment_to);
    console.log('isValidFile:', isValidFile.value);
    console.log('isFormValid:', isFormValid.value);
    console.log('Entity Type:', props.entityType);
    console.log('============================');

    if (!form.file) {
        Swal.fire({
            title: 'No File Selected',
            text: 'Please select a CSV file to import.',
            icon: 'warning',
            confirmButtonColor: '#f59e0b',
            confirmButtonText: 'Okay',
        });
        return;
    }

    // No batch validation needed - auto-assigned based on district and capacity

    // Validate scholar-specific fields
    if (props.entityType === 'scholar') {
        if (!form.availment_number || !form.availment_type) {
            Swal.fire({
                title: 'Required Fields Missing',
                text: 'Please fill in all required fields (Availment Type and Availment Number).',
                icon: 'warning',
                confirmButtonColor: '#f59e0b',
                confirmButtonText: 'Okay',
            });
            return;
        }
        // Status, availment_from, and availment_to are auto-filled from SPES batch
    }

    if (!isValidFile.value) {
        Swal.fire({
            title: 'Invalid File Type',
            text: 'Please select a valid CSV file.',
            icon: 'error',
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Okay',
        });
        return;
    }

    const entityName = props.entityType === 'scholar' ? 'SPES scholars' : 'applicants';
    const entityNameTitle = props.entityType === 'scholar' ? 'SPES Scholars' : 'Applicants';

    Swal.fire({
        title: `Import ${entityNameTitle}?`,
        text: `This will import ${entityName} from ${fileName.value}. Are you sure?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Import!'
    }).then((result) => {
        if (result.isConfirmed) {
            // Debug: Log form data before submission
            console.log('=== IMPORT DEBUG ===');
            console.log('Import Route:', props.importRoute);
            console.log('Generated Route URL:', route(props.importRoute));
            console.log('Entity Type:', props.entityType);
            console.log('Form Data:', {
                file: form.file,
                status: form.status,
                availment_number: form.availment_number,
                availment_type: form.availment_type,
                availment_from: form.availment_from,
                availment_to: form.availment_to
            });
            console.log('File Details:', {
                name: form.file?.name,
                size: form.file?.size,
                type: form.file?.type
            });
            console.log('==================');

            // Submit form with all data using proper Inertia method
            form.post(route(props.importRoute), {
                preserveScroll: true,
                forceFormData: true,
                onSuccess: (response) => {
                    Swal.fire({
                        title: 'Import Successful!',
                        text: `${entityNameTitle} have been imported successfully.`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    closeModal();
                },
                onError: (errors) => {
                    // Debug: Log detailed error information
                    console.log('=== IMPORT ERROR DEBUG ===');
                    console.log('Raw errors object:', errors);
                    console.log('Error type:', typeof errors);
                    console.log('Error keys:', Object.keys(errors || {}));
                    console.log('========================');

                    let errorMessage = `Failed to import ${entityName}.`;

                    // Check for specific error messages
                    if (errors.file) {
                        errorMessage = Array.isArray(errors.file) ? errors.file[0] : errors.file;
                    } else if (errors.import_error) {
                        errorMessage = Array.isArray(errors.import_error) ? errors.import_error[0] : errors.import_error;
                    } else if (errors.message) {
                        errorMessage = Array.isArray(errors.message) ? errors.message[0] : errors.message;
                    } else if (typeof errors === 'string') {
                        errorMessage = errors;
                    } else if (Object.keys(errors).length > 0) {
                        // Combine all error messages
                        const allErrors = [];
                        Object.keys(errors).forEach(key => {
                            if (Array.isArray(errors[key])) {
                                allErrors.push(...errors[key]);
                            } else {
                                allErrors.push(errors[key]);
                            }
                        });
                        errorMessage = allErrors.join('\n');
                    }

                    Swal.fire({
                        title: 'Import Failed',
                        text: errorMessage,
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                        confirmButtonText: 'Okay',
                    });

                    // Log error for debugging
                    console.error('Import error:', errors);
                }
            });
        }
    });
};

// ============================================================================
// WATCHERS
// ============================================================================
// No watcher needed - availment numbers are the same for both SHS and College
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
            <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[95vh] overflow-hidden">

                <!-- Modal Header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        Import {{ props.entityType === 'scholar' ? 'SPES' : 'Applicants' }}
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>



                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(90vh-120px)]">


                    <!-- Instructions -->
                    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-center mb-2">
                            <svg class="w-5 h-5 text-blue-600 mt-0.5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <h4 class="text-sm font-medium text-blue-900">Import Instructions:</h4>
                        </div>
                        <ul class="text-xs text-blue-800 space-y-1 mb-3 mt-4">
                            <li>• Upload a CSV or Excel file (.csv, .xlsx, .xls) with {{ props.entityType === 'scholar'
                                ? 'scholar' : 'applicant' }}
                                data</li>
                            <li>• File must include required columns</li>
                            <li>• First row must be column headers</li>
                            <li>• Duplicate entries will be skipped</li>
                        </ul>

                    </div>

                    <!-- Batch Selection (only shown if no currentBatch provided) -->
                    <div v-if="showBatchSelection" class="mb-4">
                        <Select id="batch" label="Batch" v-model="form.batch" placeholder="Select batch">
                            <option value="Batch 1">Batch 1</option>
                            <option value="Batch 2">Batch 2</option>
                            <option value="Batch 3">Batch 3</option>
                            <option value="Batch 4">Batch 4</option>
                            <option value="Batch 5">Batch 5</option>
                            <option value="Batch 6">Batch 6</option>
                            <option value="Batch 7">Batch 7</option>
                            <option value="Batch 8">Batch 8</option>
                        </Select>
                    </div>

                    <!-- Scholar-specific Fields -->
                    <div v-if="props.entityType === 'scholar'" class="space-y-4 mb-4">

                        <!-- Availment Type (Classification) -->
                        <Select id="availment_type" label="Classification" v-model="form.availment_type"
                            placeholder="Select classification">
                            <option value="SHS">SHS</option>
                            <option value="College">College</option>
                        </Select>

                        <!-- Availment Number (All SPES can have 1st-4th) -->
                        <Select id="availment_number" label="Availment Number " v-model="form.availment_number"
                            placeholder="Select availment number">
                            <option v-for="option in availableAvailmentNumbers" :key="option.value"
                                :value="option.value">
                                {{ option.label }}
                            </option>
                        </Select>
                    </div>

                    <!-- File Upload Area -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            CSV File
                        </label>

                        <!-- File Drop Zone -->
                        <div class="border-2 border-dashed rounded-lg p-6 text-center transition-colors" :class="{
                            'border-blue-400 bg-blue-50': dragOver,
                            'border-gray-300 bg-gray-50': !dragOver && !form.file,
                            'border-green-400 bg-green-50': form.file && isValidFile,
                            'border-red-400 bg-red-50': form.file && !isValidFile
                        }" @drop="handleDrop" @dragover="handleDragOver" @dragleave="handleDragLeave">
                            <input ref="fileInput" type="file" accept=".csv,.xlsx,.xls" class="hidden"
                                @change="handleFileSelect">

                            <div v-if="!form.file">
                                <svg class="w-12 h-12 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 48 48">
                                    <path
                                        d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <p class="text-gray-600 mb-2">Drop your CSV or Excel file here or</p>
                                <button type="button" @click="fileInput.click()"
                                    class="button-primary inline-flex items-center px-4 py-2 text-sm rounded-lg font-medium whitespace-nowrap">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                    </svg>
                                    Browse Files
                                </button>
                            </div>

                            <div v-else class="space-y-3">
                                <div class="flex items-center justify-center space-x-2">
                                    <svg v-if="isValidFile" class="w-8 h-8 text-green-600" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <svg v-else class="w-8 h-8 text-red-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="text-sm font-medium" :class="{
                                        'text-green-700': isValidFile,
                                        'text-red-700': !isValidFile
                                    }">
                                        {{ fileName }}
                                    </span>
                                </div>

                                <div v-if="!isValidFile" class="text-xs text-red-600">
                                    Invalid file type. Please select a CSV or Excel file (.csv, .xlsx, .xls).
                                </div>

                                <div class="flex space-x-2 justify-center">
                                    <button type="button" @click="fileInput.click()"
                                        class="text-xs px-3 py-1 bg-blue-100 text-blue-700 rounded hover:bg-blue-200">
                                        Change File
                                    </button>
                                    <button type="button" @click="removeFile"
                                        class="text-xs px-3 py-1 bg-red-100 text-red-700 rounded hover:bg-red-200">
                                        Remove
                                    </button>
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
                    <PrimaryButton @click="handleImport" :disabled="form.processing || !isFormValid"
                        class="rounded-lg text-sm font-medium px-5 py-2.5"
                        :class="{ 'opacity-50 cursor-not-allowed': form.processing || !isFormValid }">
                        <span v-if="form.processing">Importing...</span>
                        <span v-else>Import File</span>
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
