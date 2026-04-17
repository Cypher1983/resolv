<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    categories: { type: Array, required: true },
    teams: { type: Array, required: true },
});

const createForm = useForm({
    name: '',
    color: '#3B82F6',
    description: '',
    team_id: null,
});

const editForm = useForm({
    id: null,
    name: '',
    color: '#3B82F6',
    description: '',
    team_id: null,
});

const createCategory = () => {
    createForm.post(route('admin.categories.store'), {
        onSuccess: () => createForm.reset('name', 'description', 'team_id'),
    });
};

const startEdit = (category) => {
    editForm.id = category.id;
    editForm.name = category.name;
    editForm.color = category.color;
    editForm.description = category.description || '';
    editForm.team_id = category.team_id ?? null;
};

const updateCategory = () => {
    editForm.put(route('admin.categories.update', editForm.id));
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

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-4 xl:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-800">Categories</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div v-for="category in categories" :key="category.id" class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-2 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: category.color }"></span>
                                <p class="font-medium text-slate-800">{{ category.name }}</p>
                            </div>
                            <span class="rounded bg-slate-100 px-2 py-1 text-xs text-slate-600">{{ category.tickets_count }} tickets</span>
                        </div>
                        <p class="mb-2 text-sm text-slate-600">{{ category.description || 'No description' }}</p>
                        <p class="mb-3 text-xs text-slate-500">
                            Team: <span class="font-medium text-slate-700">{{ category.team?.name || 'Unassigned' }}</span>
                        </p>
                        <div class="flex gap-2">
                            <button @click="startEdit(category)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                            <button @click="deleteCategory(category.id)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Create Category</h3>
                    <form @submit.prevent="createCategory" class="space-y-3">
                        <input v-model="createForm.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.name" />
                        <input v-model="createForm.color" type="color" class="h-10 w-full rounded-lg border border-slate-300 px-2 py-1" />
                        <InputError :message="createForm.errors.color" />
                        <textarea v-model="createForm.description" rows="3" placeholder="Description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="createForm.errors.description" />
                        <select v-model="createForm.team_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option :value="null">No team linked</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                        </select>
                        <InputError :message="createForm.errors.team_id" />
                        <button :disabled="createForm.processing" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Create</button>
                    </form>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Edit Category</h3>
                    <form v-if="editForm.id" @submit.prevent="updateCategory" class="space-y-3">
                        <input v-model="editForm.name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.name" />
                        <input v-model="editForm.color" type="color" class="h-10 w-full rounded-lg border border-slate-300 px-2 py-1" />
                        <InputError :message="editForm.errors.color" />
                        <textarea v-model="editForm.description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="editForm.errors.description" />
                        <select v-model="editForm.team_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option :value="null">No team linked</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                        </select>
                        <InputError :message="editForm.errors.team_id" />
                        <button :disabled="editForm.processing" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Save</button>
                    </form>
                    <p v-else class="text-sm text-slate-500">Select a category to edit.</p>
                </section>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
