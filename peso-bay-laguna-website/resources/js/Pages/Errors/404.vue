<script setup>

import { Link } from '@inertiajs/inertia-vue3';

</script>

<template>


    <section class="bg-white">
        <div class="flex flex-col items-center justify-center h-screen mx-auto max-w-screen-sm text-center">
            <h1 class="mb-4 text-7xl tracking-tight font-extrabold lg:text-9xl text-blue-600">404</h1>
            <p class="mb-4 text-3xl tracking-tight font-bold text-gray-900 md:text-4xl">Something's missing.</p>
            <p class="mb-8 text-lg font-light text-gray-500">Sorry, we can't find that page. You'll find lots to
                explore on the home page. </p>
            <Link :href="route('home')" class="button-primary font-medium rounded-lg text-md px-5 py-2.5 text-center">
            Back
            to Homepage</Link>
        </div>
    </section>

</template>
