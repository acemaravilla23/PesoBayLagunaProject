<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: String,
    componentName: String,

});

</script>

<template>
    <li>
        <Link :href="route(href)" class="nav-link" :class="{ 'active': $page.component === componentName }">
        <slot>
            <!-- Navlink Name -->
        </slot>
        </Link>
    </li>
</template>


<style scoped>
.nav-link {
    display: block;
    padding: 0.5rem 0.75rem;
    border-radius: 0.325rem;
    transition-property: color, background-color;
    transition-duration: 200ms;
    transition-timing-function: ease-in-out;

    color: rgb(17, 24, 39);
    background-color: transparent;
}

.nav-link:hover {
    background-color: rgb(243, 244, 246);
}

@media (min-width: 768px) {
    .nav-link {
        padding: 0;
    }

    .nav-link:hover {
        background-color: transparent;
        color: rgb(29, 78, 216);
    }
}

.nav-link.active {
    color: rgb(255, 255, 255);
    background-color: rgb(29, 78, 216);
    font-weight: bold;
}

@media (min-width: 768px) {
    .nav-link.active {
        background-color: transparent;
        color: rgb(29, 78, 216);
    }
}
</style>
