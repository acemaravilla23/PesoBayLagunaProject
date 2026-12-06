<script setup>

import { ref, onMounted, computed } from 'vue';
import axios from 'axios';

const isNotificationOpen = ref(false);
const notifications = ref([]);
const unreadCount = ref(0);
const loading = ref(false);

// Fetch notifications
const fetchNotifications = async () => {
    loading.value = true;
    try {
        const response = await axios.get(route('admin.notifications.index'));
        if (response.data.success) {
            notifications.value = response.data.data.notifications;
            unreadCount.value = response.data.data.unread_count;
        }
    } catch (error) {
        console.error('Failed to fetch notifications:', error);
    } finally {
        loading.value = false;
    }
};

// Mark notification as read
const markAsRead = async (notificationId) => {
    try {
        await axios.post(route('admin.notifications.mark-read', notificationId));
        await fetchNotifications(); // Refresh notifications
    } catch (error) {
        console.error('Failed to mark notification as read:', error);
    }
};

// Mark all as read
const markAllAsRead = async () => {
    try {
        await axios.post(route('admin.notifications.mark-all-read'));
        await fetchNotifications(); // Refresh notifications
    } catch (error) {
        console.error('Failed to mark all notifications as read:', error);
    }
};

// Get notification icon based on type
const getNotificationIcon = (type) => {
    const icons = {
        'Information': 'M18 0H2a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h2v4a1 1 0 0 0 1.707.707L10.414 13H18a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2Z',
        'Success': 'M17.947 2.053a5.209 5.209 0 0 0-3.793-1.53A6.414 6.414 0 0 0 10 2.311 6.482 6.482 0 0 0 5.824.5a5.2 5.2 0 0 0-3.8 1.521c-1.915 1.916-2.315 5.392.625 8.333l7 7a.5.5 0 0 0 .708 0l7-7a6.6 6.6 0 0 0 2.123-4.508 5.179 5.179 0 0 0-1.533-3.793Z',
        'Warning': 'M1 18h16a1 1 0 0 0 1-1v-6h-4.439a.99.99 0 0 0-.908.6 3.978 3.978 0 0 1-7.306 0 .99.99 0 0 0-.908-.6H0v6a1 1 0 0 0 1 1Z',
        'Error': 'M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5Zm3.707 11.793a1 1 0 1 1-1.414 1.414L10 11.414l-2.293 2.293a1 1 0 0 1-1.414-1.414L8.586 10 6.293 7.707a1 1 0 0 1 1.414-1.414L10 8.586l2.293-2.293a1 1 0 0 1 1.414 1.414L11.414 10l2.293 2.293Z',
        'System': 'M6.5 9a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9ZM8 10H5a5.006 5.006 0 0 0-5 5v2a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1v-2a5.006 5.006 0 0 0-5-5Z',
    };
    return icons[type] || icons['Information'];
};

// Get notification icon color based on type
const getNotificationIconColor = (type) => {
    const colors = {
        'Information': 'bg-blue-600',
        'Success': 'bg-green-500',
        'Warning': 'bg-yellow-500',
        'Error': 'bg-red-600',
        'System': 'bg-gray-900',
        'Failed': 'bg-red-600',
    };
    return colors[type] || 'bg-blue-600';
};

// Format date and time
const formatDateTime = (dateString) => {
    const date = new Date(dateString);

    const months = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];

    let hours = date.getHours();
    const minutes = date.getMinutes().toString().padStart(2, '0');
    const period = hours >= 12 ? 'PM' : 'AM';

    hours = hours % 12;
    hours = hours ? hours : 12; // Convert 0 to 12

    return `${months[date.getMonth()]} ${date.getDate()}, ${date.getFullYear()} ${hours}:${minutes} ${period}`;
};

// Handle notification click
const handleNotificationClick = async (notification) => {
    if (!notification.is_read) {
        await markAsRead(notification.notification_id);
    }
};

// Fetch notifications on mount
onMounted(() => {
    fetchNotifications();

    // Refresh notifications every 30 seconds
    setInterval(fetchNotifications, 30000);
});

</script>

<template>

    <!-- Notifications -->
    <div class="flex items-center justify-between">
        <button @click="isNotificationOpen = !isNotificationOpen"
            class="cursor-pointer relative inline-flex items-center text-sm font-medium text-center text-gray-500 hover:text-gray-900 focus:outline-none"
            type="button">
            <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                viewBox="0 0 14 20">
                <path
                    d="M12.133 10.632v-1.8A5.406 5.406 0 0 0 7.979 3.57.946.946 0 0 0 8 3.464V1.1a1 1 0 0 0-2 0v2.364a.946.946 0 0 0 .021.106 5.406 5.406 0 0 0-4.154 5.262v1.8C1.867 13.018 0 13.614 0 14.807 0 15.4 0 16 .538 16h12.924C14 16 14 15.4 14 14.807c0-1.193-1.867-1.789-1.867-4.175ZM3.823 17a3.453 3.453 0 0 0 6.354 0H3.823Z" />
            </svg>

            <div v-if="unreadCount > 0"
                class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 text-xs font-semibold text-white bg-red-500 border-2 border-white rounded-full">
                {{ unreadCount > 99 ? '99+' : unreadCount }}
            </div>
        </button>

        <!-- Dropdown menu -->
        <div v-show="isNotificationOpen" @click.away="isNotificationOpen = false"
            @mouseleave="isNotificationOpen = false"
            class="absolute right-0 z-20 w-full max-w-sm bg-white divide-y divide-gray-100 rounded-lg shadow-lg top-full">
            <div class="flex items-center justify-between px-4 py-2 font-medium text-center text-gray-700 rounded-t-lg bg-gray-50">
                <span>Notifications</span>
                <button v-if="unreadCount > 0" @click="markAllAsRead"
                    class="text-xs text-blue-600 hover:underline">
                    Mark all as read
                </button>
            </div>
            <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                <!-- Loading State -->
                <div v-if="loading" class="px-4 py-8 text-center text-gray-500">
                    <svg class="animate-spin h-8 w-8 mx-auto text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <p class="mt-2 text-sm">Loading notifications...</p>
                </div>

                <!-- Empty State -->
                <div v-else-if="!loading && notifications.length === 0" class="px-4 py-8 text-center text-gray-500">
                    <svg class="w-12 h-12 mx-auto text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <p class="mt-2 text-sm">No notifications yet</p>
                </div>

                <!-- Notification Items -->
                <button
                    v-for="notification in notifications"
                    :key="notification.notification_id"
                    @click="handleNotificationClick(notification)"
                    class="flex px-4 py-3 hover:bg-gray-100 w-full text-left transition-colors"
                    :class="{ 'bg-blue-50': !notification.is_read }">
                    <div class="shrink-0">
                        <div
                            class="flex items-center justify-center w-10 h-10 rounded-full"
                            :class="getNotificationIconColor(notification.type)">
                            <svg class="w-5 h-5 text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                fill="currentColor" viewBox="0 0 20 18">
                                <path :d="getNotificationIcon(notification.type)" />
                            </svg>
                        </div>
                    </div>
                    <div class="w-full ps-3">
                        <div class="text-sm mb-1" :class="!notification.is_read ? 'text-gray-900 font-semibold' : 'text-gray-600'">
                            {{ notification.title }}
                        </div>
                        <div class="text-xs text-gray-500 mb-1.5">
                            {{ notification.message }}
                        </div>
                        <div class="text-xs" :class="!notification.is_read ? 'text-blue-600 font-medium' : 'text-gray-400'">
                            {{ formatDateTime(notification.created_at) }}
                        </div>
                    </div>
                </button>
            </div>
            <button @click="markAllAsRead"
                class="block w-full py-2 text-sm font-medium text-center text-gray-900 rounded-b-lg bg-gray-50 hover:bg-gray-100">
                <div class="inline-flex items-center">
                    <svg class="w-4 h-4 me-2 text-gray-500" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                        fill="currentColor" viewBox="0 0 20 14">
                        <path
                            d="M10 0C4.612 0 0 5.336 0 7c0 1.742 3.546 7 10 7 6.454 0 10-5.258 10-7 0-1.664-4.612-7-10-7Zm0 10a3 3 0 1 1 0-6 3 3 0 0 1 0 6Z" />
                    </svg>
                    Mark all as read
                </div>
            </button>
        </div>

    </div>

</template>
