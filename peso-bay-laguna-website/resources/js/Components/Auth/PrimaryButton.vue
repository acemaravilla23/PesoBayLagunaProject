<script setup>

defineProps({
    type: {
        type: String,
        default: 'button'
    },
});

</script>

<template>
    <button :type="type" class="button-primary text-sm rounded-md px-5 py-2.5 w-full">
        <slot>
            <!-- Button Name -->
        </slot>
    </button>
</template>
