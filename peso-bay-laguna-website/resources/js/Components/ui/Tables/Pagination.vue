<script setup>

defineProps({
    disabledPrev: String,
    disabledNext: String,
    from: Number,
    to: Number,
    total: Number
})

</script>

<template>

    <!-- Pagination -->
    <div class="flex flex-row items-center justify-center space-x-2 mt-4">
        <!-- Prev Button -->
        <a href="#"
            class="flex items-center justify-center px-3 h-8 text-xs font-medium text-white bg-blue-600 rounded-s hover:bg-blue-700"
            :class="{ 'cursor-not-allowed opacity-50': disabledPrev }">
            Prev
        </a>

        <!-- Help Text -->
        <span class="text-xs text-gray-700">
            Showing <span class="font-semibold text-blue-600">{{ from }}</span>
            to <span class="font-semibold text-blue-600">{{ to }}</span>
            of <span class="font-semibold text-blue-600">{{ total }}</span> Entries
        </span>

        <!-- Next Button -->
        <a href="#"
            class="flex items-center justify-center px-3 h-8 text-xs font-medium text-white bg-blue-600 border-0 border-s border-blue-700 rounded-e hover:bg-blue-700"
            :class="{ 'cursor-not-allowed opacity-50': disabledNext }">
            Next
        </a>
    </div>

</template>
