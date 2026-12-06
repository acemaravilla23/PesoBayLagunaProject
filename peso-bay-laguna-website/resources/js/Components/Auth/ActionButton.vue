<script setup>

import { Link } from '@inertiajs/vue3';

defineProps({
    to: {
        type: String,
        required: true,
    },
    label: {
        type: String,
        required: true,
    },
    text: {
        type: String,
        required: true,
    }
});

</script>

<template>

    <div class="text-xs font-light text-gray-500 text-center">
        {{ text }}
        <Link :href="route(to)" class="font-medium hover:underline hover:text-blue-600">
        <span class="text-blue-600">{{ label }}</span>
        </Link>
    </div>

</template>
