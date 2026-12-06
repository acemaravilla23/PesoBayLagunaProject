<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: String,
    componentName: String,
    srcSolid: String,
    srcOutline: String,
    alt: String,
});

</script>

<template>
    <li>
        <Link :href="route(href)" class="nav-link p-3 text-sm"
            :class="{ 'active-nav': $page.component === componentName }">
        <img class="outline-img" :src="srcOutline" :alt="alt" :class="{ 'hidden': $page.component === componentName }">
        <img class="solid-img" :src="srcSolid" :alt="alt" :class="{ 'block': $page.component === componentName }">
        <slot></slot>
        </Link>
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
