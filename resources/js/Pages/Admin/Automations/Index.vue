<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    automations: { type: Array, required: true },
});

const createForm = useForm({
    name: '',
    description: '',
    trigger: 'ticket_created',
    conditions: [{ field: 'priority', operator: 'equals', value: 'high' }],
    actions: [{ type: 'notify_admin', value: null }],
});

const editForm = useForm({
    id: null,
    name: '',
    description: '',
    trigger: 'ticket_created',
    conditionsText: '[]',
    actionsText: '[]',
    is_active: true,
});

const triggers = [
    'ticket_created',
    'reply_added',
    'status_changed',
    'priority_changed',
    'ticket_unassigned',
];

const createAutomation = () => {
    createForm.post(route('admin.automations.store'), {
        onSuccess: () => createForm.reset('name', 'description'),
    });
};

const startEdit = (automation) => {
    editForm.id = automation.id;
    editForm.name = automation.name;
    editForm.description = automation.description || '';
    editForm.trigger = automation.trigger;
    editForm.conditionsText = JSON.stringify(automation.conditions, null, 2);
    editForm.actionsText = JSON.stringify(automation.actions, null, 2);
    editForm.is_active = !!automation.is_active;
};

const updateAutomation = () => {
    let conditions;
    let actions;

    try {
        conditions = JSON.parse(editForm.conditionsText || '[]');
        actions = JSON.parse(editForm.actionsText || '[]');
    } catch {
        alert('Conditions and actions must be valid JSON arrays.');
        return;
    }

    editForm.transform((data) => ({
        name: data.name,
        description: data.description,
        trigger: data.trigger,
        conditions,
        actions,
        is_active: data.is_active,
    })).put(route('admin.automations.update', editForm.id));
};

const deleteAutomation = (id) => {
    if (confirm('Delete this automation rule?')) {
        router.delete(route('admin.automations.destroy', id));
    }
};
</script>

<template>
    <Head title="Admin Automations" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Automations</h2>
        </template>

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-4 xl:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-800">Automation Rules</h3>
                <div class="space-y-3">
                    <article v-for="automation in automations" :key="automation.id" class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-2 flex items-start justify-between gap-2">
                            <div>
                                <p class="font-medium text-slate-900">{{ automation.name }}</p>
                                <p class="text-xs text-slate-500">Trigger: {{ automation.trigger }}</p>
                            </div>
                            <span class="rounded px-2 py-1 text-xs" :class="automation.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                                {{ automation.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-600">{{ automation.description || 'No description' }}</p>
                        <div class="mt-3 flex gap-2">
                            <button @click="startEdit(automation)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                            <button @click="deleteAutomation(automation.id)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                        </div>
                    </article>
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Create Automation</h3>
                    <form @submit.prevent="createAutomation" class="space-y-3">
                        <input v-model="createForm.name" type="text" placeholder="Rule name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.name" />
                        <textarea v-model="createForm.description" rows="2" placeholder="Description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <select v-model="createForm.trigger" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="trigger in triggers" :key="trigger" :value="trigger">{{ trigger }}</option>
                        </select>
                        <button :disabled="createForm.processing" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Create</button>
                    </form>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Edit Automation</h3>
                    <form v-if="editForm.id" @submit.prevent="updateAutomation" class="space-y-3">
                        <input v-model="editForm.name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <textarea v-model="editForm.description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <select v-model="editForm.trigger" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="trigger in triggers" :key="trigger" :value="trigger">{{ trigger }}</option>
                        </select>
                        <label class="block text-xs uppercase text-slate-500">Conditions (JSON array)</label>
                        <textarea v-model="editForm.conditionsText" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs"></textarea>
                        <label class="block text-xs uppercase text-slate-500">Actions (JSON array)</label>
                        <textarea v-model="editForm.actionsText" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs"></textarea>
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input v-model="editForm.is_active" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                            Active
                        </label>
                        <button :disabled="editForm.processing" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Save</button>
                    </form>
                    <p v-else class="text-sm text-slate-500">Select a rule to edit.</p>
                </section>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
