<script setup>
import { Head } from '@inertiajs/vue3';
import WebLayout from '@/Layouts/WebLayout.vue';
import { Link } from '@inertiajs/vue3';
defineOptions({ layout: WebLayout });

// Props
const props = defineProps({
    announcements: Array,
});

// Background image for hero section
const heroBackgroundImage = '/images/logo/background.png';

// Helper functions
const formatDate = (date) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

const getDateRange = (publishDate, expiryDate) => {
    if (!publishDate && !expiryDate) return 'No date specified';
    if (!publishDate) return `Until ${formatDate(expiryDate)}`;
    if (!expiryDate) return `From ${formatDate(publishDate)}`;
    return `${formatDate(publishDate)} - ${formatDate(expiryDate)}`;
};

const getPriorityBadge = (priority) => {
    const badges = {
        'Critical': { text: 'Critical', class: 'bg-red-100 text-red-800' },
        'High': { text: 'High Priority', class: 'bg-orange-100 text-orange-800' },
        'Normal': { text: 'Normal', class: 'bg-blue-100 text-blue-800' },
        'Low': { text: 'Low', class: 'bg-gray-100 text-gray-800' },
    };
    return badges[priority] || badges['Normal'];
};

const getTypeBadge = (type) => {
    const badges = {
        'Urgent': { text: 'Urgent', class: 'bg-red-100 text-red-800' },
        'Application': { text: 'Application', class: 'bg-green-100 text-green-800' },
        'Orientation': { text: 'Orientation', class: 'bg-blue-100 text-blue-800' },
        'Deployment': { text: 'Deployment', class: 'bg-purple-100 text-purple-800' },
        'Payroll': { text: 'Payroll', class: 'bg-yellow-100 text-yellow-800' },
        'Event': { text: 'Event', class: 'bg-pink-100 text-pink-800' },
        'General': { text: 'General', class: 'bg-gray-100 text-gray-800' },
    };
    return badges[type] || badges['General'];
};
</script>

<template>

    <Head title="PESO | Announcements" />

    <!-- Hero Section -->
    <section class="relative py-20 overflow-hidden">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
            :style="{ backgroundImage: `url(${heroBackgroundImage})` }">
            <div class="absolute inset-0 bg-gradient-to-br from-green-600/80 to-blue-700/80"></div>
        </div>
        <div class="relative z-10 container mx-auto px-4 top-10">
            <div class="text-center text-white">
                <h1 class="text-5xl md:text-6xl font-bold mb-6 animate-fade-in-up">Announcements</h1>
                <p class="text-xl md:text-2xl max-w-3xl mx-auto leading-relaxed animate-fade-in-up animation-delay-200">
                    Stay updated with the latest news, events, and important information from PESO Bay Laguna
                </p>
            </div>
        </div>
    </section>

    <!-- Announcements Section -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-900 mb-4">Latest Updates</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Important announcements and news for our scholars and community
                </p>
            </div>

            <!-- Announcements Grid -->
            <div v-if="announcements && announcements.length > 0" class="grid lg:grid-cols-2 gap-8">
                <!-- Featured Announcement (First one) -->
                <div v-if="announcements[0]"
                    class="lg:col-span-2 bg-white border border-gray-200 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 animate-fade-in-up overflow-hidden">

                    <!-- Content Section -->
                    <div class="p-8">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-4 flex-shrink-0">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z">
                                    </path>
                                </svg>
                            </div>
                            <div class="flex items-center gap-3 flex-wrap">
                                <span :class="['text-sm font-medium px-3 py-1 rounded-full', getTypeBadge(announcements[0].announcement_type).class]">
                                    {{ getTypeBadge(announcements[0].announcement_type).text }}
                                </span>
                                <span :class="['text-sm font-medium px-3 py-1 rounded-full', getPriorityBadge(announcements[0].priority).class]">
                                    {{ getPriorityBadge(announcements[0].priority).text }}
                                </span>
                                <span class="text-gray-500 text-sm">{{ formatDate(announcements[0].publish_date) }}</span>
                            </div>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-3">{{ announcements[0].title }}</h3>
                        <p class="text-gray-600 leading-relaxed mb-4 whitespace-pre-line">
                            {{ announcements[0].content }}
                        </p>
                        <div v-if="announcements[0].expiry_date" class="flex items-center text-orange-600 font-medium">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Expires: {{ formatDate(announcements[0].expiry_date) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Regular Announcements -->
                <div v-for="(announcement, index) in announcements.slice(1)" :key="announcement.announcement_id"
                    class="bg-white border border-gray-200 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 animate-fade-in-up overflow-hidden"
                    :class="`animation-delay-${(index + 1) * 200}`">

                    <!-- Content Section -->
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path>
                                </svg>
                            </div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span :class="['text-xs font-medium px-2 py-1 rounded-full', getTypeBadge(announcement.announcement_type).class]">
                                    {{ getTypeBadge(announcement.announcement_type).text }}
                                </span>
                                <span class="text-gray-500 text-sm">{{ formatDate(announcement.publish_date) }}</span>
                            </div>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3 line-clamp-2">{{ announcement.title }}</h3>
                        <p class="text-gray-600 leading-relaxed line-clamp-3 mb-4">
                            {{ announcement.content }}
                        </p>
                        <div v-if="announcement.expiry_date" class="flex items-center text-sm text-gray-500">
                            <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Expires: {{ formatDate(announcement.expiry_date) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- No Announcements Message -->
            <div v-else class="text-center py-16">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z">
                        </path>
                    </svg>
                </div>
                <h3 class="text-2xl font-semibold text-gray-900 mb-4">No Announcements Available</h3>
                <p class="text-gray-600 max-w-md mx-auto">
                    There are currently no active announcements. Please check back later for updates.
                </p>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="py-20 bg-blue-600">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl font-bold text-white mb-6">Stay Connected</h2>
            <p class="text-xl text-blue-100 mb-8 max-w-2xl mx-auto">
                Don't miss any important updates. Follow us on social media and subscribe to our newsletter.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <Link href="/contact"
                    class="inline-block bg-white text-blue-600 font-semibold py-4 px-8 rounded-lg text-lg transition-all duration-300 transform hover:scale-105">
                Contact Us
                </Link>
                <Link href="/procedures"
                    class="inline-block bg-transparent border-2 border-white text-white hover:bg-white hover:text-blue-600 font-semibold py-4 px-8 rounded-lg text-lg transition-all duration-300">
                Apply Now
                </Link>
            </div>
        </div>
    </section>

</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.animate-fade-in-up {
    animation: fadeInUp 0.6s ease-out forwards;
}

.animation-delay-200 {
    animation-delay: 0.2s;
}

.animation-delay-400 {
    animation-delay: 0.4s;
}

.animation-delay-600 {
    animation-delay: 0.6s;
}

.animation-delay-800 {
    animation-delay: 0.8s;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

