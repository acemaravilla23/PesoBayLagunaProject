<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MainTitle from '@/Components/Admin/MainTitle.vue';
import Search from '@/Components/ui/TableTools/Search.vue';
import ResetButton from '@/Components/ui/TableTools/ResetButton.vue';
import Entries from '@/Components/ui/TableTools/Entries.vue';
import ViewAs from '@/Components/ui/TableTools/ViewAs.vue';
import Filter from '@/Components/ui/TableTools/Filter.vue';
import Sort from '@/Components/ui/TableTools/Sort.vue';
import Pagination from '@/Components/ui/TableTools/Pagination.vue';
import Table from '@/Components/ui/Tables/Table.vue';
import TableHead from '@/Components/ui/Tables/TableHead.vue';
import TableData from '@/Components/ui/Tables/TableData.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import DeploymentDetailsModal from '@/Components/Modal/Deployment/DeploymentDetailsModal.vue';

import { ref, computed, watch } from 'vue';
import { router, Head, useForm } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';
import { Transition } from 'vue';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    deployments: Object,
    ongoingSpesBatch: Object,
    allSpesBatches: Array,
    undeployedCount: Number,
    perPage: String,
    status: String,
    search: String,
    sort: String,
    district: String,
    classification: String,
    spesBatch: String,
});

// ============================================================================
// REFS FOR FILTERS
// ============================================================================
const perPage = ref(props.perPage || '10');
const status = ref(props.status || 'Undeployed');
const search = ref(props.search || '');
const sort = ref(props.sort || 'recent');
const district = ref(props.district || 'All');
const classification = ref(props.classification || 'All');
// Default to the ongoing batch ID (treat "latest" as no explicit selection)
const spesBatch = ref(
    props.spesBatch && props.spesBatch !== 'latest'
        ? props.spesBatch
        : (props.ongoingSpesBatch
            ? props.ongoingSpesBatch.spes_batch_id.toString()
            : (props.allSpesBatches && props.allSpesBatches.length > 0
                ? props.allSpesBatches[0].spes_batch_id.toString()
                : ''))
);

// ============================================================================
// TABLE SELECTION
// ============================================================================
const selectedDeploymentIds = ref(new Set());
const checkAll = ref(false);
const isAllPageSelection = ref(false);

// ============================================================================
// MODAL STATE
// ============================================================================
const showDeployModal = ref(false);
const deploymentType = ref('individual'); // Only individual deployment now
const selectedSpesList = ref([]);

// Deployment Details Modal
const showDetailsModal = ref(false);
const selectedDeployment = ref(null);

const deploymentForm = useForm({
    spes_ids: [],
    availment_ids: [],
    district: '',
    org_id: null,
    // Combined Organization & Position Details
    org_name: '',
    org_type: '',
    contact_person: '',
    contact_number: '',
    org_address: '',
    position_title: '',
    department: '',
    start_date: '',
    end_date: '',
    work_schedule: '',
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const selectedBatch = computed(() => {
    if (!props.allSpesBatches) return null;
    return props.allSpesBatches.find(batch => batch.spes_batch_id.toString() === spesBatch.value);
});

const allChecked = computed(() => {
    if (!props.deployments?.data || props.deployments.data.length === 0) {
        return false;
    }
    return props.deployments.data.every(deployment =>
        selectedDeploymentIds.value.has(deployment.deployment_id)
    );
});

const someChecked = computed(() => {
    if (!props.deployments?.data) return false;
    return props.deployments.data.some(deployment =>
        selectedDeploymentIds.value.has(deployment.deployment_id)
    ) && !allChecked.value;
});

const selectedCount = computed(() => {
    return selectedDeploymentIds.value.size;
});

const hasSpesBatch = computed(() => {
    return props.ongoingSpesBatch !== null;
});

const selectedBatchDisplay = computed(() => {
    if (!spesBatch.value || !props.allSpesBatches) return '';
    const batch = props.allSpesBatches.find(b => b.spes_batch_id.toString() === spesBatch.value);
    return batch ? batch.spes_batch : '';
});

// ============================================================================
// UPDATE TABLE
// ============================================================================
const updateTable = () => {
    router.get(route('deployment_management'), {
        perPage: perPage.value,
        status: status.value,
        search: search.value,
        sort: sort.value,
        district: district.value,
        classification: classification.value,
        spesBatch: spesBatch.value,
    }, { preserveState: true, preserveScroll: true });
};

const refreshTableHard = () => {
    router.get(route('deployment_management'), {
        perPage: perPage.value,
        status: status.value,
        search: search.value,
        sort: sort.value,
        district: district.value,
        classification: classification.value,
        spesBatch: spesBatch.value,
    }, { preserveState: false, preserveScroll: true, replace: true });
};

const searchTable = debounce(() => {
    updateTable();
}, 500);

const goToPage = (url) => {
    if (url) {
        router.get(url, {
            perPage: perPage.value,
            status: status.value,
            search: search.value,
            sort: sort.value,
            district: district.value,
            classification: classification.value,
            spesBatch: spesBatch.value,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const resetFilters = () => {
    router.get(route('deployment_management'), {
        search: '',
        perPage: '10',
        status: 'Undeployed',
        sort: 'recent',
        district: 'All',
        classification: 'All',
        spesBatch: props.ongoingSpesBatch ? props.ongoingSpesBatch.spes_batch_id.toString() : (props.allSpesBatches && props.allSpesBatches.length > 0 ? props.allSpesBatches[0].spes_batch_id.toString() : ''),
    }, { preserveScroll: true });
};

// ============================================================================
// SELECTION MANAGEMENT
// ============================================================================
const clearAllSelections = () => {
    selectedDeploymentIds.value.clear();
    checkAll.value = false;
    isAllPageSelection.value = false;
};

const toggleSelection = (deploymentId) => {
    if (selectedDeploymentIds.value.has(deploymentId)) {
        selectedDeploymentIds.value.delete(deploymentId);
    } else {
        selectedDeploymentIds.value.add(deploymentId);
    }
};

const handleRowClick = (event, deploymentId) => {
    if (event.target.tagName === 'INPUT' ||
        event.target.tagName === 'A' ||
        event.target.tagName === 'BUTTON' ||
        event.target.closest('a') ||
        event.target.closest('button')) {
        return;
    }
    toggleSelection(deploymentId);
};

const handleCheckboxChange = (event, deploymentId) => {
    if (event.target.checked) {
        selectedDeploymentIds.value.add(deploymentId);
    } else {
        selectedDeploymentIds.value.delete(deploymentId);
    }
};

const handleCheckAllChange = (event) => {
    checkAll.value = event.target.checked;

    if (!isAllPageSelection.value) {
        if (props.deployments?.data) {
            if (event.target.checked) {
                props.deployments.data.forEach(deployment => {
                    selectedDeploymentIds.value.add(deployment.deployment_id);
                });
            } else {
                props.deployments.data.forEach(deployment => {
                    selectedDeploymentIds.value.delete(deployment.deployment_id);
                });
            }
        }
    }
};

// ============================================================================
// DEPLOYMENT FUNCTIONS
// ============================================================================
const deploySelected = () => {
    if (selectedDeploymentIds.value.size === 0) return;

    // Get selected SPES from the current page
    const selectedSpes = props.deployments.data.filter(deployment =>
        selectedDeploymentIds.value.has(deployment.deployment_id)
    );

    // Open deploy modal with selected SPES
    selectedSpesList.value = selectedSpes.map(deployment => ({
        spes_id: deployment.spes_id,
        availment_id: deployment.availment_id,
        spes_id_no: deployment.spes_id_no,
        firstname: deployment.firstname,
        lastname: deployment.lastname,
        middle: deployment.middle,
        district: deployment.district,
        availment_label: deployment.availment_label
    }));

    deploymentType.value = 'selected';
    showDeployModal.value = true;
    deploymentForm.reset();

    // Set district based on the first selected SPES
    deploymentForm.district = selectedSpesList.value[0]?.district || '';
};

const openDeployModal = () => {
    deploymentType.value = 'individual';
    showDeployModal.value = true;
    deploymentForm.reset();

    // Auto-fill dates from selected SPES batch
    if (selectedBatch.value) {
        deploymentForm.start_date = selectedBatch.value.start_date;
        deploymentForm.end_date = selectedBatch.value.end_date;
    }
};

const closeDeployModal = () => {
    showDeployModal.value = false;
    deploymentForm.reset();
    selectedSpesList.value = [];
};

// ============================================================================
// DEPLOYMENT DETAILS FUNCTIONS
// ============================================================================
const openDeploymentDetails = (deployment) => {
    selectedDeployment.value = deployment;
    showDetailsModal.value = true;
};

const closeDeploymentDetails = () => {
    showDetailsModal.value = false;
    selectedDeployment.value = null;
};

const submitDeployment = () => {
    if (selectedSpesList.value.length === 0) {
        Swal.fire({
            title: 'No SPES Selected',
            text: 'Please select at least one SPES to deploy.',
            icon: 'warning',
            confirmButtonColor: '#ef4444',
        });
        return;
    }

    // Validate required fields
    if (!deploymentForm.org_name || !deploymentForm.org_type || !deploymentForm.position_title) {
        Swal.fire({
            title: 'Required Fields Missing',
            text: 'Please fill in Organization Name, Organization Type, and Position Title.',
            icon: 'warning',
            confirmButtonColor: '#f59e0b',
        });
        return;
    }


    // Validate date range if both dates are provided
    if (deploymentForm.start_date && deploymentForm.end_date) {
        if (new Date(deploymentForm.start_date) >= new Date(deploymentForm.end_date)) {
            Swal.fire({
                title: 'Invalid Date Range',
                text: 'End date must be after start date.',
                icon: 'warning',
                confirmButtonColor: '#f59e0b',
            });
            return;
        }
    }

    deploymentForm.spes_ids = selectedSpesList.value.map(spes => spes.spes_id);
    deploymentForm.availment_ids = selectedSpesList.value.map(spes => spes.availment_id);

    Swal.fire({
        title: 'Deploy SPES?',
        text: `This will deploy ${selectedSpesList.value.length} SPES to the specified position.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Deploy!'
    }).then((result) => {
        if (result.isConfirmed) {
            deploymentForm.post(route('deployment_management.deploy'), {
                preserveScroll: true,
                onSuccess: (page) => {
                    // Check for errors in flash messages
                    if (page.props.flash?.error) {
                        Swal.fire({
                            title: 'Deployment Failed',
                            text: page.props.flash.error,
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Success!',
                        text: `${selectedSpesList.value.length} SPES deployed successfully.`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                    });
                    closeDeployModal();
                    clearAllSelections();
                    // Refresh the page to show updated deployment data
                    updateTable();
                },
                onError: (errors) => {
                    console.error('Deployment errors:', errors);
                    let errorMessage = 'Failed to deploy SPES. Please check the form and try again.';

                    // Extract specific error messages
                    if (errors.message) {
                        errorMessage = errors.message;
                    } else if (Object.keys(errors).length > 0) {
                        const firstError = Object.values(errors)[0];
                        errorMessage = Array.isArray(firstError) ? firstError[0] : firstError;
                    }

                    Swal.fire({
                        title: 'Error!',
                        text: errorMessage,
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                    });
                }
            });
        }
    });
};

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================
const isValidEmail = (email) => {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
};

// ============================================================================
// BULK ACTIONS
// ============================================================================
const bulkComplete = () => {
    if (selectedDeploymentIds.value.size === 0) return;

    Swal.fire({
        title: 'Complete Selected Deployments?',
        text: `This will mark ${selectedDeploymentIds.value.size} selected deployment(s) as completed.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Complete!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('deployment_management.bulk.complete'), {
                ids: Array.from(selectedDeploymentIds.value)
            }, {
                preserveScroll: true,
                preserveState: false,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Completed!',
                        text: `${selectedDeploymentIds.value.size} deployment(s) completed successfully.`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                    });
                    clearAllSelections();
                    refreshTableHard();
                },
                onError: (errors) => {
                    const errorMessage = errors?.ids?.[0] || 'Failed to complete selected deployments.';
                    Swal.fire({
                        title: 'Error!',
                        text: errorMessage,
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                    });
                }
            });
        }
    });
};

// ============================================================================
// WATCHERS
// ============================================================================
// Set default SPES batch when component mounts or when ongoingSpesBatch changes
watch(() => props.ongoingSpesBatch, (newBatch) => {
    if (newBatch && (!spesBatch.value || spesBatch.value === 'latest')) {
        spesBatch.value = newBatch.spes_batch_id.toString();
    }
}, { immediate: true });
watch(() => Array.from(selectedDeploymentIds.value), () => {
    if (props.deployments?.data) {
        const allCurrentPageSelected = props.deployments.data.every(deployment =>
            selectedDeploymentIds.value.has(deployment.deployment_id)
        );

        checkAll.value = allCurrentPageSelected;

        if (!allCurrentPageSelected) {
            isAllPageSelection.value = false;
        }
    }
}, { deep: true });

watch(() => props.deployments?.current_page, () => {
    if (props.deployments?.data) {
        checkAll.value = props.deployments.data.every(deployment =>
            selectedDeploymentIds.value.has(deployment.deployment_id)
        );
    }
}, { immediate: true });

// Set default SPES batch value when component mounts or when allSpesBatches changes
watch(() => props.allSpesBatches, (newBatches) => {
    if (newBatches && newBatches.length > 0 && (!spesBatch.value || spesBatch.value === 'latest')) {
        // Set to ongoing batch if available, otherwise first batch
        const defaultBatchId = props.ongoingSpesBatch ? props.ongoingSpesBatch.spes_batch_id.toString() : newBatches[0].spes_batch_id.toString();
        spesBatch.value = defaultBatchId;
    }
}, { immediate: true });
</script>

<template>
    <Head title="PESO | Deployment Management"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Deployment Management" subtitle="Manage SPES deployments to organizations and positions." />

                <!-- SPES Batch Display & Deployment Actions -->
                <div class="flex items-center space-x-4 mb-3 md:mb-0 ml-2">



                    <!-- SPES Batch Filter -->
                    <div class="flex items-center space-x-2">
                        <label for="spes-batch" class="text-xs md:text-sm font-medium text-gray-700 whitespace-nowrap">SPES Batch:</label>
                        <select v-model="spesBatch" @change="updateTable" id="spes-batch"
                            class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-40">
                            <option v-for="batch in allSpesBatches" :key="batch.spes_batch_id" :value="batch.spes_batch_id.toString()">
                                {{ batch.spes_batch }}
                            </option>
                        </select>

                        <!-- District Filter beside SPES Batch -->
                        <label for="district-filter" class="text-xs md:text-sm font-medium text-gray-700">District:</label>
                        <select id="district-filter" name="district" v-model="district" @change="updateTable"
                            class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-32 cursor-pointer bg-white border border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                            <option value="All">All District</option>
                            <option value="Local">Local</option>
                            <option value="Provincial">Provincial</option>
                        </select>
                    </div>

                </div>
            </div>

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

                <!-- Table Controls -->
                <div class="flex items-center justify-between flex-wrap space-x-2">
                    <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                        <span class="text-sm font-medium text-gray-400">{{ selectedCount }} item(s) selected</span>

                        <!-- Bulk Action Buttons -->
                        <div v-if="selectedCount > 0" class="flex space-x-2">
                            <button @click="deploySelected" v-if="status === 'Undeployed'"
                                class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                Deploy SPES
                            </button>
                            <button @click="bulkComplete" v-if="status === 'Deployed'"
                                class="text-xs font-medium px-2 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">
                                Complete Selected
                            </button>
                            <button @click="clearAllSelections"
                                class="text-xs font-medium px-2 py-1 bg-gray-100 text-gray-800 rounded hover:bg-gray-200">
                                Clear Selection
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 flex-wrap">
                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                            <Search v-model="search" @search="searchTable" />
                            <ResetButton @reset="resetFilters" />
                            <Entries v-model="perPage" @change="updateTable" />
                        </div>

                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                            <Filter name="status" v-model="status" @change="updateTable">
                                <option value="All">All Status</option>
                                <option value="Undeployed">Undeployed</option>
                                <option value="Deployed">Deployed</option>
                                <option value="Completed">Completed</option>
                            </Filter>

                            <Filter name="district" v-model="district" @change="updateTable">
                                <option value="All">All Districts</option>
                                <option value="Local">Local</option>
                                <option value="Provincial">Provincial</option>
                            </Filter>


                            <Sort name="sort" v-model="sort" @change="updateTable">
                                <option value="recent">Sort By</option>
                                <option value="recent">Recent</option>
                                <option value="oldest">Oldest</option>
                                <option value="lastname_asc">Lastname (A-Z)</option>
                                <option value="lastname_desc">Lastname (Z-A)</option>
                                <option value="spes_id_asc">SPES ID (0-9)</option>
                                <option value="spes_id_desc">SPES ID (9-0)</option>
                            </Sort>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <Table>
                    <template #headers>
                        <tr>
                            <th scope="col" class="px-4 py-3">
                                <div class="flex items-center">
                                    <input id="checkbox-all" type="checkbox" :checked="allChecked"
                                        :indeterminate.prop="someChecked" @change="handleCheckAllChange"
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </th>
                            <TableHead class="!px-2">No</TableHead>
                            <TableHead>SPES ID</TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Availment</TableHead>
                            <TableHead>Position</TableHead>
                            <TableHead>District</TableHead>
                            <TableHead>Start Date</TableHead>
                            <TableHead>End Date</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Actions</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-for="(deployment, index) in deployments.data" :key="deployment.deployment_id"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item cursor-pointer"
                            :class="{ 'bg-blue-100': selectedDeploymentIds.has(deployment.deployment_id) }"
                            @click="handleRowClick($event, deployment.deployment_id)">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <input :id="'checkbox-' + deployment.deployment_id" type="checkbox"
                                        :checked="selectedDeploymentIds.has(deployment.deployment_id)"
                                        @change="handleCheckboxChange($event, deployment.deployment_id)" @click.stop
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500">
                                </div>
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (deployments.current_page - 1) * deployments.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900 font-semibold">
                                {{ deployment.spes_id_no }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                {{ deployment.lastname }}, {{ deployment.firstname }}
                                {{ deployment.middle ? deployment.middle.charAt(0) + '.' : '' }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ deployment.availment_label }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ deployment.position_title || 'N/A' }}
                            </TableData>
                            <TableData>
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-purple-100 text-purple-800': deployment.district === 'Local',
                                    'bg-blue-100 text-blue-800': deployment.district === 'Provincial'
                                }">
                                    {{ deployment.district }}
                                </span>
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ deployment.start_date ? new Date(deployment.start_date).toLocaleDateString() : 'N/A' }}
                            </TableData>
                            <TableData class="whitespace-nowrap">
                                {{ deployment.end_date ? new Date(deployment.end_date).toLocaleDateString() : 'N/A' }}
                            </TableData>
                            <td class="px-4 py-3">
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md" :class="{
                                    'bg-blue-100 text-blue-800': deployment.deployment_status === 'Deployed',
                                    'bg-green-100 text-green-800': deployment.deployment_status === 'Completed',
                                    'bg-orange-100 text-orange-800': deployment.deployment_status === 'Undeployed'
                                }">
                                    {{ deployment.deployment_status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 flex items-center space-x-2">
                                <button @click.stop="openDeploymentDetails(deployment)"
                                    class="text-xs font-medium text-blue-600 hover:underline hover:text-blue-600">
                                    View Details
                                </button>
                            </td>
                        </tr>
                    </template>
                </Table>

                <Pagination :prev-page-url="deployments.prev_page_url"
                    :next-page-url="deployments.next_page_url" :from="deployments.from" :to="deployments.to"
                    :total="deployments.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>

    <!-- Deploy Modal - Background Overlay -->
    <Transition name="fade">
        <div v-if="showDeployModal" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeDeployModal"></div>
    </Transition>

    <!-- Deploy Modal -->
    <Transition name="modal">
        <div v-if="showDeployModal"
            class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto pointer-events-none">
            <div class="relative bg-white rounded-lg shadow-lg max-w-4xl w-full max-h-[90vh] overflow-hidden pointer-events-auto">

                <!-- Modal Header -->
                <ModalHeader>
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">
                            Deploy SPES - {{ deploymentType === 'local' ? 'Local District' : deploymentType === 'provincial' ? 'Provincial District' : deploymentType === 'selected' ? 'Selected' : 'Individual' }}
                        </h3>
                        <p class="text-sm text-gray-600 mt-1">{{ selectedSpesList.length }} SPES {{ deploymentType === 'selected' ? 'selected' : 'available' }}</p>
                    </div>
                    <CloseButton @click="closeDeployModal"></CloseButton>
                </ModalHeader>

                <!-- Modal Body -->
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <form @submit.prevent="submitDeployment" class="space-y-6">
                <!-- Deployment Details Section -->
                <div class="border-b border-gray-200 pb-4 mb-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="input-label text-xs">Organization Name <span class="text-red-500">*</span></label>
                            <input v-model="deploymentForm.org_name" type="text" required
                                class="input-field py-2.5 text-sm rounded-md w-full" placeholder="Enter organization name">
                        </div>

                        <div>
                            <label class="input-label text-xs">Organization Type <span class="text-red-500">*</span></label>
                            <select v-model="deploymentForm.org_type" required class="input-field py-2.5 text-sm rounded-md w-full">
                                <option value="">Select organization type</option>
                                <option value="Government">Government</option>
                                <option value="Private">Private</option>
                                <option value="NGO">NGO</option>
                                <option value="School">School</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>


                        <div>
                            <label class="input-label text-xs">Position Title <span class="text-red-500">*</span></label>
                            <input v-model="deploymentForm.position_title" type="text" required
                                class="input-field py-2.5 text-sm rounded-md w-full" placeholder="Enter position title">
                        </div>

                        <div>
                            <label class="input-label text-xs">Department</label>
                            <input v-model="deploymentForm.department" type="text"
                                class="input-field py-2.5 text-sm rounded-md w-full" placeholder="Enter department">
                        </div>


                        <div>
                            <label class="input-label text-xs">Supervisor Name</label>
                            <input v-model="deploymentForm.contact_person" type="text"
                                class="input-field py-2.5 text-sm rounded-md w-full" placeholder="Enter supervisor name">
                        </div>

                        <div>
                            <label class="input-label text-xs">Supervisor Contact Number</label>
                            <input v-model="deploymentForm.contact_number" type="text"
                                class="input-field py-2.5 text-sm rounded-md w-full" placeholder="Enter supervisor contact number">
                        </div>

                        <div class="md:col-span-2">
                            <label class="input-label text-xs">Address</label>
                            <textarea v-model="deploymentForm.org_address" rows="2"
                                class="input-field py-2.5 text-sm rounded-md w-full"
                                placeholder="Enter organization address"></textarea>
                        </div>

                        <div>
                            <label class="input-label text-xs">Start Date</label>
                            <input v-model="deploymentForm.start_date" type="date"
                                class="input-field py-2.5 text-sm rounded-md w-full">
                        </div>

                        <div>
                            <label class="input-label text-xs">End Date</label>
                            <input v-model="deploymentForm.end_date" type="date"
                                class="input-field py-2.5 text-sm rounded-md w-full">
                        </div>

                        <div class="md:col-span-2">
                            <label class="input-label text-xs">Work Schedule</label>
                            <textarea v-model="deploymentForm.work_schedule" rows="2"
                                class="input-field py-2.5 text-sm rounded-md w-full"
                                placeholder="Enter work schedule (e.g., Monday-Friday, 8:00 AM - 5:00 PM)"></textarea>
                        </div>
                    </div>
                </div>

                <!-- SPES List -->
                <div class=" pt-4">
                    <h4 class="text-sm font-semibold text-gray-700 mb-2">SPES to be Deployed ({{ selectedSpesList.length }})</h4>
                    <div class="max-h-60 overflow-y-auto border rounded-md">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">SPES ID</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Name</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Availment</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">District</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="spes in selectedSpesList" :key="spes.spes_id">
                                    <td class="px-4 py-2 text-xs">{{ spes.spes_id_no }}</td>
                                    <td class="px-4 py-2 text-xs">{{ spes.lastname }}, {{ spes.firstname }}</td>
                                    <td class="px-4 py-2 text-xs">{{ spes.availment_label }}</td>
                                    <td class="px-4 py-2 text-xs">{{ spes.district }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <button type="button" @click="closeDeployModal"
                            class="button-secondary px-4 py-2 text-sm rounded-lg font-medium">
                            Cancel
                        </button>
                        <button type="submit" :disabled="deploymentForm.processing"
                            class="button-primary px-4 py-2 text-sm rounded-lg font-medium">
                            <span v-if="deploymentForm.processing">Deploying...</span>
                            <span v-else>Deploy {{ selectedSpesList.length }} SPES</span>
                        </button>
                    </div>
                    </form>
                </div>
            </div>
        </div>
    </Transition>

    <!-- Deployment Details Modal -->
    <DeploymentDetailsModal
        :is-open="showDetailsModal"
        :deployment="selectedDeployment"
        @close="closeDeploymentDetails" />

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
