<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TeamFormModal from '@/Components/TeamFormModal.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    teams: { type: Array, required: true },
    customers: { type: Array, default: () => [] },
});

const showModal = ref(false);
const editingTeam = ref(null);

const openCreate = () => {
    editingTeam.value = null;
    showModal.value = true;
};

const openEdit = (team) => {
    editingTeam.value = team;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
};

const deleteTeam = (id) => {
    if (confirm('Delete this team?')) {
        router.delete(route('admin.teams.destroy', id));
    }
};
</script>

<template>
    <Head title="Admin Teams" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Teams</h2>
        </template>

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Teams</h3>
                    <button @click="openCreate" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Add Team
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Description</th>
                                <th class="px-3 py-2">Members</th>
                                <th class="px-3 py-2">Applications</th>
                                <th class="px-3 py-2">Categories</th>
                                <th class="px-3 py-2">Customers</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="team in teams" :key="team.id" class="text-slate-700">
                                <td class="px-3 py-2 font-medium text-slate-900">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: team.color }"></span>
                                        {{ team.name }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">{{ team.description || 'No description' }}</td>
                                <td class="px-3 py-2">
                                    <div v-if="team.users?.length" class="flex max-w-xs flex-wrap gap-1">
                                        <span
                                            v-for="member in team.users"
                                            :key="member.id"
                                            class="rounded-sm bg-slate-100 px-2 py-0.5 text-xs text-slate-700"
                                            :class="{ 'bg-amber-100 text-amber-800': !member.is_available }"
                                            :title="member.is_available ? 'Available' : 'Away'"
                                        >
                                            {{ member.name }}<span v-if="member.pivot?.is_lead" class="font-medium"> · lead</span><span v-if="!member.is_available"> · away</span>
                                        </span>
                                    </div>
                                    <span v-else class="text-xs text-rose-600">No members: tickets will wait in the queue</span>
                                </td>
                                <td class="px-3 py-2">
                                    <div v-if="team.applications?.length" class="flex max-w-xs flex-wrap gap-1">
                                        <span v-for="application in team.applications" :key="application.id" class="rounded-sm bg-cyan-50 px-2 py-0.5 text-xs text-cyan-700">
                                            {{ application.name }}
                                        </span>
                                    </div>
                                    <span v-else class="text-slate-400">—</span>
                                </td>
                                <td class="px-3 py-2">{{ team.categories_count ?? 0 }}</td>
                                <td class="px-3 py-2">{{ team.customers_count ?? 0 }}</td>
                                <td class="w-px whitespace-nowrap px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(team)" class="rounded-sm border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                                        <button @click="deleteTeam(team.id)" class="rounded-sm border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <TeamFormModal :show="showModal" :team="editingTeam" :customers="customers" @close="closeModal" />
    </AuthenticatedLayout>
</template>
