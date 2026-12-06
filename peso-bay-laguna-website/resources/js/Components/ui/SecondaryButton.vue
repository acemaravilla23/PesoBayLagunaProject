<script setup>

defineProps({
    type: {
        type: String,
        default: 'button'
    },
});

</script>

<template>
    <button :type="type" class="button-secondary">
        <slot>
            <!-- Button Name -->
        </slot>
    </button>
</template>
