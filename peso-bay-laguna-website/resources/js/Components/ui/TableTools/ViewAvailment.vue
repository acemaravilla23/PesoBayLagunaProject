<script setup>
import { ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: 'Active'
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
        class="button-dropdown py-1.5 text-xs rounded-sm font-medium w-30 sm:py-2 sm:w-auto">
        <option value="All">All</option>
        <option value="first_shs">First Availment (SHS)</option>
        <option value="second_shs">Second Availment (SHS)</option>
        <option value="first">First Availment (College)</option>
        <option value="second">Second Availment (College)</option>
        <option value="third">Third Availment (College)</option>
        <option value="fourth">Fourth Availment (College)</option>
    </select>
</template>
