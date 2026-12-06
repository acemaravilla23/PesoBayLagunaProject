<script setup>
const props = defineProps({
    maxBodyHeight: {
        type: String,
        default: 'max-h-[calc(85vh-120px)]'
    }
});
</script>

<template>
    <div class="p-4 md:p-5 overflow-y-auto" :class="maxBodyHeight">
        <slot></slot>
    </div>
</template>
