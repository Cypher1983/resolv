<script setup>
import { attachmentErrorMessage } from '@/composables/attachmentErrors';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps({
    categories: { type: Array, default: () => [] },
    applications: { type: Array, default: () => [] },
});

const form = useForm({
    name: '',
    email: '',
    subject: '',
    description: '',
    category_id: '',
    application_id: '',
    attachments: [],
});

const handleAttachmentsChange = (event) => {
    form.attachments = Array.from(event.target.files ?? []);
};

const submit = () => {
    form.post(route('guest.tickets.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Support" />

        <div class="mb-8">
            <h2 class="text-2xl font-bold text-ink">Submit a support ticket</h2>
            <p class="mt-1 text-sm text-muted">
                No account is required. Share your issue and the team will pick it up.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-4 rounded-xl border border-line bg-surface p-5 shadow-xs">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-body">Your name</label>
                    <input id="name" v-model="form.name" type="text" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="Jane Doe" />
                    <InputError :message="form.errors.name" class="mt-1.5" />
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-body">Email address</label>
                    <input id="email" v-model="form.email" type="email" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="jane@example.com" />
                    <InputError :message="form.errors.email" class="mt-1.5" />
                </div>
            </div>

            <div>
                <label for="subject" class="mb-1.5 block text-sm font-medium text-body">Subject</label>
                <input id="subject" v-model="form.subject" type="text" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="Summarize the issue" />
                <InputError :message="form.errors.subject" class="mt-1.5" />
            </div>

            <div>
                <label for="category_id" class="mb-1.5 block text-sm font-medium text-body">Category</label>
                <select id="category_id" v-model="form.category_id" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                    <option value="">Select category</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
                <InputError :message="form.errors.category_id" class="mt-1.5" />
            </div>

            <div v-if="applications.length">
                <label for="application_id" class="mb-1.5 block text-sm font-medium text-body">System / Application <span class="font-normal text-muted">(optional)</span></label>
                <select id="application_id" v-model="form.application_id" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                    <option value="">Not sure / not listed</option>
                    <option v-for="application in applications" :key="application.id" :value="application.id">{{ application.name }}</option>
                </select>
                <p class="mt-1 text-xs text-muted">Choosing the affected system gets your ticket to the right specialist faster.</p>
                <InputError :message="form.errors.application_id" class="mt-1.5" />
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-body">Description</label>
                <textarea id="description" v-model="form.description" rows="6" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="Describe what you need help with."></textarea>
                <InputError :message="form.errors.description" class="mt-1.5" />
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

            <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-accent px-4 py-2.5 text-sm font-medium text-on-accent hover:bg-accent-strong disabled:opacity-60">
                {{ form.processing ? 'Submitting...' : 'Submit ticket' }}
            </button>
        </form>
    </GuestLayout>
</template>
