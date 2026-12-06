<script setup>
import AdminLayout from "@/Layouts/AdminLayout.vue";
import MainTitle from "@/Components/Admin/MainTitle.vue";
import { Head, router } from "@inertiajs/vue3";
import { ref, onMounted, computed, watch } from 'vue';

// Dashboard data from backend
const props = defineProps({
    spesBatchStats: Array,
    currentYearStats: Object,
    deploymentStats: Object,
    applicationStats: Object,
    recentActivityLogs: Array,
    allSpesBatches: Array,
    filters: Object,
});

// Chart canvas refs
const spesBatchChart = ref(null);
const deploymentChart = ref(null);
const applicationChart = ref(null);
const classificationChart = ref(null);

// Filters
// - District filter reloads backend (server-side recalculation)
// - Batch filter is client-side (affects cards + charts below; top bar chart remains all-batches overview)
const defaultBatchId = (Array.isArray(props.allSpesBatches) && props.allSpesBatches.length > 0)
    ? String((props.filters && props.filters.batch_id) ? props.filters.batch_id : props.allSpesBatches[0].spes_batch_id)
    : 'All';
const selectedBatchFilter = ref(defaultBatchId);
const selectedDistrict = ref((props.filters && props.filters.district) ? props.filters.district : 'All'); // All, Local, Provincial
const visibleBatchCount = 5;
const batchChartStyle = computed(() => {
    const count = (props.spesBatchStats || []).length;
    if (count <= visibleBatchCount) {
        return { width: '100%' };
    }
    return {
        minWidth: '100%',
        width: `${count * 220}px`,
    };
});

// Batch filter (client-side)
const filteredBatchStats = computed(() => {
    if (selectedBatchFilter.value === 'All') {
        return props.spesBatchStats;
    }
    return props.spesBatchStats.filter(batch => batch.batch_id.toString() === selectedBatchFilter.value);
});

// KPI cards
const totalSpesAcrossAllBatches = computed(() => {
    return filteredBatchStats.value.reduce((total, batch) => total + batch.total_spes, 0);
});

// New SPES = 1st availment count across batches
const totalNewSpesAcrossAllBatches = computed(() => {
    return filteredBatchStats.value.reduce((total, batch) => total + (batch.new_spes || 0), 0);
});

const totalRenewalsAcrossAllBatches = computed(() => {
    return filteredBatchStats.value.reduce((total, batch) => total + batch.total_renewals, 0);
});

const totalDeploymentsAcrossAllBatches = computed(() => {
    return filteredBatchStats.value.reduce((total, batch) => total + batch.total_deployments, 0);
});

// Chart aggregates (based on selected batch filter)
const deploymentChartStats = computed(() => ({
    deployed_count: filteredBatchStats.value.reduce((total, batch) => total + (batch.deployed_count || 0), 0),
    undeployed_count: filteredBatchStats.value.reduce((total, batch) => total + (batch.undeployed_count || 0), 0),
    completed_count: filteredBatchStats.value.reduce((total, batch) => total + (batch.completed_count || 0), 0),
    terminated_count: filteredBatchStats.value.reduce((total, batch) => total + (batch.terminated_count || 0), 0),
}));

const applicationChartStats = computed(() => ({
    approved_applicants: filteredBatchStats.value.reduce((total, batch) => total + (batch.approved_applicants || 0), 0),
    pending_applicants: filteredBatchStats.value.reduce((total, batch) => total + (batch.pending_applicants || 0), 0),
    rejected_applicants: filteredBatchStats.value.reduce((total, batch) => total + (batch.rejected_applicants || 0), 0),
}));

// Display formats
const formatDate = (dateString) => {
    if (!dateString) return '---';
    return new Date(dateString).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};

const formatDateTime = (dateString) => {
    if (!dateString) return '---';
    return new Date(dateString).toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
};

// Charts
const createSpesBatchChart = () => {
    if (!spesBatchChart.value || !props.spesBatchStats.length) return;

    const ctx = spesBatchChart.value.getContext('2d');

    // Prepare data - reverse order so most recent is on the right
    const sortedBatches = [...props.spesBatchStats].reverse();
    const batchNames = sortedBatches.map(batch => batch.batch_name);

    // 5 datasets per batch
    const newLocal = sortedBatches.map(batch => batch.new_spes_local || 0);
    const oldLocal = sortedBatches.map(batch => batch.old_spes_local || 0);
    const newProv = sortedBatches.map(batch => batch.new_spes_provincial || 0);
    const oldProv = sortedBatches.map(batch => batch.old_spes_provincial || 0);
    const totalSpes = sortedBatches.map(batch => batch.total_spes || 0);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: batchNames,
            datasets: [
                {
                    label: 'New SPES Local',
                    data: newLocal,
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Old SPES Local',
                    data: oldLocal,
                    backgroundColor: 'rgba(99, 102, 241, 0.8)',
                    borderColor: 'rgba(99, 102, 241, 1)',
                    borderWidth: 1
                },
                {
                    label: 'New SPES Provincial',
                    data: newProv,
                    backgroundColor: 'rgba(34, 197, 94, 0.8)',
                    borderColor: 'rgba(34, 197, 94, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Old SPES Provincial',
                    data: oldProv,
                    backgroundColor: 'rgba(251, 191, 36, 0.8)',
                    borderColor: 'rgba(251, 191, 36, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Total SPES',
                    data: totalSpes,
                    backgroundColor: 'rgba(107, 114, 128, 0.6)',
                    borderColor: 'rgba(107, 114, 128, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            datasets: {
                bar: {
                    categoryPercentage: 0.85,
                    barPercentage: 0.95,
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 50,
                        callback: function(value) {
                            return value;
                        }
                    }
                }
            }
        }
    });
};

const createDeploymentChart = () => {
    if (!deploymentChart.value) return;

    const ctx = deploymentChart.value.getContext('2d');
    const stats = deploymentChartStats.value;
    const hasData = Object.values(stats).some(value => value > 0);

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: hasData ? ['Deployed', 'Undeployed', 'Completed', 'Terminated'] : ['No Deployment Data'],
            datasets: [{
                data: hasData ? [
                    stats.deployed_count,
                    stats.undeployed_count,
                    stats.completed_count,
                    stats.terminated_count
                ] : [1],
                backgroundColor: hasData ? [
                    'rgba(34, 197, 94, 0.8)',
                    'rgba(251, 191, 36, 0.8)',
                    'rgba(59, 130, 246, 0.8)',
                    'rgba(239, 68, 68, 0.8)'
                ] : ['rgba(156, 163, 175, 0.8)'],
                borderColor: hasData ? [
                    'rgba(34, 197, 94, 1)',
                    'rgba(251, 191, 36, 1)',
                    'rgba(59, 130, 246, 1)',
                    'rgba(239, 68, 68, 1)'
                ] : ['rgba(156, 163, 175, 1)'],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: false,
                },
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
};

const createApplicationChart = () => {
    if (!applicationChart.value) return;

    const ctx = applicationChart.value.getContext('2d');
    const approvedCount = applicationChartStats.value.approved_applicants || 0;
    const pendingCount = applicationChartStats.value.pending_applicants || 0;
    const rejectedCount = applicationChartStats.value.rejected_applicants || 0;

    // If no applications, show gray placeholder
    const hasData = approvedCount > 0 || pendingCount > 0 || rejectedCount > 0;

    const labels = hasData ? ['Approved', 'Pending', 'Rejected'] : ['No Applications'];
    const data = hasData ? [approvedCount, pendingCount, rejectedCount] : [1];
    const backgroundColor = hasData ? [
        'rgba(34, 197, 94, 0.8)',   // Green for approved
        'rgba(251, 191, 36, 0.8)',  // Yellow for pending
        'rgba(239, 68, 68, 0.8)'    // Red for rejected
    ] : ['rgba(156, 163, 175, 0.8)']; // Gray for no data

    const borderColor = hasData ? [
        'rgba(34, 197, 94, 1)',
        'rgba(251, 191, 36, 1)',
        'rgba(239, 68, 68, 1)'
    ] : ['rgba(156, 163, 175, 1)']; // Gray border for no data

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: backgroundColor,
                borderColor: borderColor,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: false,
                },
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
};

const createClassificationChart = () => {
    if (!classificationChart.value) return;

    const ctx = classificationChart.value.getContext('2d');

    // Get availment counts from filtered batches
    let firstAvailment = 0, secondAvailment = 0, thirdAvailment = 0, fourthAvailment = 0;

    filteredBatchStats.value.forEach(batch => {
        firstAvailment += batch.first_availment_count || 0;
        secondAvailment += batch.second_availment_count || 0;
        thirdAvailment += batch.third_availment_count || 0;
        fourthAvailment += batch.fourth_availment_count || 0;
    });

    const labels = ['1st Availment', '2nd Availment', '3rd Availment', '4th Availment'];
    const data = [firstAvailment, secondAvailment, thirdAvailment, fourthAvailment];
    const hasData = data.some(value => value > 0);

    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: hasData ? labels : ['No Availment Data'],
            datasets: [{
                data: hasData ? data : [1],
                backgroundColor: hasData ? [
                    'rgba(59, 130, 246, 0.8)',   // Blue for 1st
                    'rgba(34, 197, 94, 0.8)',    // Green for 2nd
                    'rgba(251, 191, 36, 0.8)',   // Yellow for 3rd
                    'rgba(239, 68, 68, 0.8)'     // Red for 4th
                ] : ['rgba(156, 163, 175, 0.8)'],
                borderColor: hasData ? [
                    'rgba(59, 130, 246, 1)',
                    'rgba(34, 197, 94, 1)',
                    'rgba(251, 191, 36, 1)',
                    'rgba(239, 68, 68, 1)'
                ] : ['rgba(156, 163, 175, 1)'],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: false,
                },
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
};

onMounted(() => {
    // Load Chart.js dynamically
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/chart.js';
    script.onload = () => {
        createSpesBatchChart();
        createDeploymentChart();
        createApplicationChart();
        createClassificationChart();
    };
    document.head.appendChild(script);
});

// Watch for filter changes and refresh charts
watch(() => props.spesBatchStats, () => {
    if (window.Chart && spesBatchChart.value) {
        const c1 = Chart.getChart(spesBatchChart.value);
        if (c1) c1.destroy();
        createSpesBatchChart();
    }
    if (window.Chart && classificationChart.value) {
        const c2 = Chart.getChart(classificationChart.value);
        if (c2) c2.destroy();
        createClassificationChart();
    }
    if (window.Chart && deploymentChart.value) {
        const c3 = Chart.getChart(deploymentChart.value);
        if (c3) c3.destroy();
        createDeploymentChart();
    }
    if (window.Chart && applicationChart.value) {
        const c4 = Chart.getChart(applicationChart.value);
        if (c4) c4.destroy();
        createApplicationChart();
    }
});
watch(selectedBatchFilter, () => {
    if (window.Chart && classificationChart.value) {
        const existingChart = Chart.getChart(classificationChart.value);
        if (existingChart) existingChart.destroy();
        createClassificationChart();
    }
    if (window.Chart && deploymentChart.value) {
        const existingChart = Chart.getChart(deploymentChart.value);
        if (existingChart) existingChart.destroy();
        createDeploymentChart();
    }
    if (window.Chart && applicationChart.value) {
        const existingChart = Chart.getChart(applicationChart.value);
        if (existingChart) existingChart.destroy();
        createApplicationChart();
    }
});

// District filter triggers a backend refresh (server-side stats)
watch(selectedDistrict, () => {
    router.get(route('dashboard'), {
        district: selectedDistrict.value,
        batch_id: selectedBatchFilter.value,
    }, { preserveState: true, preserveScroll: true, replace: true });
});
</script>

<template>
    <Head title="PESO | Dashboard"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Dashboard" subtitle="Welcome back Admin!" />
                <!-- Filters -->
                <div class="flex items-center space-x-4">
                    <div class="flex items-center space-x-2">
                        <label for="district-filter" class="text-sm font-medium text-gray-700">District:</label>
                        <select v-model="selectedDistrict" id="district-filter"
                            class="px-3 py-2 text-sm rounded-md w-40 button-secondary">
                            <option value="All">All</option>
                            <option value="Local">Local</option>
                            <option value="Provincial">Provincial</option>
                        </select>
                    </div>
                    <div class="flex items-center space-x-2">
                        <label for="batch-filter" class="text-sm font-medium text-gray-700">SPES Batch:</label>
                        <select v-model="selectedBatchFilter" id="batch-filter"
                            class="px-3 py-2 text-sm rounded-md w-40 button-secondary">
                            <option value="All">All</option>
                            <option v-for="batch in allSpesBatches" :key="batch.spes_batch_id" :value="batch.spes_batch_id.toString()">
                                {{ batch.spes_batch }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Main Dashboard Content -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">


                <!-- Overall Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Total SPES</p>
                                <p class="text-2xl font-semibold text-gray-900">{{ totalSpesAcrossAllBatches }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">New SPES</p>
                                <p class="text-2xl font-semibold text-gray-900">{{ totalNewSpesAcrossAllBatches }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-orange-100 text-orange-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Total Renewals</p>
                                <p class="text-2xl font-semibold text-gray-900">{{ totalRenewalsAcrossAllBatches }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Total Deployments</p>
                                <p class="text-2xl font-semibold text-gray-900">{{ totalDeploymentsAcrossAllBatches }}</p>
                            </div>
                        </div>
                    </div>


                </div>

                <!-- Charts Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- SPES Count By Batch (Full Width) -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm lg:col-span-2">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">SPES Count by Batch</h3>
                        <div class="overflow-x-auto">
                            <div class="h-96" :style="batchChartStyle">
                                <canvas ref="spesBatchChart"></canvas>
                            </div>
                        </div>
                    </div>

                    

                    <!-- Deployment Status Chart -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Deployment Status</h3>
                        <div class="h-80">
                            <canvas ref="deploymentChart"></canvas>
                        </div>
                    </div>

                    <!-- Classification Chart -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">SPES Availment Distribution</h3>
                        <div class="h-80">
                            <canvas ref="classificationChart"></canvas>
                        </div>
                    </div>

                </div>

                <!-- Availment and Recent Activity Row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Application Status Chart -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Application Status</h3>
                        <div class="h-80">
                            <canvas ref="applicationChart"></canvas>
                        </div>
                    </div>

                    <!-- Recent Activity Table (right) -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Activity</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="log in (recentActivityLogs || [])" :key="log.log_id">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ log.user_name || 'System' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ log.log_type }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ log.action }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 truncate max-w-xs" :title="log.description">{{ log.description }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDateTime(log.created_at) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- SPES Batch Details Table -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-sm">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">SPES Batch Details</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Batch</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Period</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total SPES</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">New SPES</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Renewals</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Deployed SPES</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="batch in props.spesBatchStats" :key="batch.batch_id">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        {{ batch.batch_name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ formatDate(batch.start_date) }} - {{ formatDate(batch.end_date) }}
                                    </td>                                    
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ batch.total_spes }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ batch.new_spes }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ batch.total_renewals }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ batch.total_deployments }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="batch.status === 'Ongoing' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'"
                                              class="px-2 inline-flex text-xs leading-5 font-semibold rounded-md">
                                            {{ batch.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</template>
