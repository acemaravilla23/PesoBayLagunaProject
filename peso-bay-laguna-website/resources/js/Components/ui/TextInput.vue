<script setup>

const model = defineModel({
    type: null,
    required: true,
})

defineProps({
    id: String,
    label: String,
    type: {
        type: String,
        default: 'text'
    },
    name: String,
    placeholder: String,
    required: {
        type: Boolean,
        default: false
    },
    autocomplete: {
        type: String,
        default: 'off'
    },
    message: String,
    disabled: {
        type: Boolean,
        default: false
    },
});

</script>

<template>

    <div>
        <label :for="id" class="input-label text-xs">{{ label }}</label>
        <input :type="type" :name="name" :id="id" :placeholder="placeholder" :required="required"
            :autocomplete="autocomplete" v-model="model" :disabled="disabled"
            class="input-field py-2.5 text-sm rounded-md w-full" />
        <small class="text-red-500 text-xs" v-if="message">{{ message }}</small>
    </div>

</template>
