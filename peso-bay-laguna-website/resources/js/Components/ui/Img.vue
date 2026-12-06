<script setup>

defineProps({
    img: String,
    alt: String,
});

</script>

<template>
    <img :src="img" :alt="alt">
</template>
