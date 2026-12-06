<script setup>
import { ref } from 'vue';

const props = defineProps({
    modelValue: String,
    value1: String,
    value2: String,
});

const emit = defineEmits(['update:modelValue', 'change']);

const modelValue = ref(props.modelValue);

const onChange = () => {
    emit('update:modelValue', modelValue.value);
    emit('change', modelValue.value);
};
</script>

<template>
    <select v-model="modelValue" @change="onChange"
        class="button-dropdown py-1.5 text-xs rounded-sm font-medium w-30 sm:py-2 sm:w-auto">
        <option :value="value1" disabled selected>View As</option>
        <option :value="value1">{{ value1 }}</option>
        <option :value="value2">{{ value2 }}</option>
        <option value="All">All</option>
    </select>
</template>
