<script setup>
import { ref } from 'vue';
import { debounce } from 'lodash';

const props = defineProps({
    modelValue: String,
    searchIcon: {
        type: String,
        default: '/images/icons/search.png'
    }
});

const emit = defineEmits(['update:modelValue', 'search']);

const modelValue = ref(props.modelValue || '');

const emitUpdate = debounce(() => {
    emit('update:modelValue', modelValue.value);
    emit('search', modelValue.value);
}, 500);

const onInput = () => {
    emitUpdate();
};

</script>

<template>
    <div class="relative">
        <input type="search" v-model="modelValue" @input="onInput"
            class="w-auto py-1.5 pl-9 pr-3 border text-xs rounded-sm input-field sm:w-auto sm:py-2"
            placeholder="Search">
        <img class="absolute left-3 top-1/2 transform -translate-y-1/2 w-3 h-3" :src="searchIcon" alt="Search Icon">
    </div>
</template>
