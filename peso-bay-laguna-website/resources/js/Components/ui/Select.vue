<script setup>
import { computed } from 'vue';

const props = defineProps({
    id: String,
    label: String,
    modelValue: [String, Number],
    message: String,
    required: Boolean,
    placeholder: String,
    disabled: Boolean,
});

const emit = defineEmits(['update:modelValue']);

const value = computed({
    get() {
        return props.modelValue;
    },
    set(value) {
        emit('update:modelValue', value);
    }
});

const hasError = computed(() => !!props.message);
</script>

<template>
    <div class="w-full">
        <label v-if="label" :for="id" class="input-label text-xs">
            {{ label }}
            <span v-if="required" class="text-red-500">*</span>
        </label>
        <select :id="id" v-model="value" :disabled="disabled" :class="[
            'input-field py-2.5 text-sm rounded-md w-full',
            hasError ? 'border-red-500 focus:border-red-500' : 'border-gray-300 focus:border-blue-500'
        ]">
            <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
            <slot></slot>
        </select>
        <p v-if="message" class="mt-1 text-xs text-red-600">{{ message }}</p>
    </div>
</template>
