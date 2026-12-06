<script setup>
import AdminLayout from "@/Layouts/AdminLayout.vue";
import MainTitle from "@/Components/Admin/MainTitle.vue";
import ModalHeader from "@/Components/Modal/Components/ModalHeader.vue";
import CloseButton from "@/Components/Modal/Components/CloseButton.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import Swal from 'sweetalert2';
import { Transition } from 'vue';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    deployedSpes: Array,
    attendanceData: Object,
    holidays: Object,
    currentYear: Number,
    currentMonth: Number,
    monthName: String,
    daysInMonth: Number,
    firstDayOfMonth: Object,
});

// ============================================================================
// REFS
// ============================================================================
const selectedYear = ref(props.currentYear);
const selectedMonth = ref(props.currentMonth);
const selectedSpesId = ref(null);
const showAttendanceModal = ref(false);
const showBulkModal = ref(false);

const attendanceForm = useForm({
    spes_id: null,
    deployment_id: null,
    day: null,
    date_worked: '',
    time_in_am: '',
    time_out_am: '',
    time_in_pm: '',
    time_out_pm: '',
    status: 'Present',
    remarks: '',
});

const bulkForm = useForm({
    spes_ids: [],
    deployment_ids: [],
    days: [],
    date_worked: '',
    status: 'Holiday',
    remarks: '',
});

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const selectedSpes = computed(() => {
    return props.deployedSpes.find(spes => spes.spes_id === selectedSpesId.value);
});

const monthDays = computed(() => {
    const days = [];
    for (let day = 1; day <= props.daysInMonth; day++) {
        days.push(day);
    }
    return days;
});

const currentMonthDays = computed(() => {
    const days = [];
    const daysInCurrentMonth = new Date(selectedYear.value, selectedMonth.value, 0).getDate();
    for (let day = 1; day <= daysInCurrentMonth; day++) {
        days.push(day);
    }
    return days;
});

const selectedSpesAttendance = computed(() => {
    if (!selectedSpesId.value) return {};
    return props.attendanceData[selectedSpesId.value] || {};
});

// ============================================================================
// METHODS
// ============================================================================
const updateMonth = () => {
    router.get(route('attendance_tracking'), {
        year: selectedYear.value,
        month: selectedMonth.value,
    }, { preserveState: true });
};

const openAttendanceModal = (spesId, deploymentId, day, date) => {
    selectedSpesId.value = spesId;

    // Get existing attendance data if any
    const existingData = selectedSpesAttendance.value[day];

    attendanceForm.reset();
    attendanceForm.spes_id = spesId;
    attendanceForm.deployment_id = deploymentId;
    attendanceForm.day = day;
    attendanceForm.date_worked = date;

    if (existingData) {
        attendanceForm.time_in_am = existingData.time_in_am || '';
        attendanceForm.time_out_am = existingData.time_out_am || '';
        attendanceForm.time_in_pm = existingData.time_in_pm || '';
        attendanceForm.time_out_pm = existingData.time_out_pm || '';
        attendanceForm.status = existingData.status || 'Present';
        attendanceForm.remarks = existingData.remarks || '';
    }

    showAttendanceModal.value = true;
};

const closeAttendanceModal = () => {
    showAttendanceModal.value = false;
    attendanceForm.reset();
    selectedSpesId.value = null;
};

const saveAttendance = () => {
    attendanceForm.post(route('attendance_tracking.save'), {
        onSuccess: () => {
            Swal.fire({
                title: 'Success!',
                text: 'Attendance record saved successfully.',
                icon: 'success',
                confirmButtonColor: '#2563eb',
            });
            closeAttendanceModal();
            // Refresh the page to show updated data
            router.reload();
        },
        onError: () => {
            Swal.fire({
                title: 'Error!',
                text: 'Failed to save attendance record.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
        }
    });
};

const openBulkModal = () => {
    showBulkModal.value = true;
    bulkForm.reset();
    bulkForm.spes_ids = props.deployedSpes.map(spes => spes.spes_id);
    bulkForm.deployment_ids = props.deployedSpes.map(spes => spes.deployment_id);
};

const closeBulkModal = () => {
    showBulkModal.value = false;
    bulkForm.reset();
};

const saveBulkUpdate = () => {
    bulkForm.post(route('attendance_tracking.bulk_update'), {
        onSuccess: () => {
            Swal.fire({
                title: 'Success!',
                text: 'Bulk attendance update completed successfully.',
                icon: 'success',
                confirmButtonColor: '#2563eb',
            });
            closeBulkModal();
            router.reload();
        },
        onError: () => {
            Swal.fire({
                title: 'Error!',
                text: 'Failed to update attendance records.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
        }
    });
};

const getAttendanceStatus = (spesId, day) => {
    const attendance = selectedSpesAttendance.value[day];
    return attendance ? attendance.status : null;
};

const getAttendanceTimes = (spesId, day) => {
    const attendance = selectedSpesAttendance.value[day];
    if (!attendance) return { am_in: '', am_out: '', pm_in: '', pm_out: '' };

    return {
        am_in: attendance.time_in_am || '',
        am_out: attendance.time_out_am || '',
        pm_in: attendance.time_in_pm || '',
        pm_out: attendance.time_out_pm || '',
    };
};

const getStatusColor = (status) => {
    switch (status) {
        case 'Present': return 'bg-green-100 text-green-800';
        case 'Absent': return 'bg-red-100 text-red-800';
        case 'Late': return 'bg-yellow-100 text-yellow-800';
        case 'Leave': return 'bg-blue-100 text-blue-800';
        case 'Holiday': return 'bg-purple-100 text-purple-800';
        default: return 'bg-gray-100 text-gray-800';
    }
};

const getHolidayLabel = (day) => {
    return props.holidays[day] || '';
};

const isWeekend = (day) => {
    const date = new Date(selectedYear.value, selectedMonth.value - 1, day);
    return date.getDay() === 0 || date.getDay() === 6; // Sunday or Saturday
};

const formatDate = (day) => {
    const date = new Date(selectedYear.value, selectedMonth.value - 1, day);
    return date.toISOString().split('T')[0];
};

// ============================================================================
// WATCHERS
// ============================================================================
watch([selectedYear, selectedMonth], () => {
    updateMonth();
});
</script>

<template>
    <Head title="PESO | Attendance Tracking"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Attendance Tracking" subtitle="Track daily attendance of deployed SPES scholars." />

                <!-- Month/Year Selector -->
                <div class="flex items-center space-x-4 mb-3 md:mb-0 ml-2">
                    <div class="flex items-center space-x-2">
                        <label class="text-sm font-medium text-gray-700">Year:</label>
                        <select v-model="selectedYear" class="input-field py-2 text-sm rounded-md">
                            <option v-for="year in [2024, 2025, 2026]" :key="year" :value="year">{{ year }}</option>
                        </select>
                    </div>
                    <div class="flex items-center space-x-2">
                        <label class="text-sm font-medium text-gray-700">Month:</label>
                        <select v-model="selectedMonth" class="input-field py-2 text-sm rounded-md">
                            <option v-for="month in 12" :key="month" :value="month">{{ new Date(2024, month - 1).toLocaleString('default', { month: 'long' }) }}</option>
                        </select>
                    </div>
                    <button @click="openBulkModal" class="button-primary px-4 py-2 text-sm rounded-lg font-medium">
                        Bulk Update
                    </button>
                </div>
            </div>

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">{{ monthName }} {{ selectedYear }}</h3>
                    <p class="text-sm text-gray-600">{{ deployedSpes.length }} deployed SPES</p>
                </div>

                <!-- SPES Selector -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select SPES:</label>
                    <select v-model="selectedSpesId" class="input-field py-2 text-sm rounded-md w-full max-w-md">
                        <option value="">Choose a SPES scholar...</option>
                        <option v-for="spes in deployedSpes" :key="spes.spes_id" :value="spes.spes_id">
                            {{ spes.spes_id_no }} - {{ spes.lastname }}, {{ spes.firstname }} {{ spes.middle ? spes.middle.charAt(0) + '.' : '' }}
                        </option>
                    </select>
                </div>

                <!-- DTR Table -->
                <div v-if="selectedSpesId" class="overflow-x-auto">
                    <div class="mb-4 p-4 bg-blue-50 rounded-lg">
                        <h4 class="font-semibold text-blue-900">{{ selectedSpes.spes_id_no }} - {{ selectedSpes.lastname }}, {{ selectedSpes.firstname }}</h4>
                        <p class="text-sm text-blue-700">{{ selectedSpes.org_name }} - {{ selectedSpes.position_title }}</p>
                    </div>

                    <table class="min-w-full border border-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-2 py-2 border border-gray-300 text-xs font-medium text-gray-700 text-center">Day</th>
                                <th class="px-2 py-2 border border-gray-300 text-xs font-medium text-gray-700 text-center">AM</th>
                                <th class="px-2 py-2 border border-gray-300 text-xs font-medium text-gray-700 text-center">PM</th>
                                <th class="px-2 py-2 border border-gray-300 text-xs font-medium text-gray-700 text-center">Status</th>
                                <th class="px-2 py-2 border border-gray-300 text-xs font-medium text-gray-700 text-center">Undertime</th>
                                <th class="px-2 py-2 border border-gray-300 text-xs font-medium text-gray-700 text-center">Action</th>
                            </tr>
                            <tr>
                                <th class="px-2 py-1 border border-gray-300 text-xs font-medium text-gray-600 text-center"></th>
                                <th class="px-2 py-1 border border-gray-300 text-xs font-medium text-gray-600 text-center">In | Out</th>
                                <th class="px-2 py-1 border border-gray-300 text-xs font-medium text-gray-600 text-center">In | Out</th>
                                <th class="px-2 py-1 border border-gray-300 text-xs font-medium text-gray-600 text-center"></th>
                                <th class="px-2 py-1 border border-gray-300 text-xs font-medium text-gray-600 text-center">Hrs | Min</th>
                                <th class="px-2 py-1 border border-gray-300 text-xs font-medium text-gray-600 text-center"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="day in monthDays" :key="day" class="hover:bg-gray-50">
                                <td class="px-2 py-2 border border-gray-300 text-xs text-center font-medium">
                                    <div>{{ day }}</div>
                                    <div v-if="getHolidayLabel(day)" class="text-xs text-red-600 font-bold">
                                        {{ getHolidayLabel(day) }}
                                    </div>
                                </td>

                                <!-- AM Times -->
                                <td class="px-2 py-2 border border-gray-300 text-xs text-center">
                                    <div v-if="getAttendanceTimes(selectedSpesId, day).am_in || getAttendanceTimes(selectedSpesId, day).am_out" class="space-y-1">
                                        <div>{{ getAttendanceTimes(selectedSpesId, day).am_in || '--:--' }}</div>
                                        <div>{{ getAttendanceTimes(selectedSpesId, day).am_out || '--:--' }}</div>
                                    </div>
                                    <div v-else class="text-gray-400">--:--</div>
                                </td>

                                <!-- PM Times -->
                                <td class="px-2 py-2 border border-gray-300 text-xs text-center">
                                    <div v-if="getAttendanceTimes(selectedSpesId, day).pm_in || getAttendanceTimes(selectedSpesId, day).pm_out" class="space-y-1">
                                        <div>{{ getAttendanceTimes(selectedSpesId, day).pm_in || '--:--' }}</div>
                                        <div>{{ getAttendanceTimes(selectedSpesId, day).pm_out || '--:--' }}</div>
                                    </div>
                                    <div v-else class="text-gray-400">--:--</div>
                                </td>

                                <!-- Status -->
                                <td class="px-2 py-2 border border-gray-300 text-xs text-center">
                                    <span v-if="getAttendanceStatus(selectedSpesId, day)"
                                          :class="getStatusColor(getAttendanceStatus(selectedSpesId, day))"
                                          class="px-2 py-1 rounded-full text-xs font-medium">
                                        {{ getAttendanceStatus(selectedSpesId, day) }}
                                    </span>
                                    <span v-else class="text-gray-400">-</span>
                                </td>

                                <!-- Undertime -->
                                <td class="px-2 py-2 border border-gray-300 text-xs text-center">
                                    <div v-if="selectedSpesAttendance[day] && (selectedSpesAttendance[day].undertime_hours > 0 || selectedSpesAttendance[day].undertime_minutes > 0)">
                                        <div>{{ selectedSpesAttendance[day].undertime_hours || 0 }}h</div>
                                        <div>{{ selectedSpesAttendance[day].undertime_minutes || 0 }}m</div>
                                    </div>
                                    <div v-else class="text-gray-400">-</div>
                                </td>

                                <!-- Action -->
                                <td class="px-2 py-2 border border-gray-300 text-xs text-center">
                                    <button @click="openAttendanceModal(selectedSpesId, selectedSpes.deployment_id, day, formatDate(day))"
                                            class="text-blue-600 hover:text-blue-800 text-xs font-medium">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- No Selection Message -->
                <div v-else class="text-center py-12">
                    <div class="text-gray-500 text-lg">Select a SPES scholar to view their attendance record</div>
                    <div class="text-gray-400 text-sm mt-2">Choose from the dropdown above</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Modal -->
    <Transition name="fade">
        <div v-if="showAttendanceModal" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeAttendanceModal"></div>
    </Transition>

    <Transition name="modal">
        <div v-if="showAttendanceModal" class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[90vh] overflow-hidden">
                <ModalHeader>
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">Attendance Record</h3>
                        <p class="text-sm text-gray-600 mt-1">Day {{ attendanceForm.day }} - {{ formatDate(attendanceForm.day) }}</p>
                    </div>
                    <CloseButton @click="closeAttendanceModal"></CloseButton>
                </ModalHeader>

                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <form @submit.prevent="saveAttendance" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- AM Times -->
                            <div class="space-y-2">
                                <label class="input-label text-xs">AM Schedule</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="text-xs text-gray-600">Time In</label>
                                        <input v-model="attendanceForm.time_in_am" type="time" class="input-field py-2 text-sm rounded-md w-full">
                                    </div>
                                    <div>
                                        <label class="text-xs text-gray-600">Time Out</label>
                                        <input v-model="attendanceForm.time_out_am" type="time" class="input-field py-2 text-sm rounded-md w-full">
                                    </div>
                                </div>
                            </div>

                            <!-- PM Times -->
                            <div class="space-y-2">
                                <label class="input-label text-xs">PM Schedule</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="text-xs text-gray-600">Time In</label>
                                        <input v-model="attendanceForm.time_in_pm" type="time" class="input-field py-2 text-sm rounded-md w-full">
                                    </div>
                                    <div>
                                        <label class="text-xs text-gray-600">Time Out</label>
                                        <input v-model="attendanceForm.time_out_pm" type="time" class="input-field py-2 text-sm rounded-md w-full">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="input-label text-xs">Status</label>
                                <select v-model="attendanceForm.status" class="input-field py-2 text-sm rounded-md w-full">
                                    <option value="Present">Present</option>
                                    <option value="Absent">Absent</option>
                                    <option value="Late">Late</option>
                                    <option value="Leave">Leave</option>
                                    <option value="Holiday">Holiday</option>
                                </select>
                            </div>

                            <div>
                                <label class="input-label text-xs">Remarks</label>
                                <input v-model="attendanceForm.remarks" type="text" class="input-field py-2 text-sm rounded-md w-full" placeholder="Optional remarks">
                            </div>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4 border-t">
                            <button type="button" @click="closeAttendanceModal"
                                class="button-secondary px-4 py-2 text-sm rounded-lg font-medium">
                                Cancel
                            </button>
                            <button type="submit" :disabled="attendanceForm.processing"
                                class="button-primary px-4 py-2 text-sm rounded-lg font-medium">
                                <span v-if="attendanceForm.processing">Saving...</span>
                                <span v-else>Save Attendance</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </Transition>

    <!-- Bulk Update Modal -->
    <Transition name="fade">
        <div v-if="showBulkModal" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeBulkModal"></div>
    </Transition>

    <Transition name="modal">
        <div v-if="showBulkModal" class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-lg w-full max-h-[90vh] overflow-hidden">
                <ModalHeader>
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">Bulk Attendance Update</h3>
                        <p class="text-sm text-gray-600 mt-1">Update attendance for multiple days</p>
                    </div>
                    <CloseButton @click="closeBulkModal"></CloseButton>
                </ModalHeader>

                <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(85vh-120px)]">
                    <form @submit.prevent="saveBulkUpdate" class="space-y-4">
                        <div>
                            <label class="input-label text-xs">Days to Update</label>
                            <div class="grid grid-cols-8 gap-2 mt-2">
                                <label v-for="day in currentMonthDays" :key="day" class="flex items-center space-x-1">
                                    <input type="checkbox" :value="day" v-model="bulkForm.days" class="rounded">
                                    <span class="text-xs">{{ day }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="input-label text-xs">Status</label>
                                <select v-model="bulkForm.status" class="input-field py-2 text-sm rounded-md w-full">
                                    <option value="Holiday">Holiday</option>
                                    <option value="Absent">Absent</option>
                                    <option value="Leave">Leave</option>
                                </select>
                            </div>

                            <div>
                                <label class="input-label text-xs">Date</label>
                                <input v-model="bulkForm.date_worked" type="date" class="input-field py-2 text-sm rounded-md w-full">
                            </div>
                        </div>

                        <div>
                            <label class="input-label text-xs">Remarks</label>
                            <input v-model="bulkForm.remarks" type="text" class="input-field py-2 text-sm rounded-md w-full" placeholder="Optional remarks">
                        </div>

                        <div class="flex justify-end space-x-3 pt-4 border-t">
                            <button type="button" @click="closeBulkModal"
                                class="button-secondary px-4 py-2 text-sm rounded-lg font-medium">
                                Cancel
                            </button>
                            <button type="submit" :disabled="bulkForm.processing"
                                class="button-primary px-4 py-2 text-sm rounded-lg font-medium">
                                <span v-if="bulkForm.processing">Updating...</span>
                                <span v-else>Update {{ bulkForm.days.length }} Days</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </Transition>
</template>
