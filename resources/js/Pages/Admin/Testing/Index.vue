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
            <h2 class="text-xl font-semibold text-ink">Admin • Testing</h2>
        </template>

        <div class="space-y-5 p-6">
            <section class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                <form @submit.prevent="save" class="space-y-5">
                    <div>
                        <h3 class="text-sm font-semibold text-ink">Testing mode</h3>
                        <p class="mt-1 text-sm text-muted">
                            While testing mode is on, no user or customer is emailed: every email goes only to the test addresses below,
                            marked <span class="font-mono">[TEST]</span>, with the real recipients in its <span class="font-mono">X-Original-To</span> header.
                            In-app notifications are not created. Emails already queued are caught too.
                        </p>
                    </div>

                    <label class="flex items-center gap-3">
                        <input v-model="form.enabled" type="checkbox" class="h-5 w-5 rounded-sm border-line-strong text-warn" />
                        <span class="text-sm font-medium text-body">Testing mode is on</span>
                        <span v-if="form.enabled" class="rounded-sm bg-warn/10 px-2 py-0.5 text-xs font-medium text-warn">On</span>
                        <span v-else class="rounded-sm bg-raised px-2 py-0.5 text-xs text-body">Off</span>
                    </label>
                    <InputError :message="form.errors.enabled" />

                    <div class="max-w-lg space-y-2">
                        <label for="new-recipient" class="block text-sm font-medium text-body">Test email addresses</label>
                        <div class="flex gap-2">
                            <input
                                id="new-recipient"
                                v-model="newRecipient"
                                type="email"
                                placeholder="tester@example.com"
                                class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm"
                                @keydown.enter.prevent="addRecipient"
                            />
                            <button type="button" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm hover:bg-raised" @click="addRecipient">Add</button>
                        </div>
                        <InputError :message="form.errors.recipients" />
                        <InputError v-for="error in recipientErrors" :key="error.email" :message="`${error.email}: ${error.message}`" />

                        <ul v-if="form.recipients.length" class="divide-y divide-line rounded-lg border border-line">
                            <li v-for="(email, index) in form.recipients" :key="email" class="flex items-center justify-between px-3 py-2 text-sm">
                                <span class="text-body">{{ email }}</span>
                                <button type="button" class="rounded-sm border border-danger/40 px-2 py-1 text-xs text-danger hover:bg-danger/10" @click="removeRecipient(index)">Remove</button>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-muted">No test addresses yet. Add at least one before turning testing mode on.</p>
                    </div>

                    <div>
                        <button :disabled="form.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong disabled:opacity-50">
                            Save
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
