<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CategoryFormModal from '@/Components/CategoryFormModal.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    categories: { type: Array, required: true },
    teams: { type: Array, required: true },
});

const showModal = ref(false);
const editingCategory = ref(null);

const openCreate = () => {
    editingCategory.value = null;
    showModal.value = true;
};

const openEdit = (category) => {
    editingCategory.value = category;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
};

const deleteCategory = (id) => {
    if (confirm('Delete this category?')) {
        router.delete(route('admin.categories.destroy', id));
    }
};
</script>

<template>
    <Head title="Admin Categories" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Categories</h2>
        </template>

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Categories</h3>
                    <button @click="openCreate" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Add Category
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="w-px whitespace-nowrap px-3 py-2" title="Use this as category_id in the ticket API">ID</th>
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Description</th>
                                <th class="px-3 py-2">Team</th>
                                <th class="px-3 py-2">Tickets</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="category in categories" :key="category.id" class="text-slate-700">
                                <td class="w-px whitespace-nowrap px-3 py-2 font-mono text-xs text-slate-500">{{ category.id }}</td>
                                <td class="px-3 py-2 font-medium text-slate-900">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: category.color }"></span>
                                        {{ category.name }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">{{ category.description || 'No description' }}</td>
                                <td class="px-3 py-2">{{ category.team?.name || 'Unassigned' }}</td>
                                <td class="px-3 py-2">{{ category.tickets_count }}</td>
                                <td class="w-px whitespace-nowrap px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(category)" class="rounded-sm border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                                        <button @click="deleteCategory(category.id)" class="rounded-sm border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <CategoryFormModal :show="showModal" :category="editingCategory" :teams="teams" @close="closeModal" />
    </AuthenticatedLayout>
</template>
