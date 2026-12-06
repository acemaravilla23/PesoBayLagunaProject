<script setup>
import { ref } from 'vue';
import SideBarLink from '@/Components/ui/SideBarLink.vue';

const props = defineProps({
    title: String,
    iconOutline: String,
    iconSolid: String,
    iconAlt: String,
    children: Array
});

const isOpen = ref(false);

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
};
</script>

<template>
    <div>
        <!-- Dropdown Button -->
        <button @click="toggleDropdown" type="button"
            class="flex items-center w-full p-2 text-base text-gray-900 transition duration-75 rounded-lg group hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700"
            aria-controls="dropdown-example" :aria-expanded="isOpen">
            <img :src="isOpen ? iconSolid : iconOutline" class="h-5 w-5" :alt="iconAlt" />
            <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">{{ title }}</span>
            <svg class="w-3 h-3" :class="{ 'rotate-180': isOpen }" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                fill="none" viewBox="0 0 10 6">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="m1 1 4 4 4-4" />
            </svg>
        </button>

        <!-- Dropdown Items -->
        <ul v-show="isOpen" id="dropdown-example" class="py-2 space-y-2">
            <li v-for="child in children" :key="child.href">
                <SideBarLink :href="child.href" :componentName="child.componentName"
                    :src-outline="child.srcOutline" :src-solid="child.srcSolid" :alt="child.alt">
                    {{ child.title }}
                </SideBarLink>
            </li>
        </ul>
    </div>
</template>

<style scoped>
.rotate-180 {
    transform: rotate(180deg);
}
</style>
