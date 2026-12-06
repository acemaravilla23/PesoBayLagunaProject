<script setup>

import { Link } from '@inertiajs/inertia-vue3';

</script>

<template>

    <section class="bg-white">
        <div class="flex flex-col items-center justify-center h-screen mx-auto max-w-screen-sm text-center">
            <h1 class="mb-4 text-7xl tracking-tight font-extrabold lg:text-9xl text-blue-600">403</h1>
            <p class="mb-4 text-3xl tracking-tight font-bold text-gray-900 md:text-4xl">Access Denied.</p>
            <p class="mb-8 text-lg font-light text-gray-500">Sorry, you don't have permission to view this page.</p>
            <Link :href="route('home')"
                class="button-primary font-medium rounded-lg text-sm px-5 py-2.5 text-center my-4">
            Back
            to Homepage</Link>
        </div>
    </section>

</template>
