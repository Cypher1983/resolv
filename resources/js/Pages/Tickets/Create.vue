<script setup>
import { attachmentErrorMessage } from '@/composables/attachmentErrors';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    categories: { type: Array, required: true },
    applications: { type: Array, required: true },
    priorities: { type: Array, required: true },
    canSubmitAsGuest: { type: Boolean, default: false },
    canChoosePriority: { type: Boolean, default: false },
});

const form = useForm({
    subject: '',
    description: '',
    category_id: '',
    application_id: '',
    priority: 'medium',
    as_guest: false,
    guest_name: '',
    guest_email: '',
    attachments: [],
});

const handleAttachmentsChange = (event) => {
    form.attachments = Array.from(event.target.files ?? []);
};

const submit = () => {
    form.post(route('tickets.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Create Ticket" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-ink">Create Ticket</h2>
                <Link :href="route('tickets.index')" class="text-sm font-medium text-accent-ink hover:text-accent-strong">Back to tickets</Link>
            </div>
        </template>

        <div class="p-6">
            <form @submit.prevent="submit" class="mx-auto max-w-3xl space-y-5 rounded-xl border border-line bg-surface p-6 shadow-xs">
                <div>
                    <label for="subject" class="mb-1.5 block text-sm font-medium text-body">Subject</label>
                    <input id="subject" v-model="form.subject" type="text" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="Summarize the issue" />
                    <InputError :message="form.errors.subject" class="mt-1.5" />
                </div>

                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-body">Description</label>
                    <textarea id="description" v-model="form.description" rows="7" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="Share full details so the team can help quickly."></textarea>
                    <InputError :message="form.errors.description" class="mt-1.5" />
                </div>

                <div class="grid gap-4" :class="canChoosePriority ? 'sm:grid-cols-3' : 'sm:grid-cols-2'">
                    <div>
                        <label for="category" class="mb-1.5 block text-sm font-medium text-body">Category</label>
                        <select id="category" v-model="form.category_id" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                            <option value="">Select category</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                        <InputError :message="form.errors.category_id" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="application" class="mb-1.5 block text-sm font-medium text-body">System / Application</label>
                        <select id="application" v-model="form.application_id" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                            <option value="">Select system</option>
                            <option v-for="application in applications" :key="application.id" :value="application.id">{{ application.name }}</option>
                        </select>
                        <InputError :message="form.errors.application_id" class="mt-1.5" />
                    </div>

                    <div v-if="canChoosePriority">
                        <label for="priority" class="mb-1.5 block text-sm font-medium text-body">Priority</label>
                        <select id="priority" v-model="form.priority" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                            <option v-for="priority in priorities" :key="priority.slug" :value="priority.slug">{{ priority.name }}</option>
                        </select>
                        <p class="mt-1 text-xs text-muted">
                            SLA target: {{ priorities.find((item) => item.slug === form.priority)?.time_to_resolve ?? '—' }} hours
                        </p>
                        <InputError :message="form.errors.priority" class="mt-1.5" />
                    </div>
                </div>

                <div v-if="canSubmitAsGuest" class="rounded-lg border border-line bg-raised p-4">
                    <label class="flex items-center gap-2 text-sm font-medium text-body">
                        <input type="checkbox" v-model="form.as_guest" class="rounded-sm border-line-strong" />
                        Submit on behalf of a guest
                    </label>

                    <div v-if="form.as_guest" class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="guest_name" class="mb-1.5 block text-sm font-medium text-body">Guest name</label>
                            <input id="guest_name" v-model="form.guest_name" type="text" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="Full name" />
                            <InputError :message="form.errors.guest_name" class="mt-1.5" />
                        </div>

                        <div>
                            <label for="guest_email" class="mb-1.5 block text-sm font-medium text-body">Guest email</label>
                            <input id="guest_email" v-model="form.guest_email" type="email" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="name@example.com" />
                            <InputError :message="form.errors.guest_email" class="mt-1.5" />
                        </div>
                    </div>
                </div>

                <div>
                    <label for="attachments" class="mb-1.5 block text-sm font-medium text-body">Attachments</label>
                    <input
                        id="attachments"
                        type="file"
                        multiple
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.webp"
                        class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden"
                        @change="handleAttachmentsChange"
                    />
                    <p class="mt-1 text-xs text-muted">Attach up to 5 files, 10MB each.</p>
                    <ul v-if="form.attachments.length" class="mt-2 list-inside list-disc text-xs text-body">
                        <li v-for="file in form.attachments" :key="`${file.name}-${file.size}`">{{ file.name }}</li>
                    </ul>
                    <InputError :message="attachmentErrorMessage(form.errors)" class="mt-1.5" />
                </div>

                <div class="flex justify-end gap-2">
                    <AppButton :href="route('tickets.index')" variant="secondary">Cancel</AppButton>
                    <AppButton type="submit" :loading="form.processing">
                        {{ form.processing ? 'Creating...' : 'Create Ticket' }}
                    </AppButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
