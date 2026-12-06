<script setup>

import AuthLayout from '@/Layouts/AuthLayout.vue';
import Title from '@/Components/Auth/Title.vue';
import TextInput from '@/Components/ui/TextInput.vue';
import PrimaryButton from '@/Components/Auth/PrimaryButton.vue'
import ExitButton from '@/Components/ui/ExitButton.vue';
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import zxcvbn from 'zxcvbn';

const showPassword = ref(false);
const passwordType = ref('password');
const passwordStrength = ref(null);
const passwordScore = ref(0);

const evaluatePasswordStrength = (password) => {
    const result = zxcvbn(password);
    passwordStrength.value = result.feedback.suggestions.join(' ') || 'Good password';
    passwordScore.value = result.score;
};

const togglePasswordVisibility = () => {
    passwordType.value = showPassword.value ? 'text' : 'password';
};

const props = defineProps({
    token: String,
    email: String,
})

const form = useForm({
    token: props.token,
    email: props.email,
    password: "",
    password_confirmation: "",
});

const submit = () => {
    form.post(route('password.update'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

</script>

<template>

    <Head title="PESO | Reset Password" />

    <AuthLayout>

        <ExitButton href="home" />

        <Title>Reset Password</Title>

        <form class="space-y-4" @submit.prevent="submit">

            <div class="my-6 text-sm text-gray-600">
                Please provide a new password for your account.
            </div>

            <TextInput id="email" label="Username" type="email" name="email" placeholder="emailaddress@gmail.com"
                v-model="form.email" :message="form.errors.email" />

            <TextInput id="password" label="New Password" :type="passwordType" placeholder="••••••••"
                v-model="form.password" :message="form.errors.password"
                @input="evaluatePasswordStrength(form.password)" />

            <div v-if="passwordStrength" class="text-xs text-gray-600">

                <div v-if="passwordScore === 0" class="text-red-600 text-xs mb-2">
                    Password is too weak
                </div>
                <div v-else-if="passwordScore === 1" class="text-red-600 text-xs mb-2">
                    Password is weak
                </div>
                <div v-else-if="passwordScore === 2" class="text-yellow-600 text-xs mb-2">
                    Password is okay
                </div>
                <div v-else-if="passwordScore === 3" class="text-green-600 text-xs mb-2">
                    Password is good
                </div>
                <div v-else-if="passwordScore === 4" class="text-green-600 text-xs mb-2 font-semibold">
                    Password is strong
                </div>
                <div :class="[
                    passwordScore >= 2 ? 'text-gray-400' : 'text-gray-400',
                    'font-medium'
                ]">
                    <li>Must be at least 8 characters.</li>
                    <li>Must have lowercase and uppercase letters</li>
                    <li>Include at least one number or special character.</li>
                </div>
            </div>

            <TextInput id="password_confirmation" label="Confirm Password" :type="passwordType" placeholder="••••••••"
                v-model="form.password_confirmation" />

            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input id="show_password" type="checkbox" v-model="showPassword" @change="togglePasswordVisibility"
                        class="w-4 h-4 border border-gray-300 rounded bg-gray-50 focus:ring-3 focus:ring-primary-300" />
                    <label for="show_password" class="ml-2 text-xs text-gray-600">
                        Show Password
                    </label>
                </div>
            </div>

            <PrimaryButton type="submit" method="post" :disabled="form.processing">
                Reset Password
            </PrimaryButton>

        </form>

    </AuthLayout>

</template>
