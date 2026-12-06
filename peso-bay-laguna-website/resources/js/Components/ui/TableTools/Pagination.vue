<script setup>
const props = defineProps({
    prevPageUrl: String,
    nextPageUrl: String,
    from: Number,
    to: Number,
    total: Number
});

const emit = defineEmits(['prev', 'next']);

const goToPrev = () => {
    if (props.prevPageUrl) {
        emit('prev', props.prevPageUrl);
    }
};

const goToNext = () => {
    if (props.nextPageUrl) {
        emit('next', props.nextPageUrl);
    }
};
</script>

<template>
    <div class="flex flex-row items-center justify-center space-x-2 mt-4">
        <!-- Prev Button -->
        <button @click="goToPrev"
            class="flex items-center justify-center px-3 h-8 text-xs font-medium text-white bg-blue-600 rounded-s hover:bg-blue-700"
            :class="{ 'cursor-not-allowed opacity-50': !prevPageUrl }">
            Prev
        </button>

        <!-- Help Text -->
        <span class="text-xs text-gray-700">
            Showing <span class="font-semibold text-blue-600">{{ from }}</span>
            to <span class="font-semibold text-blue-600">{{ to }}</span>
            of <span class="font-semibold text-blue-600">{{ total }}</span> Entries
        </span>

        <!-- Next Button -->
        <button @click="goToNext"
            class="flex items-center justify-center px-3 h-8 text-xs font-medium text-white bg-blue-600 border-0 border-s border-blue-700 rounded-e hover:bg-blue-700"
            :class="{ 'cursor-not-allowed opacity-50': !nextPageUrl }">
            Next
        </button>
    </div>
</template>
