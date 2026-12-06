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
});
</script>

<template>
    <Head title="Email Verified - PESO Bay Laguna" />

    <AuthLayout>
        <ExitButton href="home" />

        <Title class="text-center">Account Verified Successfully!</Title>

        <div class="flex justify-center mb-6">
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
        </div>

        <div class="text-center mb-6">
            <div class="text-lg font-semibold text-gray-800 mb-2">
                Welcome, {{ user.firstname }} {{ user.lastname }}!
            </div>
            <div class="text-sm text-gray-600 mb-1">
                📧 {{ user.email }}
            </div>
            <div class="inline-block bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-xs font-medium">
                {{ user.role }}
            </div>
        </div>

        <div class="text-center mb-6 text-gray-700">
            {{ success_message || 'Your administrator account has been verified and is now active.' }}
        </div>



        <div class="flex justify-center">
            <PrimaryButton type="button" onclick="window.location.href = '/admin/dashboard'">
                Continue to Dashboard
            </PrimaryButton>
        </div>
    </AuthLayout>
</template>
