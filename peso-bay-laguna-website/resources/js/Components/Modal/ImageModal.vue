<script setup>
import { Transition } from 'vue';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    isOpen: {
        type: Boolean,
        default: false
    },
    imageUrl: {
        type: String,
        default: ''
    },
    imageAlt: {
        type: String,
        default: 'Image'
    }
});

// ============================================================================
// EMITS
// ============================================================================
const emit = defineEmits(['close']);

// ============================================================================
// METHODS
// ============================================================================
const closeModal = () => {
    emit('close');
};

// Close on escape key
const handleKeydown = (event) => {
    if (event.key === 'Escape') {
        closeModal();
    }
};

// Add event listener when modal opens
if (props.isOpen) {
    document.addEventListener('keydown', handleKeydown);
} else {
    document.removeEventListener('keydown', handleKeydown);
}
</script>

<template>
    <!-- Background Overlay -->
    <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 bg-black bg-opacity-90 z-50 flex items-center justify-center p-4" @click="closeModal">
            <!-- Close button -->
            <button @click="closeModal"
                class="absolute top-4 right-4 text-white hover:text-gray-300 transition-colors z-10">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <!-- Image container -->
            <div class="max-w-7xl max-h-full flex items-center justify-center" @click.stop>
                <img :src="imageUrl" :alt="imageAlt"
                    class="max-w-full max-h-full object-contain rounded-lg shadow-2xl">
            </div>

            <!-- Instructions -->
            <div class="absolute bottom-4 left-1/2 transform -translate-x-1/2 text-white text-sm opacity-75">
                Click outside or press ESC to close
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from, .fade-leave-to {
    opacity: 0;
}
</style>
