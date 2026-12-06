<script setup>


</script>

<template>

    <!-- Table -->
    <div class="relative overflow-x-auto shadow-sm sm:rounded-md mt-0 md:mt-4">
        <table class="w-full text-xs text-left rtl:text-right text-gray-500">
            <thead class="text-xs text-white uppercase bg-blue-500">
                <slot name="headers">
                    <!-- Table Headers -->
                </slot>
            </thead>
            <tbody>
                <slot name="body">
                    <!-- Table Body -->
                </slot>
            </tbody>
        </table>
    </div>

</template>
