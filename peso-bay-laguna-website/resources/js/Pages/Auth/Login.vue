<script setup>
import AuthLayout from '@/Layouts/AuthLayout.vue';
import AuthTitle from '@/Components/Auth/AuthTitle.vue';
import ActionButton from '@/Components/Auth/ActionButton.vue';
import TextInput from '@/Components/ui/TextInput.vue';
import TextLink from '@/Components/ui/TextLink.vue';
import CheckBox from '@/Components/ui/CheckBox.vue';
import PrimaryButton from '@/Components/Auth/PrimaryButton.vue';
import ExitButton from '@/Components/ui/ExitButton.vue';
import ShowMessage from '@/Components/ui/ShowMessage.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import Swal from 'sweetalert2';

const form = useForm({
    email: null,
    password: null,
    remember: null,
});

// Show password functionality
const showPassword = ref(false);
const togglePasswordVisibility = () => {
    showPassword.value = !showPassword.value;
};

const submit = () => {
    form.post(route('login'), {
        onError: (errors) => {
            form.reset('password');
            const errorMessage = errors.email || 'An error occurred, please try again.';
            Swal.fire({
                title: 'Login Failed',
                text: errorMessage,
                icon: 'error',
                confirmButtonText: 'Okay'
            });
        },
        onSuccess: () => {
            showSuccessModal();
        }
    });
};

// Function to show SweetAlert for success
const showSuccessModal = () => {
    Swal.fire({
        title: 'Login Successful',
        text: 'You have successfully logged in!',
        icon: 'success',
        confirmButtonText: 'Okay'
    }).then((result) => {
        if (result.isConfirmed) {
            location.reload();
        }
    });
};

const props = defineProps({
    status: String,
});

</script>

<template>

    <Head title="PESO | Login" />

    <ShowMessage v-if="status" message="Password Reset Success" :body="status" />

    <AuthLayout>
        <ExitButton href="home" />
        <AuthTitle logo="/images/logo/peso_logo.png" lgu_logo="/images/logo/lgu_logo.png">
            PESO LOGIN
        </AuthTitle>

        <form class="space-y-4" @submit.prevent="submit"> <!-- Trigger form submission -->
            <TextInput id="email" label="Email" type="email" name="email" placeholder="emailaddress@gmail.com"
                v-model="form.email" :message="form.errors.email" />

            <div class="relative">
                <TextInput
                    id="password"
                    label="Password"
                    :type="showPassword ? 'text' : 'password'"
                    placeholder="••••••••"
                    v-model="form.password"
                    :message="form.errors.password"
                />
                <button
                    type="button"
                    @click="togglePasswordVisibility"
                    class="absolute right-3 top-8 text-gray-500 hover:text-gray-700 focus:outline-none"
                >
                    <svg v-if="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"></path>
                    </svg>
                </button>
            </div>

            <div class="flex items-center justify-between">
                <CheckBox name="remember" v-model="form.remember">Remember Me</CheckBox>
                <TextLink href="password.request">Forgot Password?</TextLink>
            </div>

            <!-- Updated Primary Button with Modal Trigger -->
            <PrimaryButton type="submit" :disabled="form.processing">
                Login
            </PrimaryButton>

            <!-- Register Button -->
            <!-- <ActionButton to="register" label="Register" text="Already have an account?" /> -->

        </form>
    </AuthLayout>
</template>
