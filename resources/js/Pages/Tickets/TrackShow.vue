<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    ticket: { type: Object, required: true },
    replyUrl: { type: String, required: true },
    feedbackUrl: { type: String, default: null },
});

const replyForm = useForm({ body: '', attachments: [] });

const handleReplyAttachmentsChange = (event) => {
    replyForm.attachments = Array.from(event.target.files ?? []);
};

const submitReply = () => {
    replyForm.post(props.replyUrl, {
        forceFormData: true,
        onSuccess: () => replyForm.reset(),
    });
};

const statusTone = (status) => ({
    open: 'bg-amber-100 text-amber-700',
    pending: 'bg-blue-100 text-blue-700',
    resolved: 'bg-emerald-100 text-emerald-700',
    closed: 'bg-slate-200 text-slate-700',
})[status] || 'bg-slate-100 text-slate-600';

const formatFileSize = (size = 0) => {
    if (size < 1024) return `${size} B`;
    if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} KB`;
    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
};
</script>

<template>
    <GuestLayout>
        <Head title="Ticket Status" />

        <div class="mb-6 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">{{ ticket.reference_id }}</p>
                <h2 class="mt-0.5 text-xl font-bold text-slate-900">{{ ticket.subject }}</h2>
            </div>
            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold capitalize" :class="statusTone(ticket.status)">
                {{ ticket.status }}
            </span>
        </div>

        <p class="mb-6 whitespace-pre-line text-sm text-slate-600">{{ ticket.description }}</p>

        <div v-if="ticket.attachments.length" class="mb-6 space-y-1.5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Attachments</p>
            <a
                v-for="attachment in ticket.attachments"
                :key="attachment.id"
                :href="attachment.download_url"
                class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
            >
                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 0119.5 7.372L8.552 18.32m.009-.01l-.01.01" />
                </svg>
                <span class="flex-1 truncate">{{ attachment.original_name }}</span>
                <span class="shrink-0 text-xs text-slate-400">{{ formatFileSize(attachment.size) }}</span>
            </a>
        </div>

        <div v-if="ticket.status === 'closed' || ticket.status === 'resolved'" class="mb-6 rounded-lg border border-slate-200 bg-slate-50 p-4">
            <template v-if="ticket.csat_submitted_at">
                <p class="mb-2 text-sm font-medium text-slate-700">Your feedback</p>
                <div class="flex items-center gap-1">
                    <svg
                        v-for="star in 5"
                        :key="star"
                        class="h-5 w-5"
                        :class="star <= ticket.csat_rating ? 'text-amber-400' : 'text-slate-200'"
                        fill="currentColor"
                        viewBox="0 0 20 20"
                    >
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.951.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 00-.363 1.118l1.286 3.957c.3.922-.755 1.688-1.538 1.118l-3.367-2.445a1 1 0 00-1.176 0l-3.367 2.445c-.783.57-1.838-.196-1.538-1.118l1.286-3.957a1 1 0 00-.363-1.118L2.062 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z" />
                    </svg>
                </div>
                <p v-if="ticket.csat_comment" class="mt-2 text-sm text-slate-600">{{ ticket.csat_comment }}</p>
            </template>
            <template v-else-if="feedbackUrl">
                <p class="mb-2 text-sm font-medium text-slate-700">How did we do?</p>
                <a :href="feedbackUrl" class="inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-700">
                    Rate your experience
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                </a>
            </template>
        </div>

        <h3 class="mb-3 text-sm font-semibold text-slate-800">Conversation</h3>
        <div class="mb-6 space-y-3">
            <div v-for="reply in ticket.replies" :key="reply.id" class="rounded-lg border border-slate-200 p-3">
                <div class="mb-1.5 flex items-center justify-between text-xs text-slate-500">
                    <span class="font-medium text-slate-700">
                        {{ reply.author_name }}
                        <span class="ml-1 rounded-sm bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase">{{ reply.is_staff ? 'Support' : 'You' }}</span>
                    </span>
                    <span>{{ new Date(reply.created_at).toLocaleString() }}</span>
                </div>
                <p class="whitespace-pre-line text-sm text-slate-700">{{ reply.body }}</p>
                <div v-if="reply.attachments?.length" class="mt-2 space-y-1.5">
                    <a
                        v-for="attachment in reply.attachments"
                        :key="attachment.id"
                        :href="attachment.download_url"
                        class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
                    >
                        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 0119.5 7.372L8.552 18.32m.009-.01l-.01.01" />
                        </svg>
                        <span class="flex-1 truncate">{{ attachment.original_name }}</span>
                        <span class="shrink-0 text-xs text-slate-400">{{ formatFileSize(attachment.size) }}</span>
                    </a>
                </div>
            </div>
            <p v-if="!ticket.replies.length" class="text-sm text-slate-500">No replies yet.</p>
        </div>

        <form @submit.prevent="submitReply" class="space-y-2">
            <label for="body" class="block text-sm font-medium text-slate-700">Add a reply</label>
            <textarea
                id="body"
                v-model="replyForm.body"
                rows="4"
                required
                placeholder="Type your message..."
                class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-xs transition focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
            ></textarea>
            <p v-if="replyForm.errors.body" class="text-sm text-rose-600">{{ replyForm.errors.body }}</p>
            <div>
                <label for="reply_attachments" class="block text-sm font-medium text-slate-700">Attachments</label>
                <input
                    id="reply_attachments"
                    type="file"
                    multiple
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.webp"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-xs transition focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    @change="handleReplyAttachmentsChange"
                />
                <p class="mt-1 text-xs text-slate-500">Attach up to 5 files, 10MB each.</p>
                <ul v-if="replyForm.attachments.length" class="mt-2 list-inside list-disc text-xs text-slate-600">
                    <li v-for="file in replyForm.attachments" :key="`${file.name}-${file.size}`">{{ file.name }}</li>
                </ul>
                <p v-if="replyForm.errors.attachments || replyForm.errors['attachments.0']" class="text-sm text-rose-600">
                    {{ replyForm.errors.attachments || replyForm.errors['attachments.0'] }}
                </p>
            </div>
            <button
                type="submit"
                :disabled="replyForm.processing"
                class="w-full flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-700 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed"
            >
                {{ replyForm.processing ? 'Sending…' : 'Send reply' }}
            </button>
        </form>
    </GuestLayout>
</template>
