<script setup>
import { computed } from 'vue';

const props = defineProps({
    profilePic: String,
    firstname: String,
    middle: String,
    lastname: String,
    suffix: String,
    spesId: String,
    type: String,
    availNo: String,
    availType: String,
    status: String,
    batch: String,
    district: String,
});

const emit = defineEmits(['update:firstname', 'update:middle', 'update:lastname', 'update:suffix']);

const imageSrc = computed(() => {
    if (!props.profilePic) return null;
    const pic = props.profilePic.toString();
    if (pic.startsWith('http://') || pic.startsWith('https://')) return pic;
    const origin = window.location.origin;
    const clean = pic.replace(/^\/+/, '');
    return `${origin}/${clean}`;
  });

const profileInitials = computed(() => {
    const firstInitial = props.firstname ? props.firstname.charAt(0).toUpperCase() : '';
    const lastInitial = props.lastname ? props.lastname.charAt(0).toUpperCase() : '';
    return firstInitial + lastInitial;
});

const avatarBgColor = computed(() => {
    const name = `${props.firstname}${props.lastname}`;
    let hash = 0;
    for (let i = 0; i < name.length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }

    const colors = [
        'bg-blue-500', 'bg-purple-500', 'bg-green-500', 'bg-yellow-500',
        'bg-red-500', 'bg-pink-500', 'bg-indigo-500', 'bg-teal-500'
    ];

    return colors[Math.abs(hash) % colors.length];
});

const statusClass = computed(() => {
    return {
        'bg-green-100 text-green-800 ': props.status === 'Completed',
        'bg-blue-100 text-blue-800 ': props.status === 'Ongoing',
        'bg-yellow-100 text-yellow-800': props.status === 'Pending',
        'bg-purple-100 text-purple-800 ': props.status === 'For Examination',
        'bg-purple-100 text-purple-800': props.status === 'Scheduled Examination',
        'bg-orange-100 text-orange-800 ': props.status === 'For Interview',
        'bg-orange-100 text-orange-800': props.status === 'Scheduled Interview',
        'bg-blue-100 text-blue-800': props.status === 'For Verification',
        'bg-red-100 text-red-800': props.status === 'Rejected',
        'bg-green-100 text-green-800': props.status === 'Approved',
        'bg-orange-100 text-orange-800  ': props.status === 'For Renewal',
        'bg-red-100 text-red-800 ': props.status === 'Not Released',
        'bg-green-100 text-green-800  ': props.status === 'Released',
        'bg-blue-100 text-blue-800  ': props.status === 'Archived',
        'bg-red-100 text-red-800  ': props.status === 'Terminated',
        'bg-blue-100 text-blue-800    ': props.status === 'Deployed',
        'bg-orange-100 text-orange-800    ': props.status === 'Undeployed',

        'bg-gray-100 text-gray-800': !['Ongoing', 'Not Released', 'Archived', 'Completed', 'Pending', 'For Examination', 'For Interview', 'For Verification', 'Approved', 'Rejected', 'For Renewal', 'Deployed', 'Undeployed', 'Completed'].includes(props.status)
    };
});
</script>

<!-- Components/Scholar/ScholarHeader.vue -->
<template>
    <div class="flex flex-col sm:flex-row items-center sm:space-x-6 p-4 rounded-lg bg-gray-50">
        <!-- Profile Picture -->
        <div v-if="imageSrc" class="w-40 h-30 rounded-2xl overflow-hidden mb-4 sm:mb-0">
            <img :src="imageSrc" alt="Profile Picture" class="w-full h-full object-cover" />
        </div>
        <div v-else
            class="w-40 h-30 rounded-2xl overflow-hidden mb-4 sm:mb-0 flex items-center space-x-4 justify-center text-white text-2xl font-bold"
            :class="avatarBgColor">
            {{ profileInitials }}
        </div>

        <!-- Basic Info -->
        <div class="text-center sm:text-left w-full">
            <!-- Editable Name Section -->
            <h2 class="text-2xl font-bold text-gray-900">
                {{ lastname }}, {{ firstname }} {{ middle }}{{
                    suffix ?
                        ', ' + suffix : '' }}
            </h2>

            <!-- Non-editable Info -->
            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-x-24 gap-y-1">
                <p v-if="spesId"><span class="font-medium">SPES ID No:</span> {{ spesId || 'New Applicant' }}</p>
                <p v-if="type"><span class="font-medium">Type:</span> {{ type }}</p>
                <p v-if="availNo"><span class="font-medium">Availment:</span> {{ availNo || 'New Applicant' }}</p>
                <p v-if="batch"><span class="font-medium">Applicant Batch:</span> {{ batch }}</p>
                <p v-if="availType"><span class="font-medium">Classification:</span> {{ availType }}</p>
                <p v-if="status"><span class="font-medium">Status:</span>
                    <span class="text-xs ml-2 font-medium px-2 py-0.5 rounded-md inline-block align-middle"
                        :class="statusClass">
                        {{ status }}
                    </span>
                </p>
                <p v-if="district"><span class="font-medium">District:</span> {{ district }}</p>

            </div>
        </div>
    </div>
</template>
