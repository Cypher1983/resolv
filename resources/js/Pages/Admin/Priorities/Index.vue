<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PriorityFormModal from '@/Components/PriorityFormModal.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    priorities: { type: Array, required: true },
});

const showModal = ref(false);
const editingPriority = ref(null);

const openCreate = () => {
    editingPriority.value = null;
    showModal.value = true;
};

const openEdit = (priority) => {
    editingPriority.value = priority;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
};

const deletePriority = (priority) => {
    if (confirm('Delete this priority?')) {
        router.delete(route('admin.priorities.destroy', priority.slug));
    }
};
</script>

<template>
    <Head title="Admin Priorities" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Priorities & SLA</h2>
        </template>

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Priority Levels</h3>
                    <button @click="openCreate" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Add Priority
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Slug</th>
                                <th class="px-3 py-2">Description</th>
                                <th class="px-3 py-2">SLA</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="priority in priorities" :key="priority.id" class="text-slate-700">
                                <td class="px-3 py-2 font-medium text-slate-900">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: priority.color }"></span>
                                        {{ priority.name }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 uppercase tracking-wide text-slate-500">{{ priority.slug }}</td>
                                <td class="px-3 py-2">{{ priority.description || 'No description' }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-sm bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700">{{ priority.time_to_resolve }}h SLA</span>
                                </td>
                                <td class="w-px whitespace-nowrap px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(priority)" class="rounded-sm border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                                        <button @click="deletePriority(priority)" class="rounded-sm border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <PriorityFormModal :show="showModal" :priority="editingPriority" @close="closeModal" />
    </AuthenticatedLayout>
</template>
