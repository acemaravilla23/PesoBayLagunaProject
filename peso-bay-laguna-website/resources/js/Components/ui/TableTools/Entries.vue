<script setup>
import { ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '10'
    }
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
        class="button-dropdown py-1.5 text-xs rounded-sm font-medium w-20 sm:py-2 sm:w-20">
        <option value="10">10</option>
        <option value="20">20</option>
        <option value="30">30</option>
        <option value="40">40</option>
        <option value="50">50</option>
        <option value="100">100</option>
        <option value="All">All</option>
    </select>
</template>
