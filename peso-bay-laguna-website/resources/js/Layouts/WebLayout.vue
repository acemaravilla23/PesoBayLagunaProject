<script setup>

import WebTopbar from '@/Components/WebTopbar.vue';
import Footer from '@/Components/ui/Footer.vue';

</script>

<template>
    <WebTopbar>

    </WebTopbar>

    <main>
        <slot>
            <!-- Main -->
        </slot>
    </main>

    <Footer>

    </Footer>

</template>
