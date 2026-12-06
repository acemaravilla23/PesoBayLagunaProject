<script setup>
import { ref } from 'vue';

const props = defineProps({
    modelValue: String,
    name: String,
});

const emit = defineEmits(['update:modelValue', 'change']);

const modelValue = ref(props.modelValue);

const onChange = () => {
    emit('update:modelValue', modelValue.value);
    emit('change', modelValue.value);
};
</script>

<template>
    <select :id="name" :name="name" v-model="modelValue" @change="onChange"
        class="button-dropdown py-1.5 text-xs rounded-sm font-medium w-30 sm:py-2 sm:w-auto">
        <slot>

        </slot>
    </select>
</template>
