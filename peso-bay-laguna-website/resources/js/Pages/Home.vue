<script setup>
import { Head } from '@inertiajs/vue3';
import WebLayout from '@/Layouts/WebLayout.vue';
import { Link } from '@inertiajs/vue3';

defineOptions({ layout: WebLayout });

// Background image for hero section
const heroBackgroundImage = '/images/logo/background.png';
</script>

<template>

    <Head title="PESO | Homepage" />

    <!-- Hero Section -->
    <section class="hero-section relative h-screen overflow-hidden">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
            :style="{ backgroundImage: `url(${heroBackgroundImage})` }">
            <div class="absolute inset-0 bg-gradient-to-br from-green-600/80 to-blue-700/80"></div>
        </div>

        <div class="relative z-10 flex items-center justify-center h-full">
            <div class="text-center text-white px-4 max-w-4xl mx-auto">
                <h1 class="text-5xl md:text-7xl font-bold mb-6 animate-fade-in-up">
                    PESO Bay Laguna
                </h1>
                <h2 class="text-2xl md:text-3xl font-light mb-6 animate-fade-in-up animation-delay-200">
                    Special Program for Employment of Students
                </h2>
                <p class="text-lg md:text-xl mb-8 leading-relaxed animate-fade-in-up animation-delay-400">
                    Gain valuable work experience and earn while studying through our SPES program.
                </p>
                <div class="animate-fade-in-up animation-delay-600 flex gap-4 justify-center">
                    <Link href="/procedures"
                        class="inline-block bg-blue-600 text-white font-semibold py-4 px-8 rounded-lg text-lg transition-all duration-300 transform hover:scale-105 shadow-lg">
                    Download App
                    </Link>

                    <Link href="/procedures"
                        class="inline-block font-semibold border py-4 px-8 rounded-lg text-lg transition-all duration-300 transform hover:scale-105 shadow-lg ">
                    Learn More
                    </Link>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-900 mb-4">Why Join PESO Bay Laguna SPES?</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Earn while you learn! Gain work experience, develop professional skills, and receive wages during summer through our employment program for students.
                </p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <div
                    class="text-center p-8 bg-white rounded-lg shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253">
                            </path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-4">Real Work Experience</h3>
                    <p class="text-gray-600">Gain hands-on work experience in government offices, private companies, and NGOs during your summer break.</p>
                </div>

                <div
                    class="text-center p-8 bg-white rounded-lg shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1">
                            </path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-4">Earn While Learning</h3>
                    <p class="text-gray-600">Receive wages for your work during the summer program. Earn money to support your education and family needs.</p>
                </div>

                <div
                    class="text-center p-8 bg-white rounded-lg shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                            </path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-4">Skills Development</h3>
                    <p class="text-gray-600">Develop professional skills and work ethics. Build your resume with actual work experience from reputable organizations.</p>
                </div>
            </div>
        </div>
    </section>



    <!-- Program Information Section -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-900 mb-4">SPES Program Benefits</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Our Special Program for Employment of Students offers summer work opportunities for SHS and College students to gain experience and earn wages.
                </p>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8 mb-16">
                <!-- SHS Program -->
                <div
                    class="bg-gradient-to-br from-blue-50 to-blue-100 p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253">
                            </path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-4">SHS Students (Grades 11-12)</h3>
                    <p class="text-gray-600 mb-4">Summer employment opportunity for Senior High School students to gain work experience while earning money for the next school year.</p>
                    <ul class="text-sm text-gray-600 space-y-1">
                        <li>• 20-30 working days per summer</li>
                        <li>• Work experience certificate</li>
                        <li>• Skills development training</li>
                    </ul>
                </div>

                <!-- College Program -->
                <div
                    class="bg-gradient-to-br from-green-50 to-green-100 p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-16 h-16 bg-green-600 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                            </path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-4">College Students</h3>
                    <p class="text-gray-600 mb-4">Summer job program for college students to gain professional work experience and earn money to support their education.</p>
                    <ul class="text-sm text-gray-600 space-y-1">
                        <li>• 30-40 working days</li>
                        <li>• Professional work environment</li>
                        <li>• Resume-building experience</li>
                    </ul>
                </div>

                <!-- Technical Program -->
                <div
                    class="bg-gradient-to-br from-purple-50 to-purple-100 p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-16 h-16 bg-purple-600 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z">
                            </path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-4">Work Placements</h3>
                    <p class="text-gray-600 mb-4">Get deployed to various government agencies, private companies, schools, and NGOs across Bay, Laguna for actual work experience.</p>
                    <ul class="text-sm text-gray-600 space-y-1">
                        <li>• Government offices</li>
                        <li>• Schools & universities</li>
                        <li>• Non-profit organizations</li>
                    </ul>
                </div>
            </div>


        </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-20 bg-blue-600">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-white mb-4">Our Impact</h2>
                <p class="text-xl text-blue-100 max-w-3xl mx-auto">
                    Transforming lives through education and opportunity
                </p>
            </div>

            <div class="grid md:grid-cols-2 gap-8 text-center">
                <div class="text-white">
                    <div class="text-5xl font-bold mb-2">1,200+</div>
                    <div class="text-blue-100">Students Employed</div>
                </div>
                <div class="text-white">
                    <div class="text-5xl font-bold mb-2">30+</div>
                    <div class="text-blue-100">Partner Organizations</div>
                </div>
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
</style>
