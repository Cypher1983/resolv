<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import TicketFormModal from '@/Components/TicketFormModal.vue';
import CustomerFormModal from '@/Components/CustomerFormModal.vue';
import SlaBadge from '@/Components/SlaBadge.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    ticket: { type: Object, required: true },
    categories: { type: Array, required: true },
    applications: { type: Array, required: true },
    agents: { type: Array, required: true },
    tags: { type: Array, required: true },
    priorities: { type: Array, required: true },
    canLinkCustomer: { type: Boolean, default: false },
    customers: { type: Array, default: () => [] },
    requesterLinkedCustomer: { type: Object, default: null },
    activity: { type: Array, default: () => [] },
    sla: { type: Object, default: null },
    systemStatus: { type: Object, default: null },
});

// Live state of the ticket's system from WatchTowerX; hidden when unknown or unavailable.
const systemStatusLabel = computed(() => {
    const status = props.systemStatus;

    if (status?.state === 'up') return 'Up';
    if (status?.state === 'maintenance') return 'In maintenance';
    if (status?.state !== 'down') return null;
    if (!status.down_since) return 'Down';

    const minutes = Math.max(1, Math.round((Date.now() - new Date(status.down_since).getTime()) / 60000));
    if (minutes < 60) return `Down for ${minutes} min`;

    const hours = Math.floor(minutes / 60);
    if (hours < 48) return `Down for ${hours} h ${minutes % 60} min`;

    return `Down for ${Math.floor(hours / 24)} days`;
});

const activityTitle = (entry) => {
    if (entry.event === 'created') return 'created the ticket';
    if (entry.event === 'deleted') return 'deleted the ticket';
    if (entry.event === 'restored') return 'restored the ticket';
    if (entry.event === 'tags_updated') return 'updated tags';
    if (entry.event === 'routed') return entry.routing?.assignee ? 'auto-assigned the ticket' : 'routed the ticket to a team queue';
    if (entry.event === 'escalated') return 'escalated the ticket';
    if (entry.automation) return 'automatically updated the ticket';
    return 'updated the ticket';
};

const ESCALATION_REASONS = {
    sla_breached: 'The ticket breached its SLA.',
    reminder_ignored: 'No reply from support after the agent reminder.',
    unassigned: 'Nobody picked the ticket up.',
};

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isStaff = computed(() => ['admin', 'agent'].includes(user.value?.role));
const isAdmin = computed(() => user.value?.role === 'admin');

const statusForm = useForm({ status: props.ticket.status });
const assignForm = useForm({ assigned_to: props.ticket.assigned_to ?? '' });
const replyForm = useForm({ body: '', is_internal: false, attachments: [] });
const linkCustomerForm = useForm({ customer_id: '' });
const deleteForm = useForm({});

const showEditModal = ref(false);
const showCreateCustomerModal = ref(false);

const CREATE_CUSTOMER_OPTION = '__create_customer__';

const handleCustomerSelect = () => {
    if (linkCustomerForm.customer_id === CREATE_CUSTOMER_OPTION) {
        linkCustomerForm.customer_id = '';
        showCreateCustomerModal.value = true;
    }
};

const linkableCustomers = computed(() => {
    return props.customers.filter((c) => c.id !== props.ticket.customer?.id);
});

const visibleReplies = computed(() => {
    if (isStaff.value) return props.ticket.replies;
    return props.ticket.replies.filter((reply) => !reply.is_internal);
});

// Guests cannot post internal notes, so an internal entry without a user is an integration event.
const isIntegrationEvent = (reply) => !reply.user_id && reply.is_internal;

const replyRole = (reply) => (isIntegrationEvent(reply) ? 'integration' : reply.user?.roles?.[0]?.name || 'customer');

const formatFileSize = (size = 0) => {
    if (size < 1024) return `${size} B`;
    if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} KB`;
    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
};

const updateStatus = () => statusForm.patch(route('tickets.status', props.ticket.id));
const updateAssignment = () => assignForm.patch(route('tickets.assign', props.ticket.id));

// Ticket's own team first, then everyone else; each option shows current workload.
const assigneeGroups = computed(() => {
    const teamId = props.ticket.team_id;
    const inTeam = props.agents.filter((agent) => teamId && agent.team_ids?.includes(teamId));
    const others = props.agents.filter((agent) => !inTeam.includes(agent));

    return [
        { label: props.ticket.team?.name ? `${props.ticket.team.name} team` : null, agents: inTeam },
        { label: inTeam.length ? 'Other staff' : null, agents: others },
    ].filter((group) => group.agents.length);
});

const assigneeLabel = (agent) => {
    const load = `${agent.open_tickets_count ?? 0} open`;

    return `${agent.name} · ${load}${agent.is_available === false ? ' · away' : ''}`;
};

const assignToMe = () => {
    assignForm.assigned_to = user.value.id;
    updateAssignment();
};
const handleReplyAttachmentsChange = (event) => {
    replyForm.attachments = Array.from(event.target.files ?? []);
};
const sendReply = () => {
    replyForm.post(route('tickets.replies.store', props.ticket.id), {
        forceFormData: true,
        onSuccess: () => {
            replyForm.reset('body', 'is_internal', 'attachments');
        },
    });
};
const removeTicket = () => {
    if (confirm('Delete this ticket permanently?')) {
        deleteForm.delete(route('tickets.destroy', props.ticket.id));
    }
};

const linkCustomer = () => {
    linkCustomerForm.post(route('tickets.customer.link', props.ticket.id), {
        preserveScroll: true,
        onSuccess: () => linkCustomerForm.reset(),
    });
};

watch(
    () => page.props.flash?.confirm,
    (confirm) => {
        if (!confirm) return;

        if (window.confirm(confirm.message)) {
            router.post(confirm.resubmit.url, confirm.resubmit.data, { preserveScroll: true });
        }
    },
);

const unlinkCustomer = () => {
    router.delete(route('tickets.customer.unlink', props.ticket.id), { preserveScroll: true });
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
                    <h2 class="flex items-center gap-2 text-xl font-semibold text-slate-800">
                        {{ ticket.reference_id }}
                        <span v-if="ticket.source === 'watchtowerx'" class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-700">From WatchTowerX</span>
                    </h2>
                    <p class="text-sm text-slate-500">{{ ticket.subject }}</p>
                </div>
                <Link :href="route('tickets.index')" class="text-sm font-medium text-blue-700 hover:text-blue-800">Back to tickets</Link>
            </div>
        </template>

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-6 xl:col-span-2">
                <div
                    v-if="isStaff && ['breached', 'at_risk', 'paused'].includes(sla?.state)"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-3 text-sm"
                    :class="{
                        'border-rose-200 bg-rose-50 text-rose-800': sla.state === 'breached',
                        'border-amber-200 bg-amber-50 text-amber-800': sla.state === 'at_risk',
                        'border-sky-200 bg-sky-50 text-sky-800': sla.state === 'paused',
                    }"
                    role="status"
                >
                    <p>
                        <span v-if="sla.state === 'breached'" class="font-semibold">This ticket is past its SLA deadline.</span>
                        <span v-else-if="sla.state === 'at_risk'" class="font-semibold">This ticket is close to its SLA deadline.</span>
                        <span v-else class="font-semibold">SLA clock paused while waiting on the customer.</span>
                        <span class="ml-1">Due {{ new Date(sla.due_at).toLocaleString() }}, counting business hours only.</span>
                    </p>
                    <SlaBadge :sla="sla" size="full" />
                </div>

                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center gap-2">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium capitalize" :class="statusTone(ticket.status)">{{ ticket.status }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :style="{ backgroundColor: `${ticket.priority_setting?.color || '#CBD5E1'}20`, color: ticket.priority_setting?.color || '#334155' }">
                            {{ ticket.priority_setting?.name || ticket.priority }}
                        </span>
                        <span v-if="ticket.effective_sla_hours" class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-medium text-violet-700">
                            SLA {{ ticket.effective_sla_hours }}h
                        </span>
                        <SlaBadge v-if="isStaff" :sla="sla" />
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ ticket.category?.name || 'Uncategorized' }}</span>
                        <span v-if="ticket.application?.name" class="rounded-full bg-cyan-100 px-2.5 py-1 text-xs text-cyan-700">{{ ticket.application.name }}</span>
                        <span
                            v-if="isStaff && systemStatusLabel"
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="{
                                'bg-rose-100 text-rose-700': systemStatus.state === 'down',
                                'bg-emerald-100 text-emerald-700': systemStatus.state === 'up',
                                'bg-amber-100 text-amber-700': systemStatus.state === 'maintenance',
                            }"
                            title="Live status from WatchTowerX"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ systemStatusLabel }}
                        </span>
                        <span v-if="ticket.team?.name" class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs text-indigo-700">{{ ticket.team.name }}</span>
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
                        <div
                            v-for="reply in visibleReplies"
                            :key="reply.id"
                            class="rounded-lg border p-4"
                            :class="isIntegrationEvent(reply) ? 'border-sky-200 bg-sky-50' : 'border-slate-200'"
                        >
                            <div class="mb-2 flex items-center justify-between text-xs text-slate-500">
                                <p>
                                    <span class="font-medium text-slate-700">{{ reply.author_name }}</span>
                                    <span class="ml-1 rounded bg-slate-100 px-2 py-0.5 capitalize">{{ replyRole(reply) }}</span>
                                    <span v-if="reply.is_internal" class="ml-1 rounded bg-amber-100 px-2 py-0.5 text-amber-700">Internal</span>
                                </p>
                                <p>{{ new Date(reply.created_at).toLocaleString() }}</p>
                            </div>
                            <p class="whitespace-pre-line text-sm text-slate-700">{{ reply.body }}</p>
                            <div v-if="reply.attachments?.length" class="mt-3 space-y-2">
                                <a
                                    v-for="attachment in reply.attachments"
                                    :key="attachment.id"
                                    :href="route('tickets.attachments.download', [ticket.id, attachment.id])"
                                    class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm text-blue-700 hover:bg-slate-50"
                                >
                                    <span class="truncate pr-3">{{ attachment.original_name }}</span>
                                    <span class="shrink-0 text-xs text-slate-500">{{ formatFileSize(attachment.size) }}</span>
                                </a>
                            </div>
                        </div>
                        <p v-if="!visibleReplies.length" class="text-sm text-slate-500">No replies yet.</p>
                    </div>

                    <form @submit.prevent="sendReply" class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                        <label class="block text-sm font-medium text-slate-700">Reply</label>
                        <textarea v-model="replyForm.body" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" placeholder="Write your response..."></textarea>
                        <InputError :message="replyForm.errors.body" class="mt-1" />
                        <div>
                            <label for="reply_attachments" class="mb-1.5 block text-sm font-medium text-slate-700">Attachments</label>
                            <input
                                id="reply_attachments"
                                type="file"
                                multiple
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.webp"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                                @change="handleReplyAttachmentsChange"
                            />
                            <p class="mt-1 text-xs text-slate-500">Attach up to 5 files, 10MB each.</p>
                            <ul v-if="replyForm.attachments.length" class="mt-2 list-inside list-disc text-xs text-slate-600">
                                <li v-for="file in replyForm.attachments" :key="`${file.name}-${file.size}`">{{ file.name }}</li>
                            </ul>
                            <InputError :message="replyForm.errors.attachments || replyForm.errors['attachments.0']" class="mt-1.5" />
                        </div>
                        <label v-if="isStaff" class="flex items-center gap-2 text-sm text-slate-600">
                            <input v-model="replyForm.is_internal" type="checkbox" class="rounded border-slate-300 text-amber-600" />
                            Internal note (hidden from customers)
                        </label>
                        <button type="submit" :disabled="replyForm.processing" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-60">
                            {{ replyForm.processing ? 'Sending...' : 'Send Reply' }}
                        </button>
                    </form>
                </article>

                <article v-if="isStaff" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-semibold text-slate-800">Activity</h3>
                    <ol v-if="activity.length" class="space-y-3 border-l border-slate-200 pl-4">
                        <li v-for="entry in activity" :key="entry.id" class="relative">
                            <span class="absolute -left-[21px] top-1.5 h-2 w-2 rounded-full" :class="entry.event === 'escalated' ? 'bg-amber-500' : 'bg-slate-400'"></span>
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 text-sm">
                                <p class="text-slate-700">
                                    <span class="font-medium text-slate-800">{{ entry.causer || 'System' }}</span>
                                    {{ activityTitle(entry) }}
                                </p>
                                <p class="text-xs text-slate-500">{{ new Date(entry.created_at).toLocaleString() }}</p>
                            </div>
                            <ul v-if="entry.changes.length" class="mt-1 space-y-0.5 text-xs text-slate-600">
                                <li v-for="change in entry.changes" :key="change.field">
                                    <span class="font-medium">{{ change.field }}:</span>
                                    <span class="text-slate-500 line-through">{{ change.old ?? 'None' }}</span>
                                    &rarr;
                                    <span class="text-slate-800">{{ change.new ?? 'None' }}</span>
                                </li>
                            </ul>
                            <p v-if="entry.added?.length" class="mt-1 text-xs text-slate-600">
                                <span class="font-medium">Added:</span> {{ entry.added.join(', ') }}
                            </p>
                            <p v-if="entry.removed?.length" class="mt-1 text-xs text-slate-600">
                                <span class="font-medium">Removed:</span> {{ entry.removed.join(', ') }}
                            </p>
                            <div v-if="entry.routing" class="mt-1 space-y-0.5 text-xs text-slate-600">
                                <p>
                                    <span class="font-medium">Team:</span> {{ entry.routing.team }}
                                    <template v-if="entry.routing.assignee">
                                        &middot; <span class="font-medium">Assignee:</span> {{ entry.routing.assignee }}
                                    </template>
                                </p>
                                <p class="text-slate-500">{{ entry.routing.reason }}</p>
                            </div>
                            <p v-if="entry.automation" class="mt-1 text-xs text-slate-500">{{ entry.automation }}</p>
                            <div v-if="entry.escalation" class="mt-1 space-y-0.5 text-xs text-slate-600">
                                <p>{{ ESCALATION_REASONS[entry.escalation.reason] ?? 'The ticket needs attention.' }}</p>
                                <p class="text-slate-500">
                                    <span class="font-medium">Told:</span>
                                    {{ entry.escalation.recipients?.length ? entry.escalation.recipients.join(', ') : 'Nobody (no team leads or admins)' }}
                                </p>
                            </div>
                        </li>
                    </ol>
                    <p v-else class="text-sm text-slate-500">No activity recorded yet.</p>
                </article>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-800">Ticket Information</h3>
                        <button v-if="isStaff" @click="showEditModal = true" class="text-xs font-medium text-blue-700 hover:text-blue-800">
                            Edit
                        </button>
                    </div>
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs uppercase text-slate-500">Requested By</dt>
                            <dd class="mt-0.5 text-slate-700">
                                {{ ticket.requester_name }}
                                <span v-if="!ticket.user" class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">Guest</span>
                                <br />
                                <span class="text-slate-500">{{ ticket.requester_email ?? 'No email provided' }}</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-slate-500">Subject</dt>
                            <dd class="mt-0.5 font-medium text-slate-800">{{ ticket.subject }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-slate-500">Category</dt>
                            <dd class="mt-0.5 text-slate-700">{{ ticket.category?.name || 'Uncategorized' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-slate-500">System / Application</dt>
                            <dd class="mt-0.5 text-slate-700">{{ ticket.application?.name || 'None' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-slate-500">Priority</dt>
                            <dd class="mt-0.5 text-slate-700">{{ ticket.priority_setting?.name || ticket.priority }}</dd>
                        </div>
                    </dl>

                    <button v-if="isAdmin" @click="removeTicket" class="mt-4 w-full rounded-lg bg-rose-600 px-3 py-2 text-sm font-medium text-white hover:bg-rose-700">
                        Delete Ticket
                    </button>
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
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-medium uppercase text-slate-500">Assign to</label>
                            <button
                                v-if="ticket.assigned_to !== user?.id"
                                type="button"
                                @click="assignToMe"
                                :disabled="assignForm.processing"
                                class="text-xs font-medium text-blue-600 hover:text-blue-700 disabled:opacity-50"
                            >
                                Assign to me
                            </button>
                        </div>
                        <select v-model="assignForm.assigned_to" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Unassigned</option>
                            <template v-for="group in assigneeGroups" :key="group.label ?? 'all'">
                                <optgroup v-if="group.label" :label="group.label">
                                    <option v-for="agent in group.agents" :key="agent.id" :value="agent.id">{{ assigneeLabel(agent) }}</option>
                                </optgroup>
                                <template v-else>
                                    <option v-for="agent in group.agents" :key="agent.id" :value="agent.id">{{ assigneeLabel(agent) }}</option>
                                </template>
                            </template>
                        </select>
                        <button class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Save Assignee</button>
                    </form>
                </section>

                <section v-if="isStaff && ticket.csat_submitted_at" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Customer Feedback</h3>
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
                        <span class="ml-1 text-sm font-medium text-slate-700">{{ ticket.csat_rating }}/5</span>
                    </div>
                    <p v-if="ticket.csat_comment" class="mt-2 text-sm text-slate-600">{{ ticket.csat_comment }}</p>
                </section>

                <section v-if="canLinkCustomer || ticket.customer" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Customer</h3>
                    <div v-if="ticket.customer" class="space-y-2">
                        <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            <div>
                                <p class="font-medium text-slate-800">{{ ticket.customer.name }}</p>
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase" :class="ticket.customer.type === 'company' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700'">
                                    {{ ticket.customer.type }}
                                </span>
                            </div>
                            <button v-if="canLinkCustomer" @click="unlinkCustomer" class="text-xs font-medium text-red-600 hover:text-red-700">
                                Unlink
                            </button>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-500">No customer linked yet.</p>

                    <form v-if="canLinkCustomer" @submit.prevent="linkCustomer" class="mt-3 flex gap-2">
                        <select v-model="linkCustomerForm.customer_id" @change="handleCustomerSelect" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option :value="CREATE_CUSTOMER_OPTION">+ Create Customer</option>
                            <option value="" disabled>Select a customer</option>
                            <option v-for="customer in linkableCustomers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                        </select>
                        <button :disabled="!linkCustomerForm.customer_id || linkCustomerForm.processing" class="shrink-0 rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">
                            {{ ticket.customer ? 'Change' : 'Link' }}
                        </button>
                    </form>
                </section>
            </aside>
        </div>

        <TicketFormModal
            :show="showEditModal"
            :ticket="ticket"
            :categories="categories"
            :applications="applications"
            :priorities="priorities"
            @close="showEditModal = false"
        />

        <CustomerFormModal
            :show="showCreateCustomerModal"
            :customer="null"
            :priorities="priorities"
            :applications="applications"
            :ticket-id="ticket.id"
            :requester-name="ticket.requester_name"
            :requester-email="ticket.requester_email"
            :linked-customer="requesterLinkedCustomer"
            @close="showCreateCustomerModal = false"
        />
    </AuthenticatedLayout>
</template>
