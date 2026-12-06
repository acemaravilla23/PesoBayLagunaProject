<script setup>

const exportIcon = '/images/icons/upload.png';


</script>

<template>

    <!-- Export Dropdown -->
    <div class="relative">

        <!-- Export Button -->
        <button id="exportDropdownButton" type="button"
            class="button-dropdown w-auto px-1.5 py-1.5 text-xs rounded-sm font-medium flex items-center justify-center sm:px-4 sm:py-2">
            <img :src="exportIcon" class="w-3 h-3 mr-1.5" alt="Sort Icon">
            Export
        </button>
        <!-- Export Button End -->

        <!-- Dropdown menu -->
        <div id="exportDropdown"
            class="z-10 hidden w-auto divide-y divide-gray-100 rounded-sm bg-white shadow-sm absolute top-full mt-2 left-0">
            <ul class="p-2 text-left text-sm font-medium text-gray-500" aria-labelledby="exportDropdownButton">

                <!-- Export as CSV -->
                <li>
                    <button id="export-csv"
                        class="group inline-flex text-xs w-full items-center rounded-sm px-3 py-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                        <svg class="me-2 h-4 w-4 text-gray-600 group-hover:text-gray-900" aria-hidden="true"
                            xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor"
                            viewBox="0 0 24 24">
                            <path fill-rule="evenodd"
                                d="M9 2.221V7H4.221a2 2 0 0 1 .365-.5L8.5 2.586A2 2 0 0 1 9 2.22ZM11 2v5a2 2 0 0 1-2 2H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2 2 2 0 0 0 2 2h12a2 2 0 0 0 2-2 2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2V4a2 2 0 0 0-2-2h-7Zm1.018 8.828a2.34 2.34 0 0 0-2.373 2.13v.008a2.32 2.32 0 0 0 2.06 2.497l.535.059a.993.993 0 0 0 .136.006.272.272 0 0 1 .263.367l-.008.02a.377.377 0 0 1-.018.044.49.49 0 0 1-.078.02 1.689 1.689 0 0 1-.297.021h-1.13a1 1 0 1 0 0 2h1.13c.417 0 .892-.05 1.324-.279.47-.248.78-.648.953-1.134a2.272 2.272 0 0 0-2.115-3.06l-.478-.052a.32.32 0 0 1-.285-.341.34.34 0 0 1 .344-.306l.94.02a1 1 0 1 0 .043-2l-.943-.02h-.003Zm7.933 1.482a1 1 0 1 0-1.902-.62l-.57 1.747-.522-1.726a1 1 0 0 0-1.914.578l1.443 4.773a1 1 0 0 0 1.908.021l1.557-4.773Zm-13.762.88a.647.647 0 0 1 .458-.19h1.018a1 1 0 1 0 0-2H6.647A2.647 2.647 0 0 0 4 13.647v1.706A2.647 2.647 0 0 0 6.647 18h1.018a1 1 0 1 0 0-2H6.647A.647.647 0 0 1 6 15.353v-1.706c0-.172.068-.336.19-.457Z"
                                clip-rule="evenodd" />
                        </svg>
                        <span class="whitespace-nowrap">Export CSV</span>
                    </button>
                </li>

                <!-- Export as XLS -->
                <li>
                    <button id="export-json"
                        class="group inline-flex w-full items-center rounded-sm px-3 py-2 text-xs text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                        <svg class="me-2 h-4 w-4 text-gray-600 group-hover:text-gray-900" aria-hidden="true"
                            xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor"
                            viewBox="0 0 24 24">
                            <path fill-rule="evenodd"
                                d="M9 2.221V7H4.221a2 2 0 0 1 .365-.5L8.5 2.586A2 2 0 0 1 9 2.22ZM11 2v5a2 2 0 0 1-2 2H4v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2h-7Zm-.293 9.293a1 1 0 0 1 0 1.414L9.414 14l1.293 1.293a1 1 0 0 1-1.414 1.414l-2-2a1 1 0 0 1 0-1.414l2-2a1 1 0 0 1 1.414 0Zm2.586 1.414a1 1 0 0 1 1.414-1.414l2 2a1 1 0 0 1 0 1.414l-2 2a1 1 0 0 1-1.414-1.414L14.586 14l-1.293-1.293Z"
                                clip-rule="evenodd" />
                        </svg>
                        <span class="whitespace-nowrap">Export XLS</span>
                    </button>
                </li>

            </ul>
        </div>
        <!-- Dropdown Menu End -->

    </div>
    <!-- Export Dropdown End -->

</template>
