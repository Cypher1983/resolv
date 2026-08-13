<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});
const attachmentInput = ref(null);

const form = useForm({
    name: '',
    email: '',
    subject: '',
    description: '',
    category_id: '',
    attachments: [],
});

const handleAttachmentsChange = (event) => {
    form.attachments = Array.from(event.target.files ?? []);
};

const submit = () => {
    form.post(route('guest.tickets.store'), {
        forceFormData: true,
        onSuccess: () => {
            form.reset('subject', 'description', 'category_id', 'attachments');

            if (attachmentInput.value) {
                attachmentInput.value.value = null;
            }
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Support" />

        <div class="mb-8">
            <div class="mb-3 inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                Public support portal
            </div>
            <h2 class="text-2xl font-bold text-slate-900">Submit a support ticket</h2>
            <p class="mt-1 text-sm text-slate-500">
                No account is required. Share your issue and the team will pick it up.
            </p>
        </div>

        <div
            v-if="flash.success"
            class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
        >
            {{ flash.success }}
        </div>

        <form @submit.prevent="submit" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Your name</label>
                    <input id="name" v-model="form.name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" placeholder="Jane Doe" />
                    <InputError :message="form.errors.name" class="mt-1.5" />
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
                    <input id="email" v-model="form.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" placeholder="jane@example.com" />
                    <InputError :message="form.errors.email" class="mt-1.5" />
                </div>
            </div>

            <div>
                <label for="subject" class="mb-1.5 block text-sm font-medium text-slate-700">Subject</label>
                <input id="subject" v-model="form.subject" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" placeholder="Summarize the issue" />
                <InputError :message="form.errors.subject" class="mt-1.5" />
            </div>

            <div>
                <label for="category_id" class="mb-1.5 block text-sm font-medium text-slate-700">Category</label>
                <select id="category_id" v-model="form.category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select category</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
                <InputError :message="form.errors.category_id" class="mt-1.5" />
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Description</label>
                <textarea id="description" v-model="form.description" rows="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" placeholder="Describe what you need help with."></textarea>
                <InputError :message="form.errors.description" class="mt-1.5" />
            </div>

            <div>
                <label for="attachments" class="mb-1.5 block text-sm font-medium text-slate-700">Attachments</label>
                <input
                    id="attachments"
                    ref="attachmentInput"
                    type="file"
                    multiple
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.webp"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                    @change="handleAttachmentsChange"
                />
                <p class="mt-1 text-xs text-slate-500">Attach up to 5 files, 10MB each.</p>
                <ul v-if="form.attachments.length" class="mt-2 list-inside list-disc text-xs text-slate-600">
                    <li v-for="file in form.attachments" :key="`${file.name}-${file.size}`">{{ file.name }}</li>
                </ul>
                <InputError :message="form.errors.attachments || form.errors['attachments.0']" class="mt-1.5" />
            </div>

            <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-60">
                {{ form.processing ? 'Submitting...' : 'Submit ticket' }}
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-400 lg:hidden">
            Already submitted a ticket?
            <Link :href="route('track.create')" class="font-medium text-blue-600 hover:underline">Track its status</Link>
        </p>

        <p class="mt-2 text-center text-xs text-slate-400 lg:hidden">
            Already have an account?
            <Link :href="route('login')" class="font-medium text-blue-600 hover:underline">Sign in</Link>
        </p>
    </GuestLayout>
</template>
