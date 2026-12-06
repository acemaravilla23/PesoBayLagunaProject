<script setup>
import AdminLayout from "@/Layouts/AdminLayout.vue";
import MainTitle from "@/Components/Admin/MainTitle.vue";
import { Head } from "@inertiajs/vue3";
</script>

<template>

    <Head title="PESO | Reports and Analytics"></Head>

    <AdminLayout>
        <!-- Sidebar and Topbar -->
    </AdminLayout>

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-auto">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Reports and Analytics"
                    subtitle="Generate reports and analytics for the SPES Program." />
            </div>

            <!-- Main -->
            <div class="p-2 md:p-4 bg-white h-full rounded-tl-lg rounded-tr-lg">

            </div>
        </div>
    </div>
</template>
