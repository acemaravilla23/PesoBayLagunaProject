<script setup>

defineProps({
    id: String,
    name: String,
})
</script>

<template>

    <select :id="id" :name="name" class="button-dropdown py-1.5 text-xs rounded-sm font-medium w-25 sm:py-2 sm:w-auto">
        <slot>

        </slot>
    </select>

</template>
