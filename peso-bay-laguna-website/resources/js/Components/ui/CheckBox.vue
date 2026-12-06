<script setup>

const model = defineModel();

defineProps({
    name: String,
});

</script>


<template>

    <div class="flex items-center">
        <input type="checkbox" v-model="model" :id="name"
            class="w-4 h-4 border border-gray-300 rounded bg-gray-50 focus:ring-3 focus:ring-primary-300" />
        <label class="ml-2 text-xs text-gray-600" :for="name">
            <slot>
                <!-- Checkbox Name -->
            </slot>
        </label>
    </div>

</template>
