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
            <h2 class="text-xl font-semibold text-ink">Admin • Systems / Applications</h2>
        </template>

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-line bg-surface p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-ink">Managed Systems / Applications</h3>
                    <button @click="openCreate" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                        Add System / Application
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Description</th>
                                <th class="px-3 py-2">Team</th>
                                <th class="px-3 py-2">Tickets</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="application in applications" :key="application.id" class="text-body">
                                <td class="px-3 py-2 font-medium text-ink">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: application.color }"></span>
                                        {{ application.name }}
                                    </span>
                                    <div class="text-xs font-normal text-muted">
                                        {{ application.slug }}
                                        <a v-if="application.url" :href="application.url" target="_blank" class="ml-2 font-medium text-accent-ink hover:text-accent-strong">Open URL</a>
                                    </div>
                                </td>
                                <td class="px-3 py-2">{{ application.description || 'No description' }}</td>
                                <td class="px-3 py-2">{{ application.team?.name || 'No team linked' }}</td>
                                <td class="px-3 py-2">{{ application.tickets_count ?? 0 }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-sm px-2 py-1 text-xs" :class="application.is_active ? 'bg-ok/10 text-ok' : 'bg-raised text-body'">
                                        {{ application.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="w-px whitespace-nowrap px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(application)" class="rounded-sm border border-line-strong px-2 py-1 text-xs hover:bg-raised">Edit</button>
                                        <button @click="deleteApplication(application.id)" class="rounded-sm border border-danger/40 px-2 py-1 text-xs text-danger hover:bg-danger/10">Delete</button>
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
