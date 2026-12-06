<script setup>
import { ref, computed } from 'vue';
import { Transition } from 'vue';

const props = defineProps({
    title: {
        type: String,
        required: true
    },
    icon: {
        type: String,
        default: null
    },
    isOpen: {
        type: Boolean,
        default: false
    },
    sectionKey: {
        type: String,
        required: true
    }
});

const emit = defineEmits(['toggle']);

const toggleSection = () => {
    emit('toggle', props.sectionKey);
};
</script>

<template>
    <div class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
        <h2>
            <button @click="toggleSection" type="button"
                class="flex items-center justify-between w-full p-5 font-medium text-left text-gray-900 bg-gray-100 border-b border-gray-200 focus:outline-none">
                <span class="flex items-center">
                    <slot name="icon">
                        <svg v-if="icon" class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path :d="icon"></path>
                        </svg>
                    </slot>
                    {{ title }}
                </span>
                <svg class="w-3 h-3 transition-transform duration-200" :class="{ 'rotate-180': !isOpen }"
                    aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5 5 1 1 5" />
                </svg>
            </button>
        </h2>
        <Transition name="accordion">
            <div v-show="isOpen" class="p-5 border-b border-gray-200">
                <slot></slot>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.accordion-enter-active,
.accordion-leave-active {
    transition: all 0.5s ease;
    overflow: hidden;
}

.accordion-enter-from,
.accordion-leave-to {
    max-height: 0;
    opacity: 0;
    padding-top: 0;
    padding-bottom: 0;
}

.accordion-enter-to,
.accordion-leave-from {
    max-height: 1000px;
    opacity: 1;
}
</style>
