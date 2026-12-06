<script setup>
const props = defineProps({
    paginator: Object,
    perPage: String,
    status: String,
    search: String,
});

const makeLabel = (label) => {
    if (label.includes("Previous")) {
        return "<<";
    } else if (label.includes("Next")) {
        return ">>";
    } else {
        return label;
    }
};

// Helper function to append query parameters to the URL
const appendQueryParams = (url) => {
    const params = new URLSearchParams(window.location.search);
    params.set('perPage', props.perPage);
    params.set('status', props.status);
    params.set('search', props.search);
    return `${url}?${params.toString()}`;
};
</script>

<template>
    <div class="flex justify-between items-center mt-4 flex-col md:flex-row">
        <!-- Pagination Info -->
        <p class="text-gray-500 text-xs">
            Showing <span class="font-semibold text-blue-600">{{ paginator.from }}</span> to
            <span class="font-semibold text-blue-600">{{ paginator.to }}</span> of
            <span class="font-semibold text-blue-600">{{ paginator.total }}</span> results
        </p>

        <!-- Pagination Controls -->
        <div class="flex items-center justify-between rounded-md overflow-hidden text-xs">
            <div v-for="(link, i) in paginator.links" :key="i">
                <component :is="link.url ? 'Link' : 'span'" :href="link.url ? appendQueryParams(link.url) : '#'"
                    v-html="makeLabel(link.label)"
                    class="border-x border-slate-50 w-8 h-8 grid place-items-center bg-white" :class="{
                        'hover:bg-blue-600 hover:text-white': link.url,
                        'text-slate-300': !link.url,
                        'font-bold text-indigo-500': link.active,
                    }" />
            </div>
        </div>
    </div>
</template>
