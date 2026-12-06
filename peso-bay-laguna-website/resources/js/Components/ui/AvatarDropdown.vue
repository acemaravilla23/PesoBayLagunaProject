<script setup>
import { usePage, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage()
const user = computed(() => page.props.auth?.user ?? null);

const avatar = '/images/sample/sample_person.png';

</script>

<template>
    <img id="avatarButton" type="button" data-dropdown-toggle="userDropdown" data-dropdown-placement="bottom-start"
        class="w-10 h-10 object-cover rounded-full cursor-pointer border-2 border-white ring-1 ring-gray-800"
        :src="avatar" alt="User dropdown">

    <!-- Dropdown menu -->
    <div id="userDropdown" class="z-10 hidden bg-white divide-y divide-gray-100 rounded-lg shadow-sm w-44">
        <div class="px-4 py-3 text-sm text-gray-900">
            <div>{{ user.firstname }} {{ user.lastname }}</div>
            <div class="font-medium truncate">{{ user.email }}</div>
        </div>
        <ul class="py-2 text-sm text-gray-700" aria-labelledby="avatarButton">
            <li>
                <a href="#" class="block px-4 py-2 hover:bg-gray-100">Dashboard</a>
            </li>
        </ul>
        <div class="py-2">
            <Link :href="route('logout')" method="post" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
            Log out</Link>
        </div>
    </div>
</template>
