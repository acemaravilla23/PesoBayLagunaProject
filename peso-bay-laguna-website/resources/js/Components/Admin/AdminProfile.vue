<script setup>
import { ref, computed } from 'vue';
import Swal from 'sweetalert2';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth.user);

const isProfileOpen = ref(false);

const profile = computed(() => {
    if (user.value?.profile_picture) {
        return `/uploads/admin/profile/${user.value.profile_picture}`;
    }
    return '/images/sample/sample_person.png';
});


const confirmLogout = () => {
    Swal.fire({
        title: 'Are you sure?',
        text: "You want to logout from the system?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, logout!',
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = route('logout');

            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrfToken;
            form.appendChild(tokenInput);

            const successInput = document.createElement('input');
            successInput.type = 'hidden';
            successInput.name = 'logout_success';
            successInput.value = '1';
            form.appendChild(successInput);

            document.body.appendChild(form);
            form.submit();
        }
    });
};
</script>

<template>
    <!-- Profile -->
    <div class="flex items-center justify-end ms-2">
        <div>
            <button @click="isProfileOpen = !isProfileOpen" type="button"
                class="flex text-sm bg-gray-800 rounded-full focus:ring-4 focus:ring-gray-300 cursor-pointer">
                <div class="p-0.5 rounded-full bg-gray-400">
                    <div class="rounded-full bg-white p-0.5">
                        <img :src="profile" class="w-7 h-7 rounded-full object-cover object-center" alt="user photo">
                    </div>
                </div>
            </button>
        </div>
        <div v-show="isProfileOpen" @click.away="isProfileOpen = false" @mouseleave="isProfileOpen = false"
            class="absolute right-0 z-50 my-4 text-base list-none bg-white divide-y divide-gray-100 rounded-sm shadow-sm top-full">
            <div class="px-4 py-3" role="none">
                <div class="flex items-center justify-between w-full">
                    <p class="text-sm text-gray-900" role="none">{{ user.firstname }} {{ user.lastname }}</p>
                    <span class="bg-blue-100 text-blue-800 text-xs ml-6 font-medium px-2.5 py-0.5 rounded-sm">{{ user.role }}</span>
                </div>
                <p class="text-sm font-medium text-gray-900 truncate" role="none">
                    {{ user.email }}</p>
            </div>

            <ul class="py-1" role="none">

                <li class="flex items-center justify-start p-2 ml-2">
                    <button @click="confirmLogout" type="button"
                        class="button-primary rounded-md px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        Logout
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
