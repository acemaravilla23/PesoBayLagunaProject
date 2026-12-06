<script setup>

import { Link } from '@inertiajs/vue3';

defineProps({
    to: String,
    logo: String
});
</script>


<template>

    <Link :href="route('home')" class="flex items-center space-x-3 rtl:space-x-reverse">
    <img :src="logo" class="h-9" alt="PESO Logo" />
    <span class="self-center text-2xl font-semibold whitespace-nowrap">PESO</span>
    </Link>

</template>
