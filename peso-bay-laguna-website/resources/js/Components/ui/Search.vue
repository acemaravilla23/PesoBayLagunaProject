<script setup>

const searchIcon = '/images/icons/search.png';

defineProps({
    placeholder: {
        type: String,
        default: 'Search...'
    },
    value: String
})
</script>

<template>

    <div class="relative">
        <input type="search" :value="value"
            class="w-auto py-1.5 pl-9 pr-3 border text-xs rounded-sm input-field sm:w-auto sm:py-2"
            :placeholder="placeholder">
        <img class="absolute left-3 top-1/2 transform -translate-y-1/2 w-3 h-3" :src="searchIcon" alt="Search Icon">
    </div>

</template>
