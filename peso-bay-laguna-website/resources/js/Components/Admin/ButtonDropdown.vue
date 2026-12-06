<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    componentName: String,
    srcSolid: String,
    srcOutline: String,
    alt: String,
});

</script>

<template>
    <li>
        <button type="button"
            class="nav-link p-3 flex items-center w-full text-sm text-gray-900 transition duration-75 rounded-lg group hover:bg-gray-100"
            aria-controls="dropdown-account-mgmt" data-collapse-toggle="dropdown-account-mgmt">
            <img class="outline-img" :src="srcOutline" :alt="alt"
                :class="{ 'hidden': $page.component === componentName }">
            <img class="solid-img" :src="srcSolid" :alt="alt" :class="{ 'block': $page.component === componentName }">
            <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Account Mgmt</span>
            <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="m1 1 4 4 4-4" />
            </svg>
        </button>
        <ul id="dropdown-account-mgmt" class="hidden py-2 space-y-2">
            <slot>

            </slot>
        </ul>
    </li>

</template>

<style scoped>
.nav-link {
    display: flex;
    align-items: center;
    gap: 1rem;
    color: var(--color-secondary-dark);
    border-radius: 0.375rem;
    transition: background-color var(--transition-speed), color var(--transition-speed), display var(--transition-speed);
}

.nav-link:hover {
    background-color: var(--color-primary);
    color: var(--color-text-white);
}

.nav-link img {
    width: 1.3rem;
    height: 1.3rem;
}

.nav-link:hover .solid-img {
    display: block;
}

.nav-link:hover .outline-img {
    display: none;
}

.outline-img {
    display: block;
}

.solid-img {
    display: none;
}

.active-nav {
    background-color: var(--color-primary);
    color: var(--color-text-white);
}

.hidden {
    display: none;
}

.block {
    display: block;
}
</style>
