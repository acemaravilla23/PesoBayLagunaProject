<template>
    <div>
        <!-- Sort Button -->
        <button @click.prevent="openModal" type="button"
            class="button-dropdown w-auto px-1.5 py-1.5 text-xs rounded-sm font-medium flex items-center justify-center sm:px-4 sm:py-2">
            <img src="{{ asset('images/icons/sort.png') }}" class="w-3 h-3 mr-1.5" alt="Sort Icon">
            Sort
        </button>

        <!-- Sort Modal -->
        <div v-if="isModalVisible"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 overflow-y-auto">
            <div class="relative w-full max-w-md p-4">
                <div class="bg-white rounded-lg shadow-sm p-4 md:p-6">

                    <!-- Header -->
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-md font-semibold">Sort Options</h3>
                        <button @click="closeModal" type="button"
                            class="cursor-pointer text-gray-400 hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 flex justify-center items-center">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 14 14">
                                <path d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" stroke-width="2" />
                            </svg>
                        </button>
                    </div>

                    <!-- Add Another Column Button with + Icon -->
                    <button @click="addSortRule"
                        class="button-secondary text-blue-600 px-3 py-1.5 mb-4 text-sm rounded-sm flex items-center space-x-2">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3.5"
                            viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Add Sort</span>
                    </button>

                    <!-- Sort Options -->
                    <div v-for="(rule, index) in sortRules" :key="index" class="mb-4 border-b border-gray-300 pb-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-normal text-gray-700">{{ index === 0 ? 'Sort by' : 'then by'
                                }}</span>
                            <button v-if="index > 0" @click="removeSortRule(index)"
                                class="text-red-500 hover:text-red-500 text-xs hover:underline">
                                Remove
                            </button>
                        </div>

                        <form>
                            <div class="flex items-center justify-between space-x-6">
                                <select v-model="rule.column"
                                    class="button-dropdown px-3 py-1.5 text-sm rounded-sm w-100">
                                    <option v-for="col in availableColumns" :key="col" :value="col">{{ col }}</option>
                                </select>

                                <div class="flex items-center space-x-4">
                                    <label v-for="option in availableSortOptionsFor(rule.column)" :key="option.value"
                                        class="inline-flex items-center space-x-1">
                                        <input type="radio" v-model="rule.order" :value="option.value"
                                            class="text-blue-500">
                                        <span class="text-sm font-regular text-gray-700 whitespace-nowrap">{{
                                            option.label }}</span>
                                    </label>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex justify-end space-x-2">
                        <button @click="resetSort"
                            class="button-secondary px-3 py-1.5 text-sm rounded-sm text-red-500"><span>Reset
                                Sort</span></button>
                        <button @click="applySort" class="button-primary px-3 py-1.5 text-sm rounded-sm"><span>Apply
                                Sort</span></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        initialColumns: Array,
        initialSort: Object
    },
    data() {
        return {
            isModalVisible: false,
            sortRules: this.initialSort ? [this.initialSort] : [],
            availableColumns: this.initialColumns,
        };
    },
    methods: {
        openModal() {
            this.isModalVisible = true;
        },
        closeModal() {
            this.isModalVisible = false;
        },
        addSortRule() {
            this.sortRules.push({ column: this.availableColumns[0], order: 'asc' });
        },
        removeSortRule(index) {
            this.sortRules.splice(index, 1);
        },
        resetSort() {
            this.sortRules = [];
        },
        applySort() {
            this.$inertia.post('/apply-sort', {
                sortRules: this.sortRules
            }).then(() => {
                this.closeModal();
            });
        },
        availableSortOptionsFor(column) {
            return [
                { label: 'Ascending', value: 'asc' },
                { label: 'Descending', value: 'desc' }
            ];
        }
    }
};
</script>
