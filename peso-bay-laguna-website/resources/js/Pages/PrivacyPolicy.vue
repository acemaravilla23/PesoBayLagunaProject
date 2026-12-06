<script setup>
import { Head } from '@inertiajs/vue3';
import WebLayout from '@/Layouts/WebLayout.vue';

defineOptions({ layout: WebLayout });

// Background image for hero section
const heroBackgroundImage = '/images/logo/background.png';
</script>

<template>

    <Head title="PESO | Privacy Policy" />

    <!-- Hero Section -->
    <section class="relative py-20 overflow-hidden">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
            :style="{ backgroundImage: `url(${heroBackgroundImage})` }">
            <div class="absolute inset-0 bg-gradient-to-br from-green-600/80 to-blue-700/80"></div>
        </div>
        <div class="relative z-10 container mx-auto px-4 top-10">
            <div class="text-center text-white">
                <h1 class="text-5xl md:text-6xl font-bold mb-6 animate-fade-in-up">Privacy Policy</h1>
                <p class="text-xl md:text-2xl max-w-3xl mx-auto leading-relaxed animate-fade-in-up animation-delay-200">
                    Your privacy is important to us. Learn how we collect, use, and protect your personal information.
                </p>
            </div>
        </div>
    </section>

    <!-- Privacy Policy Content -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4 max-w-4xl">
            <div class="prose prose-lg max-w-none">
                <div class="mb-8">
                    <p class="text-gray-600 text-lg">
                        <strong>Last Updated:</strong> December 2024
                    </p>
                </div>

                <div class="space-y-8">
                    <!-- Introduction -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">1. Introduction</h2>
                        <p class="text-gray-700 leading-relaxed">
                            PESO Bay Laguna ("we," "our," or "us") is committed to protecting your privacy. This Privacy
                            Policy explains how we collect, use, disclose, and safeguard your information when you visit
                            our website or use our services. Please read this privacy policy carefully. If you do not
                            agree with the terms of this privacy policy, please do not access the site.
                        </p>
                    </div>

                    <!-- Information We Collect -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">2. Information We Collect</h2>
                        <h3 class="text-xl font-semibold text-gray-800 mb-3">Personal Information</h3>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We may collect personal information that you voluntarily provide to us when you:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 mb-4">
                            <li>Register for an account or apply for our scholarship programs</li>
                            <li>Contact us through our website or email</li>
                            <li>Subscribe to our newsletter or updates</li>
                            <li>Participate in surveys or feedback forms</li>
                        </ul>
                        <p class="text-gray-700 leading-relaxed">
                            This information may include your name, email address, phone number, address, educational
                            background, and other relevant details necessary for our scholarship programs.
                        </p>
                    </div>

                    <!-- How We Use Information -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">3. How We Use Your Information</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We use the information we collect to:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2">
                            <li>Process scholarship applications and manage scholar records</li>
                            <li>Communicate with you about our programs and services</li>
                            <li>Provide customer support and respond to inquiries</li>
                            <li>Improve our website and services</li>
                            <li>Comply with legal obligations and government requirements</li>
                            <li>Send important updates and announcements</li>
                        </ul>
                    </div>

                    <!-- Information Sharing -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">4. Information Sharing and Disclosure</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We do not sell, trade, or otherwise transfer your personal information to third parties
                            without your consent, except in the following circumstances:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2">
                            <li>With government agencies as required by law for scholarship programs</li>
                            <li>With educational institutions for verification and coordination purposes</li>
                            <li>With service providers who assist us in operating our website and conducting our
                                business</li>
                            <li>When required by law or to protect our rights and safety</li>
                        </ul>
                    </div>

                    <!-- Data Security -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">5. Data Security</h2>
                        <p class="text-gray-700 leading-relaxed">
                            We implement appropriate security measures to protect your personal information against
                            unauthorized access, alteration, disclosure, or destruction. However, no method of
                            transmission over the internet or electronic storage is 100% secure, and we cannot guarantee
                            absolute security.
                        </p>
                    </div>

                    <!-- Your Rights -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">6. Your Rights</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            You have the right to:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2">
                            <li>Access and review your personal information</li>
                            <li>Request corrections to inaccurate or incomplete information</li>
                            <li>Request deletion of your personal information (subject to legal requirements)</li>
                            <li>Withdraw consent for data processing</li>
                            <li>File a complaint with relevant authorities</li>
                        </ul>
                    </div>

                    <!-- Cookies -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">7. Cookies and Tracking Technologies</h2>
                        <p class="text-gray-700 leading-relaxed">
                            Our website may use cookies and similar tracking technologies to enhance your browsing
                            experience, analyze website traffic, and personalize content. You can control cookie
                            settings through your browser preferences.
                        </p>
                    </div>

                    <!-- Third-Party Links -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">8. Third-Party Links</h2>
                        <p class="text-gray-700 leading-relaxed">
                            Our website may contain links to third-party websites. We are not responsible for the
                            privacy practices or content of these external sites. We encourage you to review the privacy
                            policies of any third-party sites you visit.
                        </p>
                    </div>

                    <!-- Changes to Policy -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">9. Changes to This Privacy Policy</h2>
                        <p class="text-gray-700 leading-relaxed">
                            We may update this Privacy Policy from time to time. We will notify you of any changes by
                            posting the new Privacy Policy on this page and updating the "Last Updated" date. Your
                            continued use of our services after any modifications constitutes acceptance of the updated
                            policy.
                        </p>
                    </div>

                    <!-- Contact Information -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">10. Contact Us</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            If you have any questions about this Privacy Policy or our data practices, please contact
                            us:
                        </p>
                        <div class="bg-gray-50 p-6 rounded-lg">
                            <p class="text-gray-700 mb-2"><strong>PESO Bay Laguna</strong></p>
                            <p class="text-gray-700 mb-2">Municipal Hall, Bay, Laguna Philippines 4033</p>
                            <p class="text-gray-700 mb-2">Phone: (049) 123-4567</p>
                            <p class="text-gray-700">Email: info@pesobaylaguna.gov.ph</p>
                        </div>
                    </div>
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
</style>
