<script setup>

defineProps({
    label: String,
})

</script>

<template>

    <div>
        <p class="text-sm text-gray-500">{{ label }}</p>
        <p class="font-medium">
            <slot>

            </slot>
        </p>
    </div>

</template>
