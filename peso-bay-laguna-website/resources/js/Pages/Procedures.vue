<script setup>
import { Head } from '@inertiajs/vue3';
import WebLayout from '@/Layouts/WebLayout.vue';
import { Link } from '@inertiajs/vue3';

defineOptions({ layout: WebLayout });

// Background image for hero section
const heroBackgroundImage = '/images/logo/background.png';
</script>

<template>

    <Head title="PESO | Application Procedures" />

    <!-- Hero Section -->
    <section class="relative py-20 overflow-hidden">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
            :style="{ backgroundImage: `url(${heroBackgroundImage})` }">
            <div class="absolute inset-0 bg-gradient-to-br from-green-600/80 to-blue-700/80"></div>
        </div>
        <div class="relative z-10 container mx-auto px-4 top-10">
            <div class="text-center text-white">
                <h1 class="text-5xl md:text-6xl font-bold mb-6 animate-fade-in-up">SPES Application</h1>
                <p class="text-xl md:text-2xl max-w-3xl mx-auto leading-relaxed animate-fade-in-up animation-delay-200">
                    Step-by-step guide to apply for summer employment through SPES
                </p>
            </div>
        </div>
    </section>

    <!-- Application Steps Section -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-900 mb-4">How to Apply for SPES</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Follow these simple steps to apply for summer employment through the SPES program
                </p>
            </div>

            <div class="max-w-4xl mx-auto">
                <!-- Step 1 -->
                <div class="flex flex-col md:flex-row items-center mb-12 animate-fade-in-up">
                    <div class="md:w-1/3 mb-6 md:mb-0">
                        <div
                            class="w-20 h-20 bg-blue-600 text-white rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                            1
                        </div>
                    </div>
                    <div class="md:w-2/3">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">Check Eligibility</h3>
                        <p class="text-gray-600 leading-relaxed mb-4">
                            Before applying, ensure you meet the SPES eligibility criteria. You must be an enrolled SHS or College student from Bay, Laguna, at least 15 years old, and willing to work during summer break.
                        </p>
                        <ul class="text-gray-600 space-y-2">
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                Resident of Bay, Laguna
                            </li>
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                Enrolled SHS or College student
                            </li>
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                At least 15 years old
                            </li>
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                Good academic standing
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Step 2 -->
                <div
                    class="flex flex-col md:flex-row-reverse items-center mb-12 animate-fade-in-up animation-delay-200">
                    <div class="md:w-1/3 mb-6 md:mb-0">
                        <div
                            class="w-20 h-20 bg-green-600 text-white rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                            2
                        </div>
                    </div>
                    <div class="md:w-2/3">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">Submit Required Documents</h3>
                        <p class="text-gray-600 leading-relaxed mb-4">
                            Gather all necessary documents and submit them through the SPES application portal. Complete documentation ensures faster processing.
                        </p>
                        <ul class="text-gray-600 space-y-2">
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                Birth Certificate (PSA copy)
                            </li>
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                School Certification/Enrollment Form
                            </li>
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                Barangay Indigency Certificate
                            </li>
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                2x2 ID Picture
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="flex flex-col md:flex-row items-center mb-12 animate-fade-in-up animation-delay-400">
                    <div class="md:w-1/3 mb-6 md:mb-0">
                        <div
                            class="w-20 h-20 bg-purple-600 text-white rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                            3
                        </div>
                    </div>
                    <div class="md:w-2/3">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">Take Interview</h3>
                        <p class="text-gray-600 leading-relaxed mb-4">
                            Qualified applicants will be scheduled for an interview. The interview assesses your readiness for employment and helps determine your work placement preferences.
                        </p>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <p class="text-green-800 font-medium">
                                📝 Prepare to discuss your skills, work interests, and availability during summer break.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Step 4 -->
                <div
                    class="flex flex-col md:flex-row-reverse items-center mb-12 animate-fade-in-up animation-delay-600">
                    <div class="md:w-1/3 mb-6 md:mb-0">
                        <div
                            class="w-20 h-20 bg-orange-600 text-white rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                            4
                        </div>
                    </div>
                    <div class="md:w-2/3">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">Take Written Examination</h3>
                        <p class="text-gray-600 leading-relaxed mb-4">
                            Qualified applicants will be scheduled for a written examination. The exam tests basic skills and knowledge relevant to the SPES program.
                        </p>
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <p class="text-blue-800 font-medium">
                                📝 The exam covers general knowledge, basic skills, and situational questions.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Step 5 -->
                <div class="flex flex-col md:flex-row items-center mb-12 animate-fade-in-up animation-delay-800">
                    <div class="md:w-1/3 mb-6 md:mb-0">
                        <div
                            class="w-20 h-20 bg-teal-600 text-white rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                            5
                        </div>
                    </div>
                    <div class="md:w-2/3">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">Get Verified by PESO</h3>
                        <p class="text-gray-600 leading-relaxed mb-4">
                            PESO will review your application, documents, interview results, and examination scores to verify your eligibility and determine your acceptance into the SPES program.
                        </p>
                        <div class="bg-yellow-50 p-4 rounded-lg">
                            <p class="text-yellow-800 font-medium">
                                ⏳ This process may take a few days to weeks depending on the number of applicants.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Step 6 -->
                <div
                    class="flex flex-col md:flex-row-reverse items-center mb-12 animate-fade-in-up animation-delay-1000">
                    <div class="md:w-1/3 mb-6 md:mb-0">
                        <div
                            class="w-20 h-20 bg-indigo-600 text-white rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                            6
                        </div>
                    </div>
                    <div class="md:w-2/3">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">Sign SPES Contract</h3>
                        <p class="text-gray-600 leading-relaxed mb-4">
                            Accepted applicants will be required to sign a SPES contract outlining the terms and conditions of employment, including work duration, schedule, and compensation.
                        </p>
                        <div class="bg-indigo-50 p-4 rounded-lg">
                            <p class="text-indigo-800 font-medium">
                                📋 Read the contract carefully and ensure you understand all terms before signing.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Step 7 -->
                <div class="flex flex-col md:flex-row items-center animate-fade-in-up animation-delay-1200">
                    <div class="md:w-1/3 mb-6 md:mb-0">
                        <div
                            class="w-20 h-20 bg-emerald-600 text-white rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                            7
                        </div>
                    </div>
                    <div class="md:w-2/3">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">Get Deployed & Start Working</h3>
                        <p class="text-gray-600 leading-relaxed mb-4">
                            Successful applicants will attend orientation and receive their work assignments. You'll be deployed to partner organizations for 20-40 days of paid summer employment.
                        </p>
                        <div class="bg-purple-50 p-4 rounded-lg">
                            <p class="text-purple-800 font-medium">
                                🎉 Successful applicants will be deployed to government offices, private companies, schools, or NGOs!
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="py-20 bg-emerald-600">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl font-bold text-white mb-6">Ready to Join SPES?</h2>
            <p class="text-xl text-emerald-100 mb-8 max-w-2xl mx-auto">
                Apply for SPES today! Gain work experience and earn money this summer while developing your professional skills.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <Link href="/contact"
                    class="inline-block bg-white text-emerald-600 font-semibold py-4 px-8 rounded-lg text-lg transition-all duration-300 transform hover:scale-105">
                Apply for SPES
                </Link>
                <Link href="/contact"
                    class="inline-block bg-transparent border-2 border-white text-white hover:bg-white hover:text-emerald-600 font-semibold py-4 px-8 rounded-lg text-lg transition-all duration-300">
                Ask Questions
                </Link>
            </div>
        </div>
    </section>
</template>

<style scoped>
@keyframes fade-in-up {
    from {
        opacity: 0;
        transform: translateY(30px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in-up {
    animation: fade-in-up 0.8s ease-out forwards;
}

.animation-delay-200 {
    animation-delay: 0.2s;
    opacity: 0;
}

.animation-delay-400 {
    animation-delay: 0.4s;
    opacity: 0;
}

.animation-delay-600 {
    animation-delay: 0.6s;
    opacity: 0;
}

.animation-delay-800 {
    animation-delay: 0.8s;
    opacity: 0;
}

.animation-delay-1000 {
    animation-delay: 1.0s;
    opacity: 0;
}

.animation-delay-1200 {
    animation-delay: 1.2s;
    opacity: 0;
}
</style>
