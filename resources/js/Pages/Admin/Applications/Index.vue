<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, router } from '@inertiajs/vue3';

defineProps({
    applications: { type: Array, required: true },
    teams: { type: Array, required: true },
});

const createForm = useForm({
    name: '',
    slug: '',
    color: '#3B82F6',
    description: '',
    url: '',
    team_id: null,
    is_active: true,
});

const editForm = useForm({
    id: null,
    name: '',
    slug: '',
    color: '#3B82F6',
    description: '',
    url: '',
    team_id: null,
    is_active: true,
});

const createApplication = () => {
    createForm.post(route('admin.applications.store'), {
        onSuccess: () => createForm.reset('name', 'slug', 'description', 'url', 'team_id'),
    });
};

const startEdit = (application) => {
    editForm.id = application.id;
    editForm.name = application.name;
    editForm.slug = application.slug;
    editForm.color = application.color;
    editForm.description = application.description || '';
    editForm.url = application.url || '';
    editForm.team_id = application.team_id ?? null;
    editForm.is_active = !!application.is_active;
};

const updateApplication = () => {
    editForm.put(route('admin.applications.update', editForm.id));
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

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-4 xl:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-800">Managed Systems / Applications</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div v-for="application in applications" :key="application.id" class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-2 flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: application.color }"></span>
                                    <p class="font-medium text-slate-800">{{ application.name }}</p>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ application.slug }}</p>
                            </div>
                            <span class="rounded px-2 py-1 text-xs" :class="application.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                                {{ application.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                        <p class="mb-2 text-sm text-slate-600">{{ application.description || 'No description' }}</p>
                        <p class="mb-3 text-xs text-slate-500">
                            {{ application.team?.name || 'No team linked' }} • {{ application.tickets_count ?? 0 }} tickets
                        </p>
                        <a v-if="application.url" :href="application.url" target="_blank" class="mb-3 inline-block text-xs font-medium text-blue-700 hover:text-blue-800">
                            Open URL
                        </a>
                        <div class="flex gap-2">
                            <button @click="startEdit(application)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                            <button @click="deleteApplication(application.id)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Add System / Application</h3>
                    <form @submit.prevent="createApplication" class="space-y-3">
                        <input v-model="createForm.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.name" />
                        <input v-model="createForm.slug" type="text" placeholder="Slug" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.slug" />
                        <input v-model="createForm.color" type="color" class="h-10 w-full rounded-lg border border-slate-300 px-2 py-1" />
                        <InputError :message="createForm.errors.color" />
                        <input v-model="createForm.url" type="url" placeholder="https://example.com" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.url" />
                        <textarea v-model="createForm.description" rows="3" placeholder="Description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="createForm.errors.description" />
                        <select v-model="createForm.team_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option :value="null">No team linked</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                        </select>
                        <InputError :message="createForm.errors.team_id" />
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input v-model="createForm.is_active" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                            Active
                        </label>
                        <button :disabled="createForm.processing" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Create</button>
                    </form>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Edit Selected</h3>
                    <form v-if="editForm.id" @submit.prevent="updateApplication" class="space-y-3">
                        <input v-model="editForm.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.name" />
                        <input v-model="editForm.slug" type="text" placeholder="Slug" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.slug" />
                        <input v-model="editForm.color" type="color" class="h-10 w-full rounded-lg border border-slate-300 px-2 py-1" />
                        <InputError :message="editForm.errors.color" />
                        <input v-model="editForm.url" type="url" placeholder="https://example.com" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.url" />
                        <textarea v-model="editForm.description" rows="3" placeholder="Description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="editForm.errors.description" />
                        <select v-model="editForm.team_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option :value="null">No team linked</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                        </select>
                        <InputError :message="editForm.errors.team_id" />
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input v-model="editForm.is_active" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                            Active
                        </label>
                        <button :disabled="editForm.processing" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Save</button>
                    </form>
                    <p v-else class="text-sm text-slate-500">Select an entry to edit.</p>
                </section>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
