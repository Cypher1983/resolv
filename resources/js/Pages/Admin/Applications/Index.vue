<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ApplicationFormModal from '@/Components/ApplicationFormModal.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    applications: { type: Array, required: true },
    teams: { type: Array, required: true },
});

const showModal = ref(false);
const editingApplication = ref(null);

const openCreate = () => {
    editingApplication.value = null;
    showModal.value = true;
};

const openEdit = (application) => {
    editingApplication.value = application;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
};

const deleteApplication = (id) => {
    if (confirm('Delete this system/application?')) {
        router.delete(route('admin.applications.destroy', id));
    }
};
</script>

<template>
    <Head title="Admin Systems / Applications" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Systems / Applications</h2>
        </template>

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Managed Systems / Applications</h3>
                    <button @click="openCreate" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Add System / Application
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Description</th>
                                <th class="px-3 py-2">Team</th>
                                <th class="px-3 py-2">Tickets</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="application in applications" :key="application.id" class="text-slate-700">
                                <td class="px-3 py-2 font-medium text-slate-900">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: application.color }"></span>
                                        {{ application.name }}
                                    </span>
                                    <div class="text-xs font-normal text-slate-500">
                                        {{ application.slug }}
                                        <a v-if="application.url" :href="application.url" target="_blank" class="ml-2 font-medium text-blue-700 hover:text-blue-800">Open URL</a>
                                    </div>
                                </td>
                                <td class="px-3 py-2">{{ application.description || 'No description' }}</td>
                                <td class="px-3 py-2">{{ application.team?.name || 'No team linked' }}</td>
                                <td class="px-3 py-2">{{ application.tickets_count ?? 0 }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-sm px-2 py-1 text-xs" :class="application.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                                        {{ application.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="w-px whitespace-nowrap px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(application)" class="rounded-sm border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                                        <button @click="deleteApplication(application.id)" class="rounded-sm border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <ApplicationFormModal :show="showModal" :application="editingApplication" :teams="teams" @close="closeModal" />
    </AuthenticatedLayout>
</template>
