<script setup>

import Logo from '@/Components/ui/Logo.vue';
import Navlink from '@/Components/ui/Navlink.vue';

import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage()
const user = computed(() => page.props.auth?.user ?? null);
</script>

<template>
    <nav class="bg-white fixed w-full z-20 top-0 start-0 ">
        <div class="max-w-screen-xl flex flex-wrap items-center justify-between mx-auto p-4">

            <Logo to="home" logo="/images/logo/peso_logo.png" />

            <div class="flex md:order-2 space-x-3 md:space-x-0 rtl:space-x-reverse">

                <div v-if="user" class="flex items-center space-x-2">
                    <Link :href="route('logout')" type="button" method="post"
                        class="button-primary font-medium rounded-lg text-sm px-4 py-2 text-center">
                    Logout
                    </Link>
                    <!--
                    <Link :href="route('dashboard')" type="button" method="post"
                        class="button-secondary font-medium rounded-lg text-sm px-4 py-2 text-center">
                    Go To Dashboard
                    </Link> -->
                </div>

                <div v-else class="flex items-center space-x-2 ">
                    <Link :href="route('login')"
                        class="button-primary font-medium  rounded-lg text-sm px-4 py-2 text-center">
                    Login
                    </Link>
                </div>


                <button data-collapse-toggle="navbar-sticky" type="button"
                    class="inline-flex items-center p-2 w-10 h-10 justify-center text-sm text-gray-500 rounded-lg md:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200"
                    aria-controls="navbar-sticky" aria-expanded="false">
                    <span class="sr-only">Open main menu</span>
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 17 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M1 1h15M1 7h15M1 13h15" />
                    </svg>
                </button>
            </div>

            <div class="items-center justify-between hidden w-full md:flex md:w-auto md:order-1" id="navbar-sticky">
                <ul
                    class="flex flex-col p-4 md:p-0 mt-4 font-medium border border-gray-100 rounded-lg bg-gray-50 md:space-x-8 rtl:space-x-reverse md:flex-row md:mt-0 md:border-0 md:bg-white">

                    <Navlink href="home" componentName="Home">Home</Navlink>
                    <Navlink href="about" componentName="About">About</Navlink>
                    <Navlink href="services" componentName="Services">Services</Navlink>
                    <Navlink href="announcements" componentName="Announcements">Announcements</Navlink>
                    <Navlink href="contact" componentName="Contact">Contact</Navlink>
                </ul>
            </div>

        </div>
    </nav>
</template>
