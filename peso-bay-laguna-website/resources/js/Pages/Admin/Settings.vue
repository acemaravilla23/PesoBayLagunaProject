<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MainTitle from '@/Components/Admin/MainTitle.vue';
import { ref, computed, onMounted } from 'vue';
import { router, Head, useForm } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

// ============================================================================
// PROPS
// ============================================================================
const props = defineProps({
    user: Object,
});

// ============================================================================
// FORM DATA
// ============================================================================
const profileForm = useForm({
    firstname: '',
    lastname: '',
    phone: '',
    bio: '',
    department: '',
    position: '',
    profile_picture: null,
});

const emailForm = useForm({
    email: '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// ============================================================================
// STATE MANAGEMENT
// ============================================================================
const activeTab = ref('profile');
const showPasswordForm = ref(false);
const showEmailForm = ref(false);
const imagePreview = ref(null);

// ============================================================================
// COMPUTED PROPERTIES
// ============================================================================
const fullName = computed(() => {
    return `${props.user?.firstname || ''} ${props.user?.lastname || ''}`.trim();
});

const profilePictureUrl = computed(() => {
    if (props.user?.admin_info?.profile_picture) {
        return `/uploads/admin/profile/${props.user.admin_info.profile_picture}`;
    }
    return '/images/sample/sample_person.png';
});

// ============================================================================
// METHODS
// ============================================================================
const initializeForms = () => {
    // Profile form
    profileForm.firstname = props.user?.firstname || '';
    profileForm.lastname = props.user?.lastname || '';
    profileForm.phone = props.user?.admin_info?.phone || '';
    profileForm.bio = props.user?.admin_info?.bio || '';
    profileForm.department = props.user?.admin_info?.department || '';
    profileForm.position = props.user?.admin_info?.position || '';

    // Email form
    emailForm.email = props.user?.email || '';

    // Set image preview
    if (props.user?.admin_info?.profile_picture) {
        imagePreview.value = profilePictureUrl.value;
    }
};

const switchTab = (tab) => {
    activeTab.value = tab;
    showPasswordForm.value = false;
    showEmailForm.value = false;
};

const handleImageChange = (event) => {
    const file = event.target.files[0];
    if (file) {
        // Validate file type
        if (!file.type.startsWith('image/')) {
            Swal.fire({
                title: 'Invalid File Type',
                text: 'Please select an image file (JPEG, PNG, JPG, GIF).',
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay',
            });
            return;
        }

        // Validate file size (2MB max)
        if (file.size > 2 * 1024 * 1024) {
            Swal.fire({
                title: 'File Too Large',
                text: 'Please select an image file smaller than 2MB.',
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Okay',
            });
            return;
        }

        profileForm.profile_picture = file;

        // Create preview
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreview.value = e.target.result;
        };
        reader.readAsDataURL(file);
    }
};

const removeImage = () => {
    profileForm.profile_picture = null;
    imagePreview.value = profilePictureUrl.value;

    // Reset file input
    const fileInput = document.getElementById('profile-picture');
    if (fileInput) {
        fileInput.value = '';
    }
};

const handlePhoneInput = (event) => {
    // Remove any non-digit characters
    let value = event.target.value.replace(/\D/g, '');

    // Limit to 11 digits
    if (value.length > 11) {
        value = value.slice(0, 11);
    }

    // Update the form value
    profileForm.phone = value;

    // Update the input value
    event.target.value = value;
};

const submitProfile = () => {
    Swal.fire({
        title: 'Update Profile?',
        text: 'Are you sure you want to update your profile information?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Update!'
    }).then((result) => {
        if (result.isConfirmed) {
            profileForm.post(route('settings.profile'), {
                onSuccess: () => {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Profile updated successfully.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                },
                onError: (errors) => {
                    let errorMessage = 'Please check the following errors:\n';
                    Object.values(errors).forEach(error => {
                        errorMessage += `• ${error}\n`;
                    });

                    Swal.fire({
                        title: 'Validation Error',
                        text: errorMessage,
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                        confirmButtonText: 'Okay',
                    });
                }
            });
        }
    });
};

const submitEmail = () => {
    Swal.fire({
        title: 'Update Email?',
        text: 'Changing your email will require verification. You will need to verify your new email address.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Update!'
    }).then((result) => {
        if (result.isConfirmed) {
            emailForm.put(route('settings.email'), {
                onSuccess: () => {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Email updated successfully. Please check your new email for verification.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    showEmailForm.value = false;
                },
                onError: (errors) => {
                    let errorMessage = 'Please check the following errors:\n';
                    Object.values(errors).forEach(error => {
                        errorMessage += `• ${error}\n`;
                    });

                    Swal.fire({
                        title: 'Validation Error',
                        text: errorMessage,
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                        confirmButtonText: 'Okay',
                    });
                }
            });
        }
    });
};

const submitPassword = () => {
    Swal.fire({
        title: 'Update Password?',
        text: 'Are you sure you want to change your password?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Update!'
    }).then((result) => {
        if (result.isConfirmed) {
            passwordForm.put(route('settings.password'), {
                onSuccess: () => {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Password updated successfully.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                    passwordForm.reset();
                    showPasswordForm.value = false;
                },
                onError: (errors) => {
                    let errorMessage = 'Please check the following errors:\n';
                    Object.values(errors).forEach(error => {
                        errorMessage += `• ${error}\n`;
                    });

                    Swal.fire({
                        title: 'Validation Error',
                        text: errorMessage,
                        icon: 'error',
                        confirmButtonColor: '#ef4444',
                        confirmButtonText: 'Okay',
                    });
                }
            });
        }
    });
};

const deleteProfilePicture = () => {
    Swal.fire({
        title: 'Delete Profile Picture?',
        text: 'This will permanently delete your profile picture.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Delete!'
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('settings.profile-picture'), {
                onSuccess: () => {
                    // Update the preview to default image
                    imagePreview.value = '/images/sample/sample_person.png';

                    Swal.fire({
                        title: 'Deleted!',
                        text: 'Profile picture has been deleted.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Okay',
                    });
                }
            });
        }
    });
};

// ============================================================================
// LIFECYCLE HOOKS
// ============================================================================
onMounted(() => {
    initializeForms();
});

</script>

<template>

    <Head title="PESO | Settings"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Settings" subtitle="Manage your account settings and preferences." />
            </div>

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

                <!-- Profile Header -->
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-6 rounded-lg mb-6">
                    <div class="flex items-center space-x-6">
                        <div class="relative">
                            <img :src="imagePreview || profilePictureUrl" alt="Profile Picture"
                                class="w-24 h-24 rounded-full object-cover border-4 border-white shadow-lg">
                            <div class="absolute -bottom-2 -right-2">
                                <div class="button-primary p-2 rounded-md">
                                    <label for="profile-picture"
                                    class="text-white cursor-pointer">
                                    <svg class="w-5 h-5 " fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z">
                                        </path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    </label>
                                </div>
                                <input id="profile-picture" type="file" accept="image/*"
                                    @change="handleImageChange" class="hidden" >
                            </div>
                        </div>
                        <div class="flex-1">
                            <h2 class="text-2xl font-bold text-gray-900">{{ fullName }}</h2>
                            <p class="text-gray-600">{{ props.user?.admin_info?.position || 'Administrator' }}</p>
                            <p class="text-sm text-gray-500">{{ props.user?.admin_info?.department || 'PESO Bay Laguna' }}</p>
                            <div class="flex items-center mt-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs font-medium bg-blue-100 text-blue-800">
                                    {{ props.user?.role || 'Admin' }}
                                </span>
                                <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs font-medium"
                                    :class="props.user?.email_verified_at ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                    {{ props.user?.email_verified_at ? 'Verified' : 'Unverified' }}
                                </span>
                            </div>
                        </div>
                        <div class="flex space-x-2">
                            <button @click="removeImage" v-if="profileForm.profile_picture"
                                class="px-4 py-2 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors">
                                Remove New Image
                            </button>
                            <button @click="deleteProfilePicture" v-if="props.user?.admin_info?.profile_picture && !profileForm.profile_picture"
                                class="px-4 py-2 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors">
                                Delete Picture
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="border-b border-gray-200 mb-6">
                    <nav class="-mb-px flex space-x-8">
                        <button @click="switchTab('profile')" :class="[
                            activeTab === 'profile'
                                ? 'border-blue-500 text-blue-600'
                                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                            'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
                        ]">
                            Profile Information
                        </button>
                        <button @click="switchTab('security')" :class="[
                            activeTab === 'security'
                                ? 'border-blue-500 text-blue-600'
                                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                            'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
                        ]">
                            Security
                        </button>
                    </nav>
                </div>

                <!-- Profile Tab -->
                <div v-if="activeTab === 'profile'" class="space-y-6">
                    <form @submit.prevent="submitProfile" class="space-y-6">

                        <!-- Basic Information -->
                        <div class="bg-gray-50 rounded-lg p-6">
                            <h4 class="text-lg font-semibold text-gray-900 mb-4">Profile Information</h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="input-label text-xs">
                                        First Name <span class="text-red-500">*</span>
                                    </label>
                                    <input v-model="profileForm.firstname" type="text" required
                                        class="input-field py-2.5 text-sm rounded-md w-full !bg-white">
                                    <div v-if="profileForm.errors.firstname" class="text-red-500 text-xs">
                                        {{ profileForm.errors.firstname }}
                                    </div>
                                </div>

                                <div>
                                    <label class="input-label text-xs">
                                        Last Name <span class="text-red-500">*</span>
                                    </label>
                                    <input v-model="profileForm.lastname" type="text" required
                                        class="input-field py-2.5 text-sm rounded-md w-full !bg-white">
                                    <div v-if="profileForm.errors.lastname" class="mt-1 text-sm text-red-600">
                                        {{ profileForm.errors.lastname }}
                                    </div>
                                </div>

                                <div>
                                    <label class="input-label text-xs">
                                        Phone Number
                                    </label>
                                    <input v-model="profileForm.phone" type="tel" placeholder="09123456789" maxlength="11"
                                        @input="handlePhoneInput"
                                        class="input-field py-2.5 text-sm rounded-md w-full !bg-white">
                                    <div v-if="profileForm.errors.phone" class="mt-1 text-sm text-red-600">
                                        {{ profileForm.errors.phone }}
                                    </div>
                                </div>

                                <div>
                                    <label class="input-label text-xs">
                                        Position
                                    </label>
                                    <input v-model="profileForm.position" type="text"
                                        class="input-field py-2.5 text-sm rounded-md w-full !bg-white" placeholder="Enter position">
                                    <small v-if="profileForm.errors.position" class="mt-1 text-sm text-red-600">
                                        {{ profileForm.errors.position }}
                                    </small>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="input-label text-xs">
                                        Department
                                    </label>
                                    <input v-model="profileForm.department" type="text"
                                        class="input-field py-2.5 text-sm rounded-md w-full !bg-white" placeholder="Enter department">
                                    <div v-if="profileForm.errors.department" class="mt-1 text-sm text-red-600">
                                        {{ profileForm.errors.department }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bio -->
                        <div class="bg-gray-50 rounded-lg p-6">
                            <h4 class="text-lg font-semibold text-gray-900 mb-4">Bio</h4>

                            <div>
                                <label class="input-label text-xs">
                                    About You
                                </label>
                                <textarea v-model="profileForm.bio" rows="4"
                                    class="input-field py-2.5 text-sm rounded-md w-full !bg-white"
                                    placeholder="Tell us about yourself..."></textarea>
                                <small v-if="profileForm.errors.bio" class="mt-1 text-sm text-red-600">
                                    {{ profileForm.errors.bio }}
                                </small>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="flex justify-end">
                            <button type="submit" :disabled="profileForm.processing"
                                class="button-primary px-4 py-2 text-sm rounded-lg font-medium whitespace-nowrap">
                                <span v-if="profileForm.processing">Updating...</span>
                                <span v-else>Update Profile</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Security Tab -->
                <div v-if="activeTab === 'security'" class="space-y-6">

                    <!-- Email Section -->
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h4 class="text-lg font-semibold text-gray-900 mb-4">Email Address</h4>

                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-sm text-gray-900">{{ props.user?.email }}</p>
                                <p class="text-xs" :class="props.user?.email_verified_at ? 'text-green-600' : 'text-red-600'">
                                    {{ props.user?.email_verified_at ? 'Verified' : 'Unverified - Please verify your email' }}
                                </p>
                            </div>
                            <button @click="showEmailForm = !showEmailForm" v-if="!showEmailForm"
                                class="button-primary px-4 py-2 text-sm rounded-lg font-medium whitespace-nowrap">
                                Change Email
                            </button>
                        </div>

                        <form v-if="showEmailForm" @submit.prevent="submitEmail" class="space-y-4">
                            <div>
                                <label class="input-label text-xs">
                                    New Email Address
                                </label>
                                <input v-model="emailForm.email" type="email" required
                                    class="input-field py-2.5 text-sm rounded-md w-full !bg-white">
                                <div v-if="emailForm.errors.email" class="mt-1 text-sm text-red-600">
                                    {{ emailForm.errors.email }}
                                </div>
                            </div>

                            <div class="flex space-x-3">
                                <button type="submit" :disabled="emailForm.processing"
                                    class="button-primary px-4 py-2 text-sm rounded-lg font-medium whitespace-nowrap">
                                    <span v-if="emailForm.processing">Updating...</span>
                                    <span v-else">Update Email</span>
                                </button>
                                <button type="button" @click="showEmailForm = false"
                                    class="button-secondary px-4 py-2 text-sm rounded-lg font-medium whitespace-nowrap">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Password Section -->
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h4 class="text-lg font-semibold text-gray-900 mb-4">Password</h4>

                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-sm text-gray-900">••••••••••••</p>
                                <p class="text-xs text-gray-500">
                                    Last updated: {{ props.user?.updated_at ? new Date(props.user.updated_at).toLocaleDateString('en-US', {
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric',
                                        hour: '2-digit',
                                        minute: '2-digit'
                                    }) : 'Never' }}
                                </p>
                            </div>
                            <button @click="showPasswordForm = !showPasswordForm" v-if="!showPasswordForm"
                                class="button-primary px-4 py-2 text-sm rounded-lg font-medium whitespace-nowrap">
                                Change Password
                            </button>
                        </div>

                        <form v-if="showPasswordForm" @submit.prevent="submitPassword" class="space-y-4">
                            <div>
                                <label class="input-label text-xs">
                                    Current Password <span class="text-red-500">*</span>
                                </label>
                                <input v-model="passwordForm.current_password" type="password" required
                                    class="input-field py-2.5 text-sm rounded-md w-full !bg-white" placeholder="Enter current password">
                                <small v-if="passwordForm.errors.current_password" class="mt-1 text-sm text-red-600">
                                    {{ passwordForm.errors.current_password }}
                                </small>
                            </div>

                            <div>
                                <label class="input-label text-xs">
                                    New Password <span class="text-red-500">*</span>
                                </label>
                                <input v-model="passwordForm.password" type="password" required
                                    class="input-field py-2.5 text-sm rounded-md w-full !bg-white" placeholder="Enter new password">
                                <p class="text-xs text-gray-500 mt-1">
                                    Password must be 8-20 characters with uppercase, lowercase, number, and special character.
                                </p>
                                <small v-if="passwordForm.errors.password" class="mt-1 text-sm text-red-600">
                                    {{ passwordForm.errors.password }}
                                </small>
                            </div>

                            <div>
                                <label class="input-label text-xs">
                                    Confirm New Password <span class="text-red-500">*</span>
                                </label>
                                <input v-model="passwordForm.password_confirmation" type="password" required
                                    class="input-field py-2.5 text-sm rounded-md w-full !bg-white" placeholder="Re-enter new password">
                                <div v-if="passwordForm.errors.password_confirmation" class="mt-1 text-sm text-red-600">
                                    {{ passwordForm.errors.password_confirmation }}
                                </div>
                            </div>

                            <div class="flex space-x-3">
                                <button type="submit" :disabled="passwordForm.processing"
                                    class="button-primary px-4 py-2 text-sm rounded-lg font-medium whitespace-nowrap">
                                    <span v-if="passwordForm.processing">Updating...</span>
                                    <span v-else>Update Password</span>
                                </button>
                                <button type="button" @click="showPasswordForm = false; passwordForm.reset();"
                                    class="button-secondary px-4 py-2 text-sm rounded-lg font-medium whitespace-nowrap">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>
</template>
