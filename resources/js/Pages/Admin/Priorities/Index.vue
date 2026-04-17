<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    priorities: { type: Array, required: true },
});

const editForm = useForm({
    id: null,
    slug: '',
    name: '',
    color: '#64748B',
    description: '',
    time_to_resolve: 24,
});

const startEdit = (priority) => {
    editForm.id = priority.id;
    editForm.slug = priority.slug;
    editForm.name = priority.name;
    editForm.color = priority.color;
    editForm.description = priority.description || '';
    editForm.time_to_resolve = priority.time_to_resolve;
};

if (props.priorities.length) {
    startEdit(props.priorities[0]);
}

const updatePriority = () => {
    editForm.patch(route('admin.priorities.update', editForm.slug));
};
</script>

<template>
    <Head title="Admin Priorities" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Priorities & SLA</h2>
        </template>

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
                <h3 class="text-sm font-semibold text-slate-800">Priority Levels</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div v-for="priority in priorities" :key="priority.id" class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-2 flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: priority.color }"></span>
                                    <p class="font-medium text-slate-800">{{ priority.name }}</p>
                                </div>
                                <p class="mt-1 text-xs uppercase tracking-wide text-slate-500">{{ priority.slug }}</p>
                            </div>
                            <span class="rounded bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700">
                                {{ priority.time_to_resolve }}h SLA
                            </span>
                        </div>

                        <p class="mb-3 text-sm text-slate-600">{{ priority.description || 'No description' }}</p>

                        <button @click="startEdit(priority)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">
                            Edit
                        </button>
                    </div>
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Edit Selected Priority</h3>
                    <form v-if="editForm.id" @submit.prevent="updatePriority" class="space-y-3">
                        <input v-model="editForm.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.name" />

                        <input v-model="editForm.color" type="color" class="h-10 w-full rounded-lg border border-slate-300 px-2 py-1" />
                        <InputError :message="editForm.errors.color" />

                        <textarea v-model="editForm.description" rows="3" placeholder="Description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="editForm.errors.description" />

                        <div>
                            <label class="mb-1 block text-xs uppercase text-slate-500">Resolution target (hours)</label>
                            <input v-model="editForm.time_to_resolve" type="number" min="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="editForm.errors.time_to_resolve" class="mt-1" />
                        </div>

                        <button :disabled="editForm.processing" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                            Save SLA
                        </button>
                    </form>
                    <p v-else class="text-sm text-slate-500">Select a priority to edit.</p>
                </section>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
