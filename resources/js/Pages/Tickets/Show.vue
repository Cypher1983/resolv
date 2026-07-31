<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    ticket: { type: Object, required: true },
    categories: { type: Array, required: true },
    applications: { type: Array, required: true },
    agents: { type: Array, required: true },
    tags: { type: Array, required: true },
    priorities: { type: Array, required: true },
    canLinkCustomer: { type: Boolean, default: false },
    customers: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isStaff = computed(() => ['admin', 'agent'].includes(user.value?.role));
const isAdmin = computed(() => user.value?.role === 'admin');

const statusForm = useForm({ status: props.ticket.status });
const assignForm = useForm({ assigned_to: props.ticket.assigned_to ?? '' });
const updateForm = useForm({
    subject: props.ticket.subject,
    category_id: props.ticket.category_id ?? '',
    application_id: props.ticket.application_id ?? '',
    priority: props.ticket.priority,
    tag_ids: props.ticket.tags.map((t) => t.id),
});
const replyForm = useForm({ body: '', is_internal: false });
const linkCustomerForm = useForm({ customer_id: '' });

const linkableCustomers = computed(() => {
    const linkedIds = props.ticket.customers.map((c) => c.id);
    return props.customers.filter((c) => !linkedIds.includes(c.id));
});

const visibleReplies = computed(() => {
    if (isStaff.value) return props.ticket.replies;
    return props.ticket.replies.filter((reply) => !reply.is_internal);
});

const replyRole = (reply) => reply.user?.roles?.[0]?.name || 'customer';

const formatFileSize = (size = 0) => {
    if (size < 1024) return `${size} B`;
    if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} KB`;
    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
};

const updateStatus = () => statusForm.patch(route('tickets.status', props.ticket.id));
const updateAssignment = () => assignForm.patch(route('tickets.assign', props.ticket.id));
const updateTicket = () => updateForm.patch(route('tickets.update', props.ticket.id));
const sendReply = () => {
    replyForm.post(route('tickets.replies.store', props.ticket.id), {
        onSuccess: () => {
            replyForm.reset('body', 'is_internal');
        },
    });
};
const removeTicket = () => {
    if (confirm('Delete this ticket permanently?')) {
        updateForm.delete(route('tickets.destroy', props.ticket.id));
    }
};

const linkCustomer = () => {
    linkCustomerForm.post(route('tickets.customer.link', props.ticket.id), {
        preserveScroll: true,
        onSuccess: () => linkCustomerForm.reset(),
    });
};

const unlinkCustomer = (customerId) => {
    router.delete(route('tickets.customer.unlink', [props.ticket.id, customerId]), { preserveScroll: true });
};

const statusTone = (status) => ({
    open: 'bg-amber-100 text-amber-700',
    pending: 'bg-blue-100 text-blue-700',
    resolved: 'bg-emerald-100 text-emerald-700',
    closed: 'bg-slate-200 text-slate-700',
}[status] ?? 'bg-slate-100 text-slate-700');
</script>

<template>
    <Head :title="ticket.reference_id" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-slate-800">{{ ticket.reference_id }}</h2>
                    <p class="text-sm text-slate-500">{{ ticket.subject }}</p>
                </div>
                <Link :href="route('tickets.index')" class="text-sm font-medium text-blue-700 hover:text-blue-800">Back to tickets</Link>
            </div>
        </template>

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-6 xl:col-span-2">
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center gap-2">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium capitalize" :class="statusTone(ticket.status)">{{ ticket.status }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :style="{ backgroundColor: `${ticket.priority_setting?.color || '#CBD5E1'}20`, color: ticket.priority_setting?.color || '#334155' }">
                            {{ ticket.priority_setting?.name || ticket.priority }}
                        </span>
                        <span v-if="ticket.priority_setting?.time_to_resolve" class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-medium text-violet-700">
                            SLA {{ ticket.priority_setting.time_to_resolve }}h
                        </span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ ticket.category?.name || 'Uncategorized' }}</span>
                        <span v-if="ticket.application?.name" class="rounded-full bg-cyan-100 px-2.5 py-1 text-xs text-cyan-700">{{ ticket.application.name }}</span>
                        <span v-if="ticket.category?.team?.name" class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs text-indigo-700">{{ ticket.category.team.name }}</span>
                    </div>
                    <p class="whitespace-pre-line text-sm leading-6 text-slate-700">{{ ticket.description }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <span v-for="tag in ticket.tags" :key="tag.id" class="rounded-full px-2.5 py-1 text-xs" :style="{ backgroundColor: `${tag.color}20`, color: '#334155' }">
                            {{ tag.name }}
                        </span>
                    </div>

                    <div v-if="ticket.attachments?.length" class="mt-5 border-t border-slate-200 pt-4">
                        <h3 class="mb-2 text-sm font-semibold text-slate-800">Attachments</h3>
                        <div class="space-y-2">
                            <a
                                v-for="attachment in ticket.attachments"
                                :key="attachment.id"
                                :href="route('tickets.attachments.download', [ticket.id, attachment.id])"
                                class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm text-blue-700 hover:bg-slate-50"
                            >
                                <span class="truncate pr-3">{{ attachment.original_name }}</span>
                                <span class="shrink-0 text-xs text-slate-500">{{ formatFileSize(attachment.size) }}</span>
                            </a>
                        </div>
                    </div>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-semibold text-slate-800">Conversation</h3>
                    <div class="space-y-4">
                        <div v-for="reply in visibleReplies" :key="reply.id" class="rounded-lg border border-slate-200 p-4">
                            <div class="mb-2 flex items-center justify-between text-xs text-slate-500">
                                <p>
                                    <span class="font-medium text-slate-700">{{ reply.user?.name }}</span>
                                    <span class="ml-1 rounded bg-slate-100 px-2 py-0.5 capitalize">{{ replyRole(reply) }}</span>
                                    <span v-if="reply.is_internal" class="ml-1 rounded bg-amber-100 px-2 py-0.5 text-amber-700">Internal</span>
                                </p>
                                <p>{{ new Date(reply.created_at).toLocaleString() }}</p>
                            </div>
                            <p class="whitespace-pre-line text-sm text-slate-700">{{ reply.body }}</p>
                        </div>
                        <p v-if="!visibleReplies.length" class="text-sm text-slate-500">No replies yet.</p>
                    </div>

                    <form @submit.prevent="sendReply" class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                        <label class="block text-sm font-medium text-slate-700">Reply</label>
                        <textarea v-model="replyForm.body" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" placeholder="Write your response..."></textarea>
                        <InputError :message="replyForm.errors.body" class="mt-1" />
                        <label v-if="isStaff" class="flex items-center gap-2 text-sm text-slate-600">
                            <input v-model="replyForm.is_internal" type="checkbox" class="rounded border-slate-300 text-amber-600" />
                            Internal note (hidden from customers)
                        </label>
                        <button type="submit" :disabled="replyForm.processing" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-60">
                            {{ replyForm.processing ? 'Sending...' : 'Send Reply' }}
                        </button>
                    </form>
                </article>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Requested By</h3>
                    <p class="text-sm font-medium text-slate-800">{{ ticket.requester_name }}</p>
                    <p class="text-sm text-slate-500">{{ ticket.requester_email ?? 'No email provided' }}</p>
                    <span v-if="!ticket.user" class="mt-2 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">Guest</span>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Ticket Controls</h3>
                    <form @submit.prevent="updateStatus" class="space-y-2">
                        <label class="text-xs font-medium uppercase text-slate-500">Status</label>
                        <select v-model="statusForm.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="open">Open</option>
                            <option value="pending">Pending</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                        <button class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Update Status</button>
                    </form>

                    <form v-if="isStaff" @submit.prevent="updateAssignment" class="mt-4 space-y-2">
                        <label class="text-xs font-medium uppercase text-slate-500">Assign to</label>
                        <select v-model="assignForm.assigned_to" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Unassigned</option>
                            <option v-for="agent in agents" :key="agent.id" :value="agent.id">{{ agent.name }}</option>
                        </select>
                        <button class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Save Assignee</button>
                    </form>
                </section>

                <section v-if="canLinkCustomer || ticket.customers.length" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Linked Customers</h3>
                    <div v-if="ticket.customers.length" class="space-y-2">
                        <div
                            v-for="customer in ticket.customers"
                            :key="customer.id"
                            class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm"
                        >
                            <div>
                                <p class="font-medium text-slate-800">{{ customer.name }}</p>
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase" :class="customer.type === 'company' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700'">
                                    {{ customer.type }}
                                </span>
                            </div>
                            <button v-if="canLinkCustomer" @click="unlinkCustomer(customer.id)" class="text-xs font-medium text-red-600 hover:text-red-700">
                                Unlink
                            </button>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-500">No customer linked yet.</p>

                    <form v-if="canLinkCustomer" @submit.prevent="linkCustomer" class="mt-3 flex gap-2">
                        <select v-model="linkCustomerForm.customer_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="" disabled>Select a customer</option>
                            <option v-for="customer in linkableCustomers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                        </select>
                        <button :disabled="!linkCustomerForm.customer_id || linkCustomerForm.processing" class="shrink-0 rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">
                            Link
                        </button>
                    </form>
                </section>

                <section v-if="isStaff" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Edit Ticket</h3>
                    <form @submit.prevent="updateTicket" class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs uppercase text-slate-500">Subject</label>
                            <input v-model="updateForm.subject" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs uppercase text-slate-500">Category</label>
                            <select v-model="updateForm.category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Uncategorized</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs uppercase text-slate-500">System / Application</label>
                            <select v-model="updateForm.application_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">None</option>
                                <option v-for="application in applications" :key="application.id" :value="application.id">{{ application.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs uppercase text-slate-500">Priority</label>
                            <select v-model="updateForm.priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option v-for="priority in priorities" :key="priority.slug" :value="priority.slug">{{ priority.name }}</option>
                            </select>
                            <p class="mt-1 text-xs text-slate-500">
                                Resolution target: {{ priorities.find((item) => item.slug === updateForm.priority)?.time_to_resolve ?? '—' }}h
                            </p>
                        </div>
                        <button class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Save Ticket</button>
                    </form>

                    <button v-if="isAdmin" @click="removeTicket" class="mt-4 w-full rounded-lg bg-rose-600 px-3 py-2 text-sm font-medium text-white hover:bg-rose-700">Delete Ticket</button>
                </section>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
