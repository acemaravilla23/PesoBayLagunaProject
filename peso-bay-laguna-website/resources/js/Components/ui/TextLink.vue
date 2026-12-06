<script setup>

import { Link } from '@inertiajs/vue3';

defineProps({
    href: String,

});
</script>


<template>
    <Link :href="route(href)" class="text-xs font-medium text-blue-600 hover:underline hover:text-blue-600">
    <slot>
        <!-- TextLink Name -->
    </slot>
    </Link>
</template>
