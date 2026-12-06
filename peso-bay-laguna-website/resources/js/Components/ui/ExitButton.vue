<script setup>

import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
    }
});
</script>


<template>

    <div class="flex items-center justify-end absolute top-4 right-4">
        <Link :href="route(href)"
            class="cursor-pointer text-gray-400 hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 flex justify-center items-center">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 14 14">
            <path d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" stroke="currentColor" stroke-linecap="round"
                stroke-linejoin="round" stroke-width="2" />
        </svg>
        </Link>
    </div>

</template>
