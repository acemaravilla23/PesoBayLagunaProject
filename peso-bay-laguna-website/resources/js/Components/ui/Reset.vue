<script setup>

import SecondaryButton from '@/Components/ui/SecondaryButton.vue';

const resetIcon = '/images/icons/reset.png';

</script>

<template>

    <div class="relative">
        <SecondaryButton
            class="flex items-center justify-center w-auto p-2 border text-xs rounded-sm sm:w-auto sm:p-2.5">
            <img :src="resetIcon" alt="Reset Table Icon" class="object-cover w-3 h-3">
        </SecondaryButton>
    </div>

</template>
