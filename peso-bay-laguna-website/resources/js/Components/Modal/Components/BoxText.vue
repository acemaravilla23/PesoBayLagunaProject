<script setup>

defineProps({
    title: String,
    class: String,
})
</script>

<template>

    <!-- Elementary -->
    <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
        <h6 class="font-bold font-xs text-gray-900 mb-3 pb-2 border-b border-gray-200">
            {{ title }}</h6>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <slot>

            </slot>
        </div>
    </div>

</template>
