<script setup>
import { Head } from '@inertiajs/vue3';
import WebLayout from '@/Layouts/WebLayout.vue';

defineOptions({ layout: WebLayout });

// Background image for hero section
const heroBackgroundImage = '/images/logo/background.png';
</script>

<template>

    <Head title="PESO | Terms of Service" />

    <!-- Hero Section -->
    <section class="relative py-20 overflow-hidden">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
            :style="{ backgroundImage: `url(${heroBackgroundImage})` }">
            <div class="absolute inset-0 bg-gradient-to-br from-green-600/80 to-blue-700/80"></div>
        </div>
        <div class="relative z-10 container mx-auto px-4 top-10">
            <div class="text-center text-white">
                <h1 class="text-5xl md:text-6xl font-bold mb-6 animate-fade-in-up">Terms of Service</h1>
                <p class="text-xl md:text-2xl max-w-3xl mx-auto leading-relaxed animate-fade-in-up animation-delay-200">
                    Please read these terms and conditions carefully before using our services.
                </p>
            </div>
        </div>
    </section>

    <!-- Terms of Service Content -->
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
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">1. Acceptance of Terms</h2>
                        <p class="text-gray-700 leading-relaxed">
                            By accessing and using the PESO Bay Laguna website and services, you accept and agree to be
                            bound by the terms and provision of this agreement. If you do not agree to abide by the
                            above, please do not use this service.
                        </p>
                    </div>

                    <!-- Description of Service -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">2. Description of Service</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            PESO Bay Laguna provides scholarship programs and educational support services to eligible
                            students in Bay, Laguna. Our services include:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2">
                            <li>Scholarship application processing and management</li>
                            <li>Educational support and guidance</li>
                            <li>Financial assistance programs</li>
                            <li>Student records and progress tracking</li>
                            <li>Communication and updates regarding programs</li>
                        </ul>
                    </div>

                    <!-- Eligibility and Requirements -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">3. Eligibility and Requirements</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            To be eligible for our scholarship programs, applicants must:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 mb-4">
                            <li>Be a resident of Bay, Laguna</li>
                            <li>Meet the academic requirements specified for each program</li>
                            <li>Provide accurate and complete information during application</li>
                            <li>Comply with all program rules and regulations</li>
                            <li>Maintain satisfactory academic performance</li>
                        </ul>
                        <p class="text-gray-700 leading-relaxed">
                            We reserve the right to verify all information provided and may request additional
                            documentation as needed.
                        </p>
                    </div>

                    <!-- User Responsibilities -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">4. User Responsibilities</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            Users of our services agree to:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2">
                            <li>Provide accurate, current, and complete information</li>
                            <li>Maintain the security of their account credentials</li>
                            <li>Use the service only for lawful purposes</li>
                            <li>Respect the rights and privacy of other users</li>
                            <li>Comply with all applicable laws and regulations</li>
                            <li>Notify us immediately of any unauthorized use of their account</li>
                        </ul>
                    </div>

                    <!-- Prohibited Uses -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">5. Prohibited Uses</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            You may not use our service:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2">
                            <li>For any unlawful purpose or to solicit others to perform unlawful acts</li>
                            <li>To violate any international, federal, provincial, or state regulations, rules, laws, or
                                local ordinances</li>
                            <li>To infringe upon or violate our intellectual property rights or the intellectual
                                property rights of others</li>
                            <li>To harass, abuse, insult, harm, defame, slander, disparage, intimidate, or discriminate
                            </li>
                            <li>To submit false or misleading information</li>
                            <li>To upload or transmit viruses or any other type of malicious code</li>
                        </ul>
                    </div>

                    <!-- Intellectual Property -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">6. Intellectual Property Rights</h2>
                        <p class="text-gray-700 leading-relaxed">
                            The service and its original content, features, and functionality are and will remain the
                            exclusive property of PESO Bay Laguna and its licensors. The service is protected by
                            copyright, trademark, and other laws. Our trademarks and trade dress may not be used in
                            connection with any product or service without our prior written consent.
                        </p>
                    </div>

                    <!-- Privacy Policy -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">7. Privacy Policy</h2>
                        <p class="text-gray-700 leading-relaxed">
                            Your privacy is important to us. Please review our Privacy Policy, which also governs your
                            use of the service, to understand our practices.
                        </p>
                    </div>

                    <!-- Termination -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">8. Termination</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We may terminate or suspend your account and bar access to the service immediately, without
                            prior notice or liability, under our sole discretion, for any reason whatsoever and without
                            limitation, including but not limited to a breach of the Terms.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            If you wish to terminate your account, you may simply discontinue using the service or
                            contact us to request account deletion.
                        </p>
                    </div>

                    <!-- Disclaimers -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">9. Disclaimers</h2>
                        <p class="text-gray-700 leading-relaxed">
                            The information on this service is provided on an "as is" basis. To the fullest extent
                            permitted by law, this Company excludes all representations, warranties, conditions and
                            terms relating to our service and the use of this service. Nothing in this disclaimer will
                            limit or exclude our or your liability for death or personal injury, fraud, or any other
                            liability that cannot be excluded or limited by applicable law.
                        </p>
                    </div>

                    <!-- Limitation of Liability -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">10. Limitation of Liability</h2>
                        <p class="text-gray-700 leading-relaxed">
                            In no event shall PESO Bay Laguna, nor its directors, employees, partners, agents,
                            suppliers, or affiliates, be liable for any indirect, incidental, special, consequential, or
                            punitive damages, including without limitation, loss of profits, data, use, goodwill, or
                            other intangible losses, resulting from your use of the service.
                        </p>
                    </div>

                    <!-- Governing Law -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">11. Governing Law</h2>
                        <p class="text-gray-700 leading-relaxed">
                            These Terms shall be interpreted and governed by the laws of the Philippines, without regard
                            to its conflict of law provisions. Our failure to enforce any right or provision of these
                            Terms will not be considered a waiver of those rights.
                        </p>
                    </div>

                    <!-- Changes to Terms -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">12. Changes to Terms</h2>
                        <p class="text-gray-700 leading-relaxed">
                            We reserve the right, at our sole discretion, to modify or replace these Terms at any time.
                            If a revision is material, we will provide at least 30 days notice prior to any new terms
                            taking effect. What constitutes a material change will be determined at our sole discretion.
                        </p>
                    </div>

                    <!-- Contact Information -->
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">13. Contact Information</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            If you have any questions about these Terms of Service, please contact us:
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
