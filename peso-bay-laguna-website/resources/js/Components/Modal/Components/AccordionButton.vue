<script setup>
const props = defineProps({
    label: String,
    onClick: Function,
    openSection: Boolean,
    src: String,
    alt: String,
})
</script>

<template>
    <button @click="props.onClick" type="button"
        class="flex items-center justify-between w-full p-5 font-medium text-left text-gray-900 bg-gray-100 border-b border-gray-200 focus:outline-none">
        <span class="flex items-center">
            <img :src="src" :alt="alt" class="w-5 h-5 mr-2" />
            {{ props.label }}
        </span>
        <svg class="w-3 h-3 transition-transform"
            :class="{ 'rotate-0': props.openSection, 'rotate-180': !props.openSection }" aria-hidden="true"
            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9 5 5 1 1 5" />
        </svg>
    </button>
</template>
