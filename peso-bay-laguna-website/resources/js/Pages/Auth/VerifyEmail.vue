<script setup>

import AuthLayout from '@/Layouts/AuthLayout.vue';
import Title from '@/Components/Auth/Title.vue';
import PrimaryButton from '@/Components/Auth/PrimaryButton.vue'
import ExitButton from '@/Components/ui/ExitButton.vue';
import { Head, useForm } from '@inertiajs/vue3';
import Img from '@/Components/ui/Img.vue';

const form = useForm({})

const submit = () => {
    form.post(route('verification.send'))
}

defineProps({
    status: String,
})

</script>

<template>

    <Head title="Email Verification" />

    <AuthLayout>
        <ExitButton href="register" />

        <Title class="text-center">Verify Email</Title>

        <div class="flex justify-center mb-6">
            <Img img="/images/icons/gmail.png" alt="Email Icon" />
        </div>

        <div class="text-center mb-4 text-gray-700">
            A verification email has been sent to:
            <span class="text-blue-600 font-semibold">{{ $page.props.auth.user.email }}</span>
        </div>

        <div class="my-6 text-sm text-gray-600 text-center">
            Please check your inbox (and spam folder) for the confirmation link. If you haven't received the email
            within a few minutes,
            <span class="font-semibold">click the button below to resend the email</span>.
        </div>

        <div class="text-center text-xs text-blue-600 font-medium mb-4" v-if="status">{{ status }}</div>

        <form @submit.prevent="submit" class="flex justify-center">

            <PrimaryButton type="submit" method="post" :disabled="form.processing">
                Resend Email Verification
            </PrimaryButton>

        </form>
    </AuthLayout>
</template>
