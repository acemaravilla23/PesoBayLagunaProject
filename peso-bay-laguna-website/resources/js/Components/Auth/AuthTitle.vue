<script setup>

defineProps({
    logo: String,
    lgu_logo: String
});

</script>

<template>
    <div href="#" class="flex items-center flex-col mb-6 text-lg font-semibold text-gray-700">
        <div class="flex items-center">
            <img class="w-20 h-20 mb-1 rounded" :src="logo" alt="PESO Logo">
            <img class="w-18 h-18 mb-1 rounded" :src="lgu_logo" alt="LGU Logo">
        </div>
        <slot>
            <!-- Title Name -->
        </slot>
    </div>
</template>
