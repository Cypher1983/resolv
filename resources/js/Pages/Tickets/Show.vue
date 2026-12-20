<script setup>
import { attachmentErrorMessage } from '@/composables/attachmentErrors';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import AppBadge from '@/Components/ui/AppBadge.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import ConfirmDialog from '@/Components/ui/ConfirmDialog.vue';
import { statusTone } from '@/composables/ticketTones';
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
const showDeleteConfirm = ref(false);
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

const isIntegrationEvent = (reply) => reply.source === 'integration';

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
    deleteForm.delete(route('tickets.destroy', props.ticket.id), {
        onFinish: () => (showDeleteConfirm.value = false),
    });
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
</script>

<template>
    <Head :title="ticket.reference_id" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <div class="min-w-0">
                    <h2 class="flex items-center gap-2 text-xl font-semibold text-ink">
                        {{ ticket.reference_id }}
                        <span v-if="ticket.source === 'watchtowerx'" class="rounded-full bg-info/10 px-2 py-0.5 text-xs font-medium text-info">From WatchTowerX</span>
                    </h2>
                    <p class="text-sm text-muted">{{ ticket.subject }}</p>
                </div>
                <Link :href="route('tickets.index')" class="hidden text-sm font-medium text-accent-ink hover:text-accent-strong sm:inline">Back to tickets</Link>
            </div>
        </template>

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="min-w-0 space-y-6 xl:col-span-2">
                <div
                    v-if="isStaff && ['breached', 'at_risk', 'paused'].includes(sla?.state)"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-3 text-sm"
                    :class="{
                        'border-danger/30 bg-danger/10 text-danger': sla.state === 'breached',
                        'border-warn/30 bg-warn/10 text-warn': sla.state === 'at_risk',
                        'border-info/30 bg-info/10 text-info': sla.state === 'paused',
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

                <article class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        <AppBadge :tone="statusTone(ticket.status)" dot class="capitalize">{{ ticket.status }}</AppBadge>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :style="{ backgroundColor: `${ticket.priority_setting?.color || '#CBD5E1'}20`, color: ticket.priority_setting?.color || 'var(--body)' }">
                            {{ ticket.priority_setting?.name || ticket.priority }}
                        </span>
                        <AppBadge v-if="ticket.effective_sla_hours" tone="violet">SLA {{ ticket.effective_sla_hours }}h</AppBadge>
                        <SlaBadge v-if="isStaff" :sla="sla" />
                        <span class="rounded-full bg-raised px-2.5 py-1 text-xs text-body">{{ ticket.category?.name || 'Uncategorized' }}</span>
                        <span v-if="ticket.application?.name" class="rounded-full bg-accent-soft px-2.5 py-1 text-xs text-accent-ink">{{ ticket.application.name }}</span>
                        <span
                            v-if="isStaff && systemStatusLabel"
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="{
                                'bg-danger/10 text-danger': systemStatus.state === 'down',
                                'bg-ok/10 text-ok': systemStatus.state === 'up',
                                'bg-warn/10 text-warn': systemStatus.state === 'maintenance',
                            }"
                            title="Live status from WatchTowerX"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ systemStatusLabel }}
                        </span>
                        <span v-if="ticket.team?.name" class="rounded-full bg-violet/10 px-2.5 py-1 text-xs text-violet">{{ ticket.team.name }}</span>
                    </div>
                    <p class="whitespace-pre-line break-words text-sm leading-6 text-body">{{ ticket.description }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <span v-for="tag in ticket.tags" :key="tag.id" class="rounded-full px-2.5 py-1 text-xs" :style="{ backgroundColor: `${tag.color}20`, color: 'var(--body)' }">
                            {{ tag.name }}
                        </span>
                    </div>

                    <div v-if="ticket.attachments?.length" class="mt-5 border-t border-line pt-4">
                        <h3 class="mb-2 text-sm font-semibold text-ink">Attachments</h3>
                        <div class="space-y-2">
                            <a
                                v-for="attachment in ticket.attachments"
                                :key="attachment.id"
                                :href="route('tickets.attachments.download', [ticket.id, attachment.id])"
                                class="flex items-center justify-between rounded-lg border border-line px-3 py-2 text-sm text-accent-ink hover:bg-raised"
                            >
                                <span class="truncate pr-3">{{ attachment.original_name }}</span>
                                <span class="shrink-0 text-xs text-muted">{{ formatFileSize(attachment.size) }}</span>
                            </a>
                        </div>
                    </div>
                </article>

                <article class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <h3 class="mb-4 text-sm font-semibold text-ink">Conversation</h3>
                    <div class="space-y-4">
                        <div
                            v-for="reply in visibleReplies"
                            :key="reply.id"
                            class="rounded-lg border p-4"
                            :class="isIntegrationEvent(reply) ? 'border-info/30 bg-info/10' : 'border-line'"
                        >
                            <div class="mb-2 flex items-center justify-between text-xs text-muted">
                                <p>
                                    <span class="font-medium text-body">{{ reply.author_name }}</span>
                                    <AppBadge class="ml-1 capitalize">{{ replyRole(reply) }}</AppBadge>
                                    <AppBadge v-if="reply.is_internal" tone="warn" class="ml-1">Internal</AppBadge>
                                </p>
                                <p>{{ new Date(reply.created_at).toLocaleString() }}</p>
                            </div>
                            <p class="whitespace-pre-line break-words text-sm text-body">{{ reply.body }}</p>
                            <div v-if="reply.attachments?.length" class="mt-3 space-y-2">
                                <a
                                    v-for="attachment in reply.attachments"
                                    :key="attachment.id"
                                    :href="route('tickets.attachments.download', [ticket.id, attachment.id])"
                                    class="flex items-center justify-between rounded-lg border border-line px-3 py-2 text-sm text-accent-ink hover:bg-raised"
                                >
                                    <span class="truncate pr-3">{{ attachment.original_name }}</span>
                                    <span class="shrink-0 text-xs text-muted">{{ formatFileSize(attachment.size) }}</span>
                                </a>
                            </div>
                        </div>
                        <p v-if="!visibleReplies.length" class="text-sm text-muted">No replies yet.</p>
                    </div>

                    <form @submit.prevent="sendReply" class="mt-5 space-y-3 border-t border-line pt-4">
                        <label class="block text-sm font-medium text-body">Reply</label>
                        <textarea v-model="replyForm.body" rows="4" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" placeholder="Write your response..."></textarea>
                        <InputError :message="replyForm.errors.body" class="mt-1" />
                        <div>
                            <label for="reply_attachments" class="mb-1.5 block text-sm font-medium text-body">Attachments</label>
                            <input
                                id="reply_attachments"
                                type="file"
                                multiple
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.webp"
                                class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden"
                                @change="handleReplyAttachmentsChange"
                            />
                            <p class="mt-1 text-xs text-muted">Attach up to 5 files, 10MB each.</p>
                            <ul v-if="replyForm.attachments.length" class="mt-2 list-inside list-disc text-xs text-body">
                                <li v-for="file in replyForm.attachments" :key="`${file.name}-${file.size}`">{{ file.name }}</li>
                            </ul>
                            <InputError :message="attachmentErrorMessage(replyForm.errors)" class="mt-1.5" />
                        </div>
                        <label v-if="isStaff" class="flex items-center gap-2 text-sm text-body">
                            <input v-model="replyForm.is_internal" type="checkbox" class="rounded-sm border-line-strong text-warn" />
                            Internal note (hidden from customers)
                        </label>
                        <AppButton type="submit" :loading="replyForm.processing">
                            {{ replyForm.processing ? 'Sending...' : 'Send Reply' }}
                        </AppButton>
                    </form>
                </article>

                <article v-if="isStaff" class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <h3 class="mb-4 text-sm font-semibold text-ink">Activity</h3>
                    <ol v-if="activity.length" class="space-y-3 border-l border-line pl-4">
                        <li v-for="entry in activity" :key="entry.id" class="relative">
                            <span class="absolute left-[-21px] top-1.5 h-2 w-2 rounded-full" :class="entry.event === 'escalated' ? 'bg-warn' : 'bg-muted'"></span>
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 text-sm">
                                <p class="text-body">
                                    <span class="font-medium text-ink">{{ entry.causer || 'System' }}</span>
                                    {{ activityTitle(entry) }}
                                </p>
                                <p class="text-xs text-muted">{{ new Date(entry.created_at).toLocaleString() }}</p>
                            </div>
                            <ul v-if="entry.changes.length" class="mt-1 space-y-0.5 text-xs text-body">
                                <li v-for="change in entry.changes" :key="change.field">
                                    <span class="font-medium">{{ change.field }}:</span>
                                    <span class="text-muted line-through">{{ change.old ?? 'None' }}</span>
                                    &rarr;
                                    <span class="text-ink">{{ change.new ?? 'None' }}</span>
                                </li>
                            </ul>
                            <p v-if="entry.added?.length" class="mt-1 text-xs text-body">
                                <span class="font-medium">Added:</span> {{ entry.added.join(', ') }}
                            </p>
                            <p v-if="entry.removed?.length" class="mt-1 text-xs text-body">
                                <span class="font-medium">Removed:</span> {{ entry.removed.join(', ') }}
                            </p>
                            <div v-if="entry.routing" class="mt-1 space-y-0.5 text-xs text-body">
                                <p>
                                    <span class="font-medium">Team:</span> {{ entry.routing.team }}
                                    <template v-if="entry.routing.assignee">
                                        &middot; <span class="font-medium">Assignee:</span> {{ entry.routing.assignee }}
                                    </template>
                                </p>
                                <p class="text-muted">{{ entry.routing.reason }}</p>
                            </div>
                            <p v-if="entry.automation" class="mt-1 text-xs text-muted">{{ entry.automation }}</p>
                            <div v-if="entry.escalation" class="mt-1 space-y-0.5 text-xs text-body">
                                <p>{{ ESCALATION_REASONS[entry.escalation.reason] ?? 'The ticket needs attention.' }}</p>
                                <p class="text-muted">
                                    <span class="font-medium">Told:</span>
                                    {{ entry.escalation.recipients?.length ? entry.escalation.recipients.join(', ') : 'Nobody (no team leads or admins)' }}
                                </p>
                            </div>
                        </li>
                    </ol>
                    <p v-else class="text-sm text-muted">No activity recorded yet.</p>
                </article>
            </section>

            <aside class="min-w-0 space-y-5">
                <section class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-ink">Ticket Information</h3>
                        <button v-if="isStaff" @click="showEditModal = true" class="text-xs font-medium text-accent-ink hover:text-accent-strong">
                            Edit
                        </button>
                    </div>
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs uppercase text-muted">Requested By</dt>
                            <dd class="mt-0.5 text-body">
                                {{ ticket.requester_name }}
                                <AppBadge v-if="!ticket.user" tone="warn" class="ml-1">Guest</AppBadge>
                                <br />
                                <span class="text-muted">{{ ticket.requester_email ?? 'No email provided' }}</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-muted">Subject</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ ticket.subject }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-muted">Category</dt>
                            <dd class="mt-0.5 text-body">{{ ticket.category?.name || 'Uncategorized' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-muted">System / Application</dt>
                            <dd class="mt-0.5 text-body">{{ ticket.application?.name || 'None' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-muted">Priority</dt>
                            <dd class="mt-0.5 text-body">{{ ticket.priority_setting?.name || ticket.priority }}</dd>
                        </div>
                    </dl>

                    <AppButton v-if="isAdmin" variant="danger" class="mt-4 w-full" @click="showDeleteConfirm = true">Delete Ticket</AppButton>
                </section>

                <section class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <h3 class="mb-3 text-sm font-semibold text-ink">Ticket Controls</h3>
                    <form @submit.prevent="updateStatus" class="space-y-2">
                        <label class="text-xs font-medium uppercase text-muted">Status</label>
                        <select v-model="statusForm.status" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                            <option value="open">Open</option>
                            <option value="pending">Pending</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                        <AppButton type="submit" class="w-full" :loading="statusForm.processing">Update Status</AppButton>
                    </form>

                    <form v-if="isStaff" @submit.prevent="updateAssignment" class="mt-4 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-medium uppercase text-muted">Assign to</label>
                            <button
                                v-if="ticket.assigned_to !== user?.id"
                                type="button"
                                @click="assignToMe"
                                :disabled="assignForm.processing"
                                class="text-xs font-medium text-accent-ink hover:text-accent-ink disabled:opacity-50"
                            >
                                Assign to me
                            </button>
                        </div>
                        <select v-model="assignForm.assigned_to" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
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
                        <AppButton type="submit" variant="secondary" class="w-full" :loading="assignForm.processing">Save Assignee</AppButton>
                    </form>
                </section>

                <section v-if="isStaff && ticket.csat_submitted_at" class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <h3 class="mb-3 text-sm font-semibold text-ink">Customer Feedback</h3>
                    <div class="flex items-center gap-1">
                        <svg
                            v-for="star in 5"
                            :key="star"
                            class="h-5 w-5"
                            :class="star <= ticket.csat_rating ? 'text-warn' : 'text-line-strong'"
                            fill="currentColor"
                            viewBox="0 0 20 20"
                        >
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.951.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 00-.363 1.118l1.286 3.957c.3.922-.755 1.688-1.538 1.118l-3.367-2.445a1 1 0 00-1.176 0l-3.367 2.445c-.783.57-1.838-.196-1.538-1.118l1.286-3.957a1 1 0 00-.363-1.118L2.062 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z" />
                        </svg>
                        <span class="ml-1 text-sm font-medium text-body">{{ ticket.csat_rating }}/5</span>
                    </div>
                    <p v-if="ticket.csat_comment" class="mt-2 text-sm text-body">{{ ticket.csat_comment }}</p>
                </section>

                <section v-if="canLinkCustomer || ticket.customer" class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <h3 class="mb-3 text-sm font-semibold text-ink">Customer</h3>
                    <div v-if="ticket.customer" class="space-y-2">
                        <div class="flex items-center justify-between rounded-lg border border-line px-3 py-2 text-sm">
                            <div>
                                <p class="font-medium text-ink">{{ ticket.customer.name }}</p>
                                <span class="rounded-sm px-1.5 py-0.5 text-[10px] font-semibold uppercase" :class="ticket.customer.type === 'company' ? 'bg-violet/10 text-violet' : 'bg-info/10 text-info'">
                                    {{ ticket.customer.type }}
                                </span>
                            </div>
                            <button v-if="canLinkCustomer" @click="unlinkCustomer" class="text-xs font-medium text-danger hover:text-danger">
                                Unlink
                            </button>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted">No customer linked yet.</p>

                    <form v-if="canLinkCustomer" @submit.prevent="linkCustomer" class="mt-3 flex gap-2">
                        <select v-model="linkCustomerForm.customer_id" @change="handleCustomerSelect" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                            <option :value="CREATE_CUSTOMER_OPTION">+ Create Customer</option>
                            <option value="" disabled>Select a customer</option>
                            <option v-for="customer in linkableCustomers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                        </select>
                        <AppButton type="submit" class="shrink-0" :disabled="!linkCustomerForm.customer_id" :loading="linkCustomerForm.processing">
                            {{ ticket.customer ? 'Change' : 'Link' }}
                        </AppButton>
                    </form>
                </section>
            </aside>
        </div>

        <ConfirmDialog
            :show="showDeleteConfirm"
            title="Delete this ticket?"
            message="The ticket and its conversation will be deleted permanently."
            confirm-label="Delete ticket"
            :loading="deleteForm.processing"
            @cancel="showDeleteConfirm = false"
            @confirm="removeTicket"
        />

        <TicketFormModal
            :show="showEditModal"
            :ticket="ticket"
            :categories="categories"
            :applications="applications"
            :priorities="priorities"
            :tags="tags"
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
