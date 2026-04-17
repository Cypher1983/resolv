<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, router } from '@inertiajs/vue3';

defineProps({
    teams: { type: Array, required: true },
});

const createForm = useForm({
    name: '',
    color: '#2563EB',
    description: '',
});

const editForm = useForm({
    id: null,
    name: '',
    color: '#2563EB',
    description: '',
});

const createTeam = () => {
    createForm.post(route('admin.teams.store'), {
        onSuccess: () => createForm.reset('name', 'description'),
    });
};

const startEdit = (team) => {
    editForm.id = team.id;
    editForm.name = team.name;
    editForm.color = team.color;
    editForm.description = team.description || '';
};

const updateTeam = () => {
    editForm.put(route('admin.teams.update', editForm.id));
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

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-4 xl:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-800">Teams</h3>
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
                            <button @click="startEdit(team)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                            <button @click="deleteTeam(team.id)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Create Team</h3>
                    <form @submit.prevent="createTeam" class="space-y-3">
                        <input v-model="createForm.name" type="text" placeholder="Team name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.name" />
                        <input v-model="createForm.color" type="color" class="h-10 w-full rounded-lg border border-slate-300 px-2 py-1" />
                        <InputError :message="createForm.errors.color" />
                        <textarea v-model="createForm.description" rows="3" placeholder="What this team handles" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="createForm.errors.description" />
                        <button :disabled="createForm.processing" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Create</button>
                    </form>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Edit Team</h3>
                    <form v-if="editForm.id" @submit.prevent="updateTeam" class="space-y-3">
                        <input v-model="editForm.name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.name" />
                        <input v-model="editForm.color" type="color" class="h-10 w-full rounded-lg border border-slate-300 px-2 py-1" />
                        <InputError :message="editForm.errors.color" />
                        <textarea v-model="editForm.description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="editForm.errors.description" />
                        <button :disabled="editForm.processing" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Save</button>
                    </form>
                    <p v-else class="text-sm text-slate-500">Select a team to edit.</p>
                </section>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
