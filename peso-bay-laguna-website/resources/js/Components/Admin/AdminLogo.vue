<script setup>

import { Link } from '@inertiajs/vue3';

const menu = '/images/icons/menu.png';
const logo = '/images/logo/peso_logo.png';


</script>

<template>

    <div class="flex items-center justify-start rtl:justify-end">
        <button data-drawer-target="logo-sidebar" data-drawer-toggle="logo-sidebar" aria-controls="logo-sidebar"
            type="button"
            class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg xl:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200">
            <img :src="menu" class="h-4 w-4" alt="Menu Icon" />
        </button>
        <Link :href="route('dashboard')" class="flex ms-2 md:me-24">
        <img :src="logo" class="h-10 me-3" alt="Peso Logo" />
        <span class="self-center text-sm font-semibold sm:text-sm md:text-md lg:text-lg whitespace-nowrap">Welcome
            back, Admin!</span>
        </Link>
    </div>

</template>
