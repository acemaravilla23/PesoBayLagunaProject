<script setup>

import SideBarLink from '@/Components/ui/SideBarLink.vue';
import AdminNotifications from '@/Components/Admin/AdminNotifications.vue';
import AdminProfile from '@/Components/Admin/AdminProfile.vue';
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';


const menu = '/images/icons/menu.png';
const logo = '/images/logo/peso_logo.png';

const isSidebarOpen = ref(false);

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
};

</script>


<template>

    <!-- TOP BAR -->
    <nav class="fixed top-0 z-50 w-full bg-white border-b border-gray-200">
        <div class="px-1 py-2 lg:px-5 lg:pl-3">
            <div class="flex items-center justify-between">

                <!-- Logo -->
                <div class="flex items-center justify-start rtl:justify-end">
                    <button @click="toggleSidebar" type="button"
                        class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg xl:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200">
                        <img :src="menu" class="h-4 w-4" alt="Menu Icon" />
                    </button>
                    <Link :href="route('dashboard')" class="flex ms-2 md:me-24">
                    <img :src="logo" class="h-10 me-3" alt="Peso Logo" />
                    <span class="self-center text-xl font-bold whitespace-nowrap">PESO</span>
                    </Link>
                </div>

                <div class="flex items-center">

                    <AdminNotifications></AdminNotifications>

                    <AdminProfile></AdminProfile>

                </div>

            </div>
        </div>
    </nav>
    <!-- TOP BAR END -->


    <!-- SIDEBAR -->
    <aside id="logo-sidebar"
        class="fixed top-0 left-0 z-40 w-full md:w-68 h-screen pt-20 transition-transform -translate-x-full bg-white border-r border-gray-200 xl:translate-x-0"
        :class="isSidebarOpen ? 'translate-x-0' : '-translate-x-full xl:translate-x-0'" aria-label="Sidebar">
        <div class="h-full px-3 pb-4 overflow-y-auto bg-white">

            <!-- General Section -->
            <div class="space-y-4 font-medium tracking-wide ">
                <h2 class="text-blue-500 text-xs font-semibold ">GENERAL</h2>
                <ul class="space-y-2">

                    <!-- Dashboard -->
                    <SideBarLink href="dashboard" componentName="Admin/Dashboard"
                        src-outline="/images/admin_navs/dashboard_outline.png"
                        src-solid="/images/admin_navs/dashboard_solid.png" alt="Dashboard Icon">
                        Dashboard
                    </SideBarLink>

                    <!-- Spes Batch -->
                    <SideBarLink href="spes_batch" componentName="Admin/SpesBatch"
                        src-outline="/images/admin_navs/batch_outline.png"
                        src-solid="/images/admin_navs/batch_solid.png" alt="Spes Batch Icon">
                        Spes Batch
                    </SideBarLink>

                    <!-- Application Management -->
                    <SideBarLink href="application_management" componentName="Admin/ApplicationManagement"
                        src-outline="/images/admin_navs/new_applicant_outline.png"
                        src-solid="/images/admin_navs/new_applicant_solid.png" alt="Application Management Icon">
                        Application
                    </SideBarLink>

                    <!-- Renewal Management -->
                    <SideBarLink href="renewal_management" componentName="Admin/RenewalManagement"
                        src-outline="/images/admin_navs/renewal_outline.png"
                        src-solid="/images/admin_navs/renewal_solid.png" alt="Renewal Management Icon">
                        Renewal
                    </SideBarLink>

                    <!-- Spes Management -->
                    <SideBarLink href="spes_management" componentName="Admin/SpesManagement"
                        src-outline="/images/admin_navs/spes_mgmt_outline.png"
                        src-solid="/images/admin_navs/spes_mgmt_solid.png" alt="Spes Management Icon">
                        Spes Management
                    </SideBarLink>

                    <!-- Document Management -->
                    <SideBarLink href="admin.document.schools" componentName="Admin/DocumentManagement"
                        src-outline="/images/admin_navs/document_mgmt_outline.png"
                        src-solid="/images/admin_navs/document_mgmt_solid.png" alt="Document Icon">
                        Document
                    </SideBarLink>

                    <!-- Messages -->
                    <SideBarLink href="admin.messages" componentName="Admin/Messages"
                        src-outline="/images/admin_navs/message_outline.png"
                        src-solid="/images/admin_navs/message_solid.png" alt="Messages Icon">
                        Messages
                    </SideBarLink>

                    <!-- Deployment Management -->
                    <SideBarLink href="deployment_management" componentName="Admin/DeploymentManagement"
                        src-outline="/images/admin_navs/deployment_outline.png"
                        src-solid="/images/admin_navs/deployment_solid.png" alt="Deployment Management Icon">
                        Deployment
                    </SideBarLink>

                    <!-- Attendance Tracking
                    <SideBarLink href="attendance_tracking" componentName="Admin/AttendanceTracking"
                        src-outline="/images/admin_navs/attendance_outline.png"
                        src-solid="/images/admin_navs/attendance_solid.png" alt="Attendance Tracking Icon">
                        Attendance
                    </SideBarLink> -->

                    <!-- Payroll Management
                    <SideBarLink href="payroll_management" componentName="Admin/PayrollManagement"
                        src-outline="/images/admin_navs/payroll_outline.png"
                        src-solid="/images/admin_navs/payroll_solid.png" alt="Payroll Management Icon">
                        Payroll
                    </SideBarLink> -->

                    <!-- Employment History -->
                    <SideBarLink href="employment_history" componentName="Admin/EmploymentHistory"
                        src-outline="/images/admin_navs/history_outline.png"
                        src-solid="/images/admin_navs/history_solid.png" alt="Employment History Icon">
                        Employment History
                    </SideBarLink>

                    <!-- Announcement Management -->
                    <SideBarLink href="announcement_management" componentName="Admin/AnnouncementManagement"
                        src-outline="/images/admin_navs/announcement_outline.png"
                        src-solid="/images/admin_navs/announcement_solid.png" alt="Announcement Management Icon">
                        Announcement
                    </SideBarLink>

                    <!-- Reports and Analytics
                    <SideBarLink href="reports_and_analytics" componentName="Admin/ReportsAndAnalytics"
                        src-outline="/images/admin_navs/analytics_outline.png"
                        src-solid="/images/admin_navs/analytics_solid.png" alt="Reports and Analytics Icon">
                        Reports and Analytics
                    </SideBarLink> -->

                    <!-- Settings -->
                    <SideBarLink href="settings" componentName="Admin/Settings"
                        src-outline="/images/admin_navs/settings_outline.png"
                        src-solid="/images/admin_navs/settings_solid.png" alt="Settings Icon">
                        Settings
                    </SideBarLink>



                </ul>
            </div>
            <!-- General Section End -->

            <!-- Security Section -->
            <div class="space-y-4 font-medium mt-6">
                <h2 class="text-blue-500 text-xs font-semibold">SECURITY</h2>
                <ul class="space-y-2">

                    <!-- Account Management -->
                    <SideBarLink href="account_management" componentName="Admin/AccountManagement" src-outline="/images/admin_navs/account_mgmt_outline.png"
                        src-solid="/images/admin_navs/account_mgmt_solid.png" alt="Logbook Icon">
                        User Accounts
                    </SideBarLink>

                    <!-- Logbook -->
                    <SideBarLink href="admin.logbook" componentName="Admin/Logbook" src-outline="/images/admin_navs/logbook_outline.png"
                        src-solid="/images/admin_navs/logbook_solid.png" alt="Logbook Icon">
                        Logbook
                    </SideBarLink>

                    <!-- Activity Logs -->
                    <SideBarLink href="admin.activity-logs" componentName="Admin/ActivityLogs" src-outline="/images/admin_navs/security_outline.png"
                        src-solid="/images/admin_navs/security_solid.png" alt="Activity Logs Icon">
                        Activity Logs
                    </SideBarLink>

                    <!-- Login Activity -->
                    <SideBarLink href="login_activity" componentName="Admin/LoginActivity" src-outline="/images/admin_navs/security_outline.png"
                        src-solid="/images/admin_navs/security_solid.png" alt="Login Activity Icon">
                        Login Activity
                    </SideBarLink>

                </ul>
            </div>
            <!-- Security Section End -->

        </div>
    </aside>
    <!-- SIDEBAR END -->


</template>
