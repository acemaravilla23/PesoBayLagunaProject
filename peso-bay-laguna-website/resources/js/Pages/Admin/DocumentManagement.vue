<script setup>
// ============================================================================
// IMPORTS
// ============================================================================
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MainTitle from '@/Components/Admin/MainTitle.vue';
import Search from '@/Components/ui/TableTools/Search.vue';
import ResetButton from '@/Components/ui/TableTools/ResetButton.vue';
import Entries from '@/Components/ui/TableTools/Entries.vue';
import Pagination from '@/Components/ui/TableTools/Pagination.vue';
import Table from '@/Components/ui/Tables/Table.vue';
import TableHead from '@/Components/ui/Tables/TableHead.vue';
import TableData from '@/Components/ui/Tables/TableData.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import ScholarHeader from '@/Components/Modal/Components/ScholarHeader.vue';

import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    documents: Object,
    batches: Array,
    ongoingBatch: Object,
    filters: Object,
});

// ============================================================================
// FILTERS & STATE
// ============================================================================
const search = ref(props.filters.search || '');
const perPage = ref(props.filters.perPage || '10');
const spesBatchId = ref(props.filters.spes_batch_id || 'All');
const ownerType = ref(props.filters.owner_type || 'All');
const statusFilter = ref(props.filters.status_filter || 'Pending');
const selectedDocIds = ref(new Set());
const bulkVerifying = ref(false);
const bulkRejecting = ref(false);
const sendingAlerts = ref(false);
const showDetailsModal = ref(false);
const selectedGroup = ref(null);

const selectedCount = computed(() => selectedDocIds.value.size);

const ownerLabel = (t) => (t === 'Applicant' ? 'Applicant' : (t === 'SPES' ? 'SPES' : '---'));

const getLovDoc = (group) => {
    const list = group?.documents || [];
    return list.find(d => d.document_type === 'letter_of_verification') || null;
};

const canSelectGroup = (group) => {
    const lov = getLovDoc(group);
    const id = Number(lov?.spes_document_id);
    return !!(lov && Number.isFinite(id) && lov.captured_document);
};

const toggleDoc = () => { };

const toggleGroup = (group) => {
    const lov = getLovDoc(group);
    const id = Number(lov?.spes_document_id);
    if (!Number.isFinite(id)) return;
    if (!lov?.captured_document) return;
    const next = new Set(selectedDocIds.value);
    if (next.has(id)) next.delete(id);
    else next.add(id);
    selectedDocIds.value = next;
};

const toggleAllOnPage = () => {
    const pageGroups = props.documents?.data || [];
    const selectableIds = pageGroups
        .map(g => {
            const lov = getLovDoc(g);
            const id = Number(lov?.spes_document_id);
            if (!Number.isFinite(id)) return null;
            if (!lov?.captured_document) return null;
            return id;
        })
        .filter(v => v !== null);

    const next = new Set(selectedDocIds.value);
    const anyNotSelected = selectableIds.some(id => !next.has(id));
    if (anyNotSelected) {
        selectableIds.forEach(id => next.add(id));
    } else {
        selectableIds.forEach(id => next.delete(id));
    }
    selectedDocIds.value = next;
};

const clearSelection = () => {
    selectedDocIds.value = new Set();
};

const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const bulkVerify = async () => {
    if (selectedCount.value === 0 || bulkVerifying.value) return;
    const result = await Swal.fire({
        title: 'Verify selected documents?',
        text: `Verify ${selectedCount.value} selected document(s).`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Verify',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#2563EB',
    });
    if (!result.isConfirmed) return;

    bulkVerifying.value = true;
    try {
        const ids = Array.from(selectedDocIds.value);
        const res = await fetch(route('admin.document.bulk_verify'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrf(),
            },
            body: JSON.stringify({ spes_document_ids: ids }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data?.success !== true) {
            throw new Error(data?.message || data?.error || 'Failed to verify documents');
        }
        await Swal.fire({
            title: 'Verified',
            text: `${data?.data?.verified_count ?? ids.length} document(s) verified.`,
            icon: 'success',
            confirmButtonColor: '#2563EB',
        });
        clearSelection();
        updateTable();
    } catch (e) {
        await Swal.fire({
            title: 'Error',
            text: e?.message || 'Failed to verify documents',
            icon: 'error',
            confirmButtonColor: '#EF4444',
        });
    } finally {
        bulkVerifying.value = false;
    }
};

const bulkReject = async () => {
    if (selectedCount.value === 0 || bulkRejecting.value) return;
    const result = await Swal.fire({
        title: 'Reject selected documents?',
        text: `Reject ${selectedCount.value} selected document(s). The user will be notified to comply and re-upload.`,
        icon: 'warning',
        input: 'textarea',
        inputLabel: 'Reason',
        inputPlaceholder: 'State the reason for rejection...',
        inputAttributes: {
            maxlength: 1000,
        },
        showCancelButton: true,
        confirmButtonText: 'Reject',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#DC2626',
        preConfirm: (v) => {
            const reason = (v || '').toString().trim();
            if (!reason) {
                Swal.showValidationMessage('Reason is required');
                return false;
            }
            return reason;
        },
    });
    if (!result.isConfirmed) return;

    bulkRejecting.value = true;
    try {
        const ids = Array.from(selectedDocIds.value);
        const reason = (result.value || '').toString().trim();
        const res = await fetch(route('admin.document.bulk_reject'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrf(),
            },
            body: JSON.stringify({ spes_document_ids: ids, reason }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data?.success !== true) {
            throw new Error(data?.message || data?.error || 'Failed to reject documents');
        }
        await Swal.fire({
            title: 'Rejected',
            text: `${data?.data?.rejected_count ?? ids.length} document(s) rejected.`,
            icon: 'success',
            confirmButtonColor: '#2563EB',
        });
        clearSelection();
        updateTable();
    } catch (e) {
        await Swal.fire({
            title: 'Error',
            text: e?.message || 'Failed to reject documents',
            icon: 'error',
            confirmButtonColor: '#EF4444',
        });
    } finally {
        bulkRejecting.value = false;
    }
};

const sendLovAlerts = async () => {
    if (sendingAlerts.value) return;
    const result = await Swal.fire({
        title: 'Send alert?',
        text: 'Send a reminder to users who have not submitted their Letter of Verification.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Send',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#DC2626',
    });
    if (!result.isConfirmed) return;

    sendingAlerts.value = true;
    try {
        const res = await fetch(route('admin.document.send_lov_alerts'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrf(),
            },
            body: JSON.stringify({ spes_batch_id: props.ongoingBatch?.spes_batch_id || null }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data?.success !== true) {
            throw new Error(data?.message || data?.error || 'Failed to send alerts');
        }
        await Swal.fire({
            title: 'Sent',
            text: `Alert sent to ${data?.data?.alerted_count ?? 0} user(s).`,
            icon: 'success',
            confirmButtonColor: '#2563EB',
        });
    } catch (e) {
        await Swal.fire({
            title: 'Error',
            text: e?.message || 'Failed to send alerts',
            icon: 'error',
            confirmButtonColor: '#EF4444',
        });
    } finally {
        sendingAlerts.value = false;
    }
};

// ============================================================================
// TABLE ACTIONS
// ============================================================================
const updateTable = () => {
    router.get(route('admin.document.schools'), {
        search: search.value,
        perPage: perPage.value,
        spes_batch_id: spesBatchId.value,
        owner_type: ownerType.value,
        status_filter: statusFilter.value,
    }, { preserveState: true, preserveScroll: true });
};

const searchTable = debounce(() => {
    updateTable();
}, 500);

// ============================================================================
// FILTER ACTIONS
// ============================================================================
const resetFilters = () => {
    search.value = '';
    perPage.value = '10';
    spesBatchId.value = props.ongoingBatch?.spes_batch_id || 'All';
    ownerType.value = 'All';
    statusFilter.value = 'Pending';
    clearSelection();
    updateTable();
};

const goToPage = (url) => {
    if (url) {
        router.get(url, {
            search: search.value,
            perPage: perPage.value,
            spes_batch_id: spesBatchId.value,
            owner_type: ownerType.value,
            status_filter: statusFilter.value,
        }, { preserveState: true, preserveScroll: true });
    }
};

const getDocTypeLabel = (type) => {
    const types = {
        '1st_sem_regform': '1st Sem Registration Form',
        '2nd_sem_regform': '2nd Sem Registration Form',
        '1st_sem_cog': '1st Sem Copy of Grades',
        'brgy_indigency': 'Barangay Indigency',
        'letter_of_verification': 'Letter of Verification'
    };
    return types[type] || type;
};

const formatDate = (date) => {
    if (!date) return '---';
    return new Date(date).toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getOcrResultLabel = (documentType, confidenceScore) => {
    if (documentType === 'letter_of_verification') return '-';
    const score = Number(confidenceScore);
    if (Number.isNaN(score)) return '---';
    if (score >= 91) return 'High Confidence';
    if (score >= 75) return 'Medium Confidence';
    return 'Low Confidence';
};

const getResultBadge = (results) => {
    if (!results) return { label: 'Pending', className: 'bg-gray-100 text-gray-700' };
    if (results === 'High Confidence') return { label: 'Verified', className: 'bg-green-100 text-green-800' };
    if (results === 'Medium Confidence') return { label: results, className: 'bg-yellow-100 text-yellow-800' };
    if (results === 'Low Confidence') return { label: results, className: 'bg-red-100 text-red-800' };
    if (results === 'Rejected') return { label: 'Rejected', className: 'bg-red-100 text-red-800' };
    return { label: results, className: 'bg-gray-100 text-gray-700' };
};

const openDetails = (group) => {
    selectedGroup.value = group;
    showDetailsModal.value = true;
};

const closeDetails = () => {
    showDetailsModal.value = false;
    selectedGroup.value = null;
};
</script>

<template>
    <Head title="PESO | Document Management" />

    <AdminLayout>
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Document Management" subtitle="Manage submitted GoScan documents." />

                <div class="flex items-center space-x-4 mb-3 md:mb-0 ml-2">
                    <div class="flex items-center space-x-2">
                        <label class="text-xs md:text-sm font-medium text-gray-700">SPES Batch:</label>
                        <input readonly :value="ongoingBatch?.spes_batch || 'No Batch'" type="text"
                            placeholder="SPES-AY-2025"
                            class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-40 cursor-not-allowed bg-gray-50">
                    </div>
                    <div class="flex items-center space-x-2">
                        <label class="text-xs md:text-sm font-medium text-gray-700">Type:</label>
                        <select v-model="ownerType" @change="updateTable"
                            class="px-3 py-2 text-xs rounded-sm md:text-sm md:rounded-md button-dropdown w-32 cursor-pointer bg-white border border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                            <option value="All">All</option>
                            <option value="SPES">SPES</option>
                            <option value="Applicant">Applicant</option>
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
                        <div v-if="selectedCount > 0" class="flex space-x-2">
                            <button type="button"
                                class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200 disabled:opacity-50 disabled:cursor-not-allowed"
                                :disabled="bulkVerifying"
                                @click="bulkVerify">
                                Verify
                            </button>
                            <button type="button"
                                class="text-xs font-medium px-2 py-1 bg-red-100 text-red-800 rounded hover:bg-red-200 disabled:opacity-50 disabled:cursor-not-allowed"
                                :disabled="bulkRejecting"
                                @click="bulkReject">
                                Reject
                            </button>
                            <button type="button"
                                class="text-xs font-medium px-2 py-1 bg-gray-100 text-gray-800 rounded hover:bg-gray-200"
                                @click="clearSelection">
                                Clear Selection
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 flex-wrap">
                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                            <Search v-model="search" @search="searchTable" />

                            <ResetButton @reset="resetFilters" />
                            <Entries v-model="perPage" @change="updateTable" />
                            <select v-model="statusFilter" @change="updateTable"
                                class="px-3 py-2 text-xs rounded-sm button-dropdown w-32 cursor-pointer bg-white border border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                                <option value="Pending">Pending</option>
                                <option value="Rejected">Rejected</option>
                                <option value="Approved">Approved</option>
                            </select>
                        </div>
                        <div class="flex items-center space-x-2 w-full sm:w-auto mb-4 sm:mb-0">
                            <!-- Send Alert (LoV)
                            <button type="button"
                                class="text-xs font-medium px-3 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                :disabled="sendingAlerts"
                                @click="sendLovAlerts">
                                Send Alert (LoV)
                            </button> -->
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <Table>
                    <template #headers>
                        <tr>
                            <th scope="col" class="px-4 py-3">
                                <div class="flex items-center">
                                    <input type="checkbox"
                                        class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500"
                                        @change="toggleAllOnPage">
                                </div>
                            </th>
                            <TableHead class="!px-2">No.</TableHead>
                            <TableHead>Full Name</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Letter of Verification</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Verified By</TableHead>
                            <TableHead>Verified At</TableHead>
                            <TableHead>Details</TableHead>
                        </tr>
                    </template>

                    <template #body>
                        <tr v-if="false" v-for="(group, index) in documents.data" :key="group.group_key"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item">
                            <td class="px-4 py-3">
                                <input type="checkbox"
                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500 disabled:opacity-50"
                                    :disabled="!canSelectGroup(group)"
                                    :checked="(() => { const lov = getLovDoc(group); const id = Number(lov?.spes_document_id); return Number.isFinite(id) && selectedDocIds.has(id); })()"
                                    @change.stop="toggleGroup(group)">
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (documents.current_page - 1) * documents.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                <span class="font-semibold">{{ group.lastname }},</span> {{ group.firstname }} {{ group.middle }}
                            </TableData>
                            <TableData>
                                <div class="space-y-2">
                                    <div v-for="doc in group.documents" :key="doc.spes_document_id" class="text-xs text-gray-700">
                                        <button type="button" class="flex items-center gap-2 text-left"
                                            @click.stop="toggleDoc(doc)">
                                            <span class="w-4 h-4 rounded border flex items-center justify-center"
                                                :class="doc.captured_document && selectedDocIds.has(Number(doc.spes_document_id)) ? 'bg-blue-600 border-blue-600' : 'bg-white border-gray-300'"
                                                :title="doc.captured_document ? 'Select for bulk verify' : 'No document uploaded'">
                                                <svg v-if="doc.captured_document && selectedDocIds.has(Number(doc.spes_document_id))" xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20" fill="currentColor" class="w-3 h-3 text-white">
                                                    <path fill-rule="evenodd"
                                                        d="M16.704 5.29a1 1 0 010 1.414l-7.25 7.25a1 1 0 01-1.414 0l-3.25-3.25a1 1 0 011.414-1.414l2.543 2.543 6.543-6.543a1 1 0 011.414 0z"
                                                        clip-rule="evenodd" />
                                                </svg>
                                            </span>
                                            <span :class="doc.captured_document ? '' : 'text-gray-400'">
                                                {{ getDocTypeLabel(doc.document_type) }}
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </TableData>
                            <TableData>
                                <div class="space-y-2">
                                    <div v-for="doc in group.documents" :key="`file-${doc.spes_document_id}`">
                                        <a v-if="doc.captured_document" :href="'/' + doc.captured_document" target="_blank"
                                            class="text-xs font-medium text-blue-600 hover:underline flex items-center gap-1 w-fit" @click.stop>
                                            View Document
                                        </a>
                                        <span v-else class="text-gray-400 text-xs">---</span>
                                    </div>
                                </div>
                            </TableData>
                            <TableData>
                                <div class="space-y-2">
                                    <div v-for="doc in group.documents" :key="`ocr-${doc.spes_document_id}`" class="text-xs text-gray-700">
                                        {{ getOcrResultLabel(doc.document_type, doc.confidence_score) }}
                                    </div>
                                </div>
                            </TableData>
                            <TableData>
                                <div class="space-y-2">
                                    <div v-for="doc in group.documents" :key="`result-${doc.spes_document_id}`">
                                        <span class="text-xs font-medium px-2 py-0.5 rounded-md whitespace-nowrap"
                                            :class="getResultBadge(doc.results).className">
                                            {{ getResultBadge(doc.results).label }}
                                        </span>
                                    </div>
                                </div>
                            </TableData>
                            <TableData class="whitespace-nowrap text-xs text-gray-600">
                                <div class="space-y-2">
                                    <div v-for="doc in group.documents" :key="`by-${doc.spes_document_id}`">
                                        <span v-if="doc.verifier_lastname">
                                            {{ doc.verifier_lastname }}{{ doc.verifier_firstname ? `, ${doc.verifier_firstname}` : '' }}
                                        </span>
                                        <span v-else>---</span>
                                    </div>
                                </div>
                            </TableData>
                            <TableData class="whitespace-nowrap text-xs text-gray-600">
                                <div class="space-y-2">
                                    <div v-for="doc in group.documents" :key="`date-${doc.spes_document_id}`">
                                        {{ formatDate(doc.verified_at) }}
                                    </div>
                                </div>
                            </TableData>

                        </tr>
                        <tr v-for="(group, index) in documents.data" :key="`lov-${group.group_key}`"
                            class="hover:bg-blue-50 border-gray-200 border-b row-item">
                            <td class="px-4 py-3">
                                <input type="checkbox"
                                    class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded-sm focus:ring-blue-500 disabled:opacity-50"
                                    :disabled="!canSelectGroup(group)"
                                    :checked="(() => { const lov = getLovDoc(group); const id = Number(lov?.spes_document_id); return Number.isFinite(id) && selectedDocIds.has(id); })()"
                                    @change.stop="toggleGroup(group)">
                            </td>
                            <TableData class="!px-2 text-gray-900 font-semibold">
                                {{ (documents.current_page - 1) * documents.per_page + index + 1 }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-gray-900">
                                <span class="font-semibold">{{ group.lastname }},</span> {{ group.firstname }} {{ group.middle }}
                            </TableData>
                            <TableData class="text-xs text-gray-700">
                                {{ ownerLabel(group.owner_type) }}
                            </TableData>
                            <TableData>
                                <div v-if="getLovDoc(group)?.captured_document">
                                    <a :href="'/' + getLovDoc(group).captured_document" target="_blank"
                                        class="text-xs font-medium text-blue-600 hover:underline flex items-center gap-1 w-fit" @click.stop>
                                        View Document
                                    </a>
                                </div>
                                <span v-else class="text-gray-400 text-xs">---</span>
                            </TableData>
                            <TableData>
                                <span class="text-xs font-medium px-2 py-0.5 rounded-md whitespace-nowrap"
                                    :class="getResultBadge(getLovDoc(group)?.results).className">
                                    {{ getResultBadge(getLovDoc(group)?.results).label }}
                                </span>
                            </TableData>
                            <TableData class="whitespace-nowrap text-xs text-gray-600">
                                <span v-if="getLovDoc(group)?.verifier_lastname">
                                    {{ getLovDoc(group).verifier_lastname }}{{ getLovDoc(group).verifier_firstname ? `, ${getLovDoc(group).verifier_firstname}` : '' }}
                                </span>
                                <span v-else>---</span>
                            </TableData>
                            <TableData class="whitespace-nowrap text-xs text-gray-600">
                                {{ formatDate(getLovDoc(group)?.verified_at) }}
                            </TableData>
                            <TableData class="whitespace-nowrap text-xs text-gray-600">
                                <button type="button" class="text-xs font-medium text-blue-600 hover:underline"
                                    @click.stop="openDetails(group)">
                                    View Details
                                </button>
                            </TableData>
                        </tr>
                        <tr v-if="documents.data.length === 0">
                            <td colspan="10" class="px-6 py-10 text-center text-gray-500 text-sm">
                                No documents found for the selected criteria.
                            </td>
                        </tr>
                    </template>
                </Table>

                <Pagination :prev-page-url="documents.prev_page_url" :next-page-url="documents.next_page_url"
                    :from="documents.from" :to="documents.to" :total="documents.total" @prev="goToPage" @next="goToPage" />
            </div>
        </div>
    </div>

    <Transition name="fade">
        <div v-if="showDetailsModal" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeDetails"></div>
    </Transition>
    <Transition name="modal">
        <div v-if="showDetailsModal" class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-7xl w-full max-h-[90vh] overflow-hidden" @click.stop>
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">Letter of Verification Details</h3>
                    <CloseButton @click="closeDetails"></CloseButton>
                </ModalHeader>
                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <div class="space-y-6">
                        <ScholarHeader
                            :profile-pic="selectedGroup?.profile_pic"
                            :firstname="selectedGroup?.firstname"
                            :middle="selectedGroup?.middle"
                            :lastname="selectedGroup?.lastname"
                            :suffix="null"
                            :spes-id="null"
                            :type="ownerLabel(selectedGroup?.owner_type)"
                            :avail-no="null"
                            :avail-type="null"
                            :status="null"
                            :batch="props.ongoingBatch?.spes_batch"
                            :district="null" />

                        <div class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                            <div class="flex items-center justify-between px-5 py-4 bg-gray-50">
                                <div class="flex items-center space-x-3">
                                    <img :src="'/images/icons/folder.png'" alt="GoScan" class="w-6 h-6" />
                                    <span class="text-sm font-semibold text-gray-900">GoScan Document Verification</span>
                                </div>
                            </div>
                            <div class="p-5 border-b border-gray-200">
                                <div v-if="(selectedGroup?.documents || []).length === 0" class="text-sm text-gray-600">
                                    No GoScan documents found.
                                </div>
                                <div v-else class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Document Type</th>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">GoSCAN Result</th>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Verified By</th>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Verified At</th>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Preview</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <tr v-for="doc in (selectedGroup?.documents || [])" :key="doc.document_type">
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ getDocTypeLabel(doc.document_type) }}</td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ getOcrResultLabel(doc.document_type, doc.confidence_score) }}</td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <span class="text-xs font-medium px-2 py-0.5 rounded-md whitespace-nowrap"
                                                        :class="getResultBadge(doc.results).className">
                                                        {{ getResultBadge(doc.results).label }}
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    <span v-if="doc.verifier_lastname">
                                                        {{ doc.verifier_lastname }}{{ doc.verifier_firstname ? `, ${doc.verifier_firstname}` : '' }}
                                                    </span>
                                                    <span v-else>-</span>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    <span v-if="doc.verified_at">{{ formatDate(doc.verified_at) }}</span>
                                                    <span v-else>-</span>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                    <a v-if="doc.captured_document" :href="'/' + doc.captured_document" target="_blank"
                                                        class="text-blue-600 hover:text-blue-800 text-xs font-medium hover:underline cursor-pointer">
                                                        View Document
                                                    </a>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>
