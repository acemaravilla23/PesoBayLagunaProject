<script setup>
import { ref, onMounted } from 'vue';

const showAlert = ref(true);

defineProps({
    message: String,
    body: String,
});

onMounted(() => {
    setTimeout(() => {
        showAlert.value = false;
    }, 3000);
});

const closeAlert = () => {
    showAlert.value = false;
};
</script>

<template>
    <div v-if="showAlert"
        class="fixed bottom-4 right-4 bg-teal-100 border-t-4 border-blue-500 rounded-b text-teal-900 px-4 py-3 shadow-md"
        role="alert">
        <div class="flex items-center">
            <div class="py-1">
                <svg class="fill-current h-6 w-6 text-blue-500 mr-4" xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 20 20">
                    <path
                        d="M16.293 5.293a1 1 0 0 1 0 1.414L9 13.414l-3.707-3.707a1 1 0 1 1 1.414-1.414L9 10.586l7.293-7.293a1 1 0 0 1 1.414 0z" />
                </svg>
            </div>
            <div class="flex-1 mr-5">
                <p class="font-bold text-sm text-blue-500">{{ message }}</p>
                <p class="text-xs">{{ body }}</p>
            </div>
            <div>
                <button @click="closeAlert" class="text-blue-500 absolute top-3 right-3">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.fixed {
    z-index: 9999;
}
</style>
