<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TeamFormModal from '@/Components/TeamFormModal.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    teams: { type: Array, required: true },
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
            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Teams</h3>
                    <button @click="openCreate" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Add Team
                    </button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div v-for="team in teams" :key="team.id" class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: team.color }"></span>
                                <p class="font-medium text-slate-800">{{ team.name }}</p>
                            </div>
                            <span class="rounded bg-slate-100 px-2 py-1 text-xs text-slate-600">{{ team.users_count }} members • {{ team.categories_count ?? 0 }} categories</span>
                        </div>
                        <p class="mb-3 text-sm text-slate-600">{{ team.description || 'No description' }}</p>
                        <div class="flex gap-2">
                            <button @click="openEdit(team)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                            <button @click="deleteTeam(team.id)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <TeamFormModal :show="showModal" :team="editingTeam" @close="closeModal" />
    </AuthenticatedLayout>
</template>
