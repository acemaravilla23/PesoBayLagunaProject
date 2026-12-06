<script setup>
import AuthLayout from '@/Layouts/AuthLayout.vue';
import Title from '@/Components/Auth/Title.vue';
import PrimaryButton from '@/Components/Auth/PrimaryButton.vue';
import ExitButton from '@/Components/ui/ExitButton.vue';
import { Head } from '@inertiajs/vue3';
import Img from '@/Components/ui/Img.vue';

defineProps({
    user: Object,
    success_message: String,
    title: {
        type: String,
        default: 'Account Created Successfully!',
    },
    head_title: {
        type: String,
        default: 'Account Created - PESO Bay Laguna',
    },
    show_return_hint: {
        type: Boolean,
        default: true,
    },
    already_verified: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Head :title="head_title" />

    <AuthLayout>
        <ExitButton href="home" />

        <Title class="text-center">{{ title }}</Title>

        <div class="flex justify-center mb-6">
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
        </div>

        <div v-if="user?.firstname || user?.lastname || user?.email" class="text-center mb-6">
            <div class="text-lg font-semibold text-gray-800 mb-2">
                <span v-if="user?.firstname || user?.lastname">Welcome, {{ user.firstname }} {{ user.lastname }}!</span>
            </div>
            <div v-if="user?.email" class="text-sm text-gray-600 mb-1">{{ user.email }}</div>
        </div>

        <div class="text-center mb-6 text-gray-700">
            {{ success_message || 'Your New Applicant account has been verified and is now active.' }}
        </div>


        <div v-if="show_return_hint" class="text-center text-xs text-gray-500 mt-6">
            You can now close this browser tab and return to your mobile app.
        </div>
    </AuthLayout>
</template>
