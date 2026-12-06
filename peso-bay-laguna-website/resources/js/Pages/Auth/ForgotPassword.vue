<script setup>

import AuthLayout from '@/Layouts/AuthLayout.vue';
import Title from '@/Components/Auth/Title.vue';
import TextInput from '@/Components/ui/TextInput.vue';
import PrimaryButton from '@/Components/Auth/PrimaryButton.vue'
import ExitButton from '@/Components/ui/ExitButton.vue';
import ShowMessage from '@/Components/ui/ShowMessage.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};

defineProps({
    status: String,
    success_title: String,
    success_body: String,
});
</script>

<template>

    <Head title="PESO | Forgot Password" />

    <ShowMessage v-if="status" message="Email Verification" :body="status" />

    <AuthLayout>

        <ExitButton href="login" />

        <Title>Forgot Password</Title>

        <div class="my-6 text-sm text-gray-600">
            Please provide the email linked with your account.
        </div>

        <form class="space-y-6" @submit.prevent="submit">

            <TextInput id="email" label="Username" type="email" name="email" placeholder="emailaddress@gmail.com"
                v-model="form.email" :message="form.errors.email" />

            <div class="text-xs text-gray-600 !mb-2">Not yet received?</div>

            <PrimaryButton type="submit" method="post" :disabled="form.processing">
                Resend Password Reset Link
            </PrimaryButton>
        </form>

    </AuthLayout>

</template>
