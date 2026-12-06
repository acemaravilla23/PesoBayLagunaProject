<script setup>

defineProps({
    value: String,
    selected: String,
})
</script>

<template>

    <option :value="value" :selected="selected">
        <slot>

        </slot>
    </option>

</template>
