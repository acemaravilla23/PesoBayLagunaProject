<script setup>

defineProps({
    title: String,
    subtitle: String,
})
</script>

<template>

    <div class="flex flex-col space-y-1 mb-4 pl-2 md:pl-0">
        <h1 class="text-md font-semibold">{{ title }}</h1>
        <p class="text-gray-500 text-sm">{{ subtitle }}</p>
    </div>

</template>
