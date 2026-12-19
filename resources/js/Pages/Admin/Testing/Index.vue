<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    enabled: { type: Boolean, required: true },
    recipients: { type: Array, required: true },
});

const form = useForm({
    enabled: props.enabled,
    recipients: [...props.recipients],
});

const newRecipient = ref('');

const addRecipient = () => {
    const email = newRecipient.value.trim().toLowerCase();
    if (!email) return;
    if (!form.recipients.includes(email)) form.recipients.push(email);
    newRecipient.value = '';
};

const removeRecipient = (index) => form.recipients.splice(index, 1);

const recipientErrors = computed(() =>
    Object.entries(form.errors)
        .filter(([key]) => key.startsWith('recipients.'))
        .map(([key, message]) => ({ email: form.recipients[Number(key.split('.')[1])], message })),
);

const save = () => {
    // Keep an address typed but not yet added.
    addRecipient();
    form.put(route('admin.testing.update'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Admin Testing" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Testing</h2>
        </template>

        <div class="space-y-5 p-6">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <form @submit.prevent="save" class="space-y-5">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">Testing mode</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            While testing mode is on, no user or customer is emailed: every email goes only to the test addresses below,
                            marked <span class="font-mono">[TEST]</span>, with the real recipients in its <span class="font-mono">X-Original-To</span> header.
                            In-app notifications are not created. Emails already queued are caught too.
                        </p>
                    </div>

                    <label class="flex items-center gap-3">
                        <input v-model="form.enabled" type="checkbox" class="h-5 w-5 rounded-sm border-slate-300 text-amber-600" />
                        <span class="text-sm font-medium text-slate-700">Testing mode is on</span>
                        <span v-if="form.enabled" class="rounded-sm bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">On</span>
                        <span v-else class="rounded-sm bg-slate-100 px-2 py-0.5 text-xs text-slate-600">Off</span>
                    </label>
                    <InputError :message="form.errors.enabled" />

                    <div class="max-w-lg space-y-2">
                        <label for="new-recipient" class="block text-sm font-medium text-slate-700">Test email addresses</label>
                        <div class="flex gap-2">
                            <input
                                id="new-recipient"
                                v-model="newRecipient"
                                type="email"
                                placeholder="tester@example.com"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                @keydown.enter.prevent="addRecipient"
                            />
                            <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50" @click="addRecipient">Add</button>
                        </div>
                        <InputError :message="form.errors.recipients" />
                        <InputError v-for="error in recipientErrors" :key="error.email" :message="`${error.email}: ${error.message}`" />

                        <ul v-if="form.recipients.length" class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                            <li v-for="(email, index) in form.recipients" :key="email" class="flex items-center justify-between px-3 py-2 text-sm">
                                <span class="text-slate-700">{{ email }}</span>
                                <button type="button" class="rounded-sm border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50" @click="removeRecipient(index)">Remove</button>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-slate-500">No test addresses yet. Add at least one before turning testing mode on.</p>
                    </div>

                    <div>
                        <button :disabled="form.processing" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">
                            Save
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
