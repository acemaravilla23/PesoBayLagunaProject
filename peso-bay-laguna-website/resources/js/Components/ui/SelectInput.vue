<script setup>

defineProps({
    id: String,
    label: String,
    name: String,
    required: {
        type: Boolean,
        default: false
    },
});

</script>

<template>

    <div>
        <label :for="id" class="input-label text-xs">{{ label }}</label>
        <select
            :name="name"
            :id="id"
            class="input-field py-2 text-sm rounded-lg"
            :required="required">
            <option value="" disabled selected>Select Gender</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
        </select>
    </div>

</template>
