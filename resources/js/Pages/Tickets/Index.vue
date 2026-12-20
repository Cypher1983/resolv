<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SlaBadge from '@/Components/SlaBadge.vue';
import AppBadge from '@/Components/ui/AppBadge.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import { statusTone, priorityStyle } from '@/composables/ticketTones';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { reactive, computed, ref } from 'vue';

const props = defineProps({
    tickets: { type: Object, required: true },
    counts: { type: Object, required: true },
    categories: { type: Array, required: true },
    applications: { type: Array, required: true },
    agents: { type: Array, required: true },
    customers: { type: Array, default: () => [] },
    teams: { type: Array, default: () => [] },
    queueCounts: { type: Object, default: () => ({}) },
    priorities: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isStaff = computed(() => ['admin', 'agent'].includes(user.value?.role));

const filterForm = reactive({
    status: props.filters.status ?? 'all',
    priority: props.filters.priority ?? '',
    category_id: props.filters.category_id ?? '',
    application_id: props.filters.application_id ?? '',
    assigned_to: props.filters.assigned_to ?? '',
    customer_id: props.filters.customer_id ?? '',
    team_id: props.filters.team_id ?? '',
    queue: props.filters.queue ?? '',
    sort: props.filters.sort ?? '',
    search: props.filters.search ?? '',
    created_from: props.filters.created_from ?? '',
    created_to: props.filters.created_to ?? '',
});

// Quick view: click a row to preview it beside the list; the subject stays a link to the full page.
const selected = ref(null);
const selectTicket = (ticket) => (selected.value = selected.value?.id === ticket.id ? null : ticket);

const applyFilters = () => {
    router.get(route('tickets.index'), filterForm, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const clearFilters = () => {
    filterForm.status = 'all';
    filterForm.priority = '';
    filterForm.category_id = '';
    filterForm.application_id = '';
    filterForm.assigned_to = '';
    filterForm.customer_id = '';
    filterForm.team_id = '';
    filterForm.queue = '';
    filterForm.sort = '';
    filterForm.search = '';
    filterForm.created_from = '';
    filterForm.created_to = '';
    applyFilters();
};

// Set when arriving from a report link: the list only shows tickets created in that period.
const hasDateRange = computed(() => filterForm.created_from || filterForm.created_to);

const clearDateRange = () => {
    filterForm.created_from = '';
    filterForm.created_to = '';
    applyFilters();
};

const queues = [
    { key: '', label: 'All tickets' },
    { key: 'mine', label: 'My tickets' },
    { key: 'team', label: "My teams' queue" },
    { key: 'unassigned', label: 'Unassigned' },
];

const selectQueue = (queue) => {
    filterForm.queue = queue;
    applyFilters();
};

const priorityMeta = computed(() => Object.fromEntries(props.priorities.map((priority) => [priority.slug, priority])));

const priorityTone = (priority) => priorityStyle(priorityMeta.value[priority]?.color);

const priorityLabel = (priority) => priorityMeta.value[priority]?.name ?? priority;
</script>

<template>
    <Head title="Tickets" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-ink">Tickets</h2>
                <AppButton :href="route('tickets.create')">New Ticket</AppButton>
            </div>
        </template>

        <div class="space-y-5 p-6">
            <nav v-if="isStaff" class="flex flex-wrap gap-2" aria-label="Ticket queues">
                <button
                    v-for="queue in queues"
                    :key="queue.key"
                    type="button"
                    @click="selectQueue(queue.key)"
                    class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium"
                    :class="filterForm.queue === queue.key ? 'border-accent bg-accent text-on-accent' : 'border-line-strong bg-surface text-body hover:bg-raised'"
                    :aria-pressed="filterForm.queue === queue.key"
                >
                    {{ queue.label }}
                    <span
                        v-if="queue.key && queueCounts[queue.key] !== undefined"
                        class="rounded-full px-1.5 text-xs"
                        :class="filterForm.queue === queue.key ? 'bg-white/20' : 'bg-raised text-body'"
                        :title="`${queueCounts[queue.key]} open or pending`"
                    >{{ queueCounts[queue.key] }}</span>
                </button>
            </nav>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <button @click="filterForm.status = 'all'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'all' ? 'border-accent/40 bg-accent-soft' : 'border-line bg-surface'">
                    <p class="text-xs uppercase text-muted">All</p>
                    <p class="text-2xl font-semibold text-ink">{{ counts.all }}</p>
                </button>
                <button @click="filterForm.status = 'open'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'open' ? 'border-warn/30 bg-warn/10' : 'border-line bg-surface'">
                    <p class="text-xs uppercase text-muted">Open</p>
                    <p class="text-2xl font-semibold text-ink">{{ counts.open }}</p>
                </button>
                <button @click="filterForm.status = 'pending'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'pending' ? 'border-accent/40 bg-accent-soft' : 'border-line bg-surface'">
                    <p class="text-xs uppercase text-muted">Pending</p>
                    <p class="text-2xl font-semibold text-ink">{{ counts.pending }}</p>
                </button>
                <button @click="filterForm.status = 'resolved'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'resolved' ? 'border-ok/30 bg-ok/10' : 'border-line bg-surface'">
                    <p class="text-xs uppercase text-muted">Resolved</p>
                    <p class="text-2xl font-semibold text-ink">{{ counts.resolved }}</p>
                </button>
                <button @click="filterForm.status = 'closed'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'closed' ? 'border-line-strong bg-raised' : 'border-line bg-surface'">
                    <p class="text-xs uppercase text-muted">Closed</p>
                    <p class="text-2xl font-semibold text-ink">{{ counts.closed }}</p>
                </button>
            </section>

            <section class="rounded-xl border border-line bg-surface p-4 shadow-xs">
                <div class="grid gap-3 md:grid-cols-3 xl:grid-cols-5">
                    <input v-model="filterForm.search" type="text" placeholder="Search by subject or reference..." class="md:col-span-2 rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm focus:border-accent focus:outline-hidden" @keyup.enter="applyFilters" />
                    <select v-model="filterForm.priority" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All priorities</option>
                        <option v-for="priority in priorities" :key="priority.slug" :value="priority.slug">{{ priority.name }}</option>
                    </select>
                    <select v-model="filterForm.category_id" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All categories</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <select v-model="filterForm.application_id" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All systems</option>
                        <option v-for="application in applications" :key="application.id" :value="application.id">{{ application.name }}</option>
                    </select>
                    <select v-if="isStaff" v-model="filterForm.assigned_to" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All assignees</option>
                        <option v-for="agent in agents" :key="agent.id" :value="agent.id">{{ agent.name }}</option>
                    </select>
                    <select v-if="isStaff" v-model="filterForm.customer_id" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All customers</option>
                        <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                    </select>
                    <select v-if="isStaff" v-model="filterForm.team_id" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All teams</option>
                        <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                    </select>
                    <select v-if="isStaff" v-model="filterForm.sort" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" aria-label="Sort tickets" @change="applyFilters">
                        <option value="">Newest first</option>
                        <option value="due">Due soonest</option>
                    </select>
                    <div class="flex gap-2">
                        <button @click="applyFilters" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">Apply</button>
                        <button @click="clearFilters" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm text-body hover:bg-raised">Clear</button>
                    </div>
                </div>
            </section>

            <div v-if="hasDateRange" class="flex flex-wrap items-center gap-2 rounded-lg border border-accent/30 bg-accent-soft px-3 py-2 text-sm text-body" role="status">
                <span>
                    Showing tickets created
                    <template v-if="filterForm.created_from && filterForm.created_to">from {{ filterForm.created_from }} to {{ filterForm.created_to }}</template>
                    <template v-else-if="filterForm.created_from">from {{ filterForm.created_from }}</template>
                    <template v-else>up to {{ filterForm.created_to }}</template>
                </span>
                <button type="button" class="font-medium text-accent-ink hover:underline" @click="clearDateRange">Remove date range</button>
            </div>

            <div class="grid items-start gap-5" :class="selected ? 'xl:grid-cols-[minmax(0,1fr)_22rem]' : ''">
            <section class="min-w-0 rounded-xl border border-line bg-surface shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                <th class="px-4 py-3">Reference</th>
                                <th class="px-4 py-3">Subject</th>
                                <th class="px-4 py-3">Requester</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Priority</th>
                                <th v-if="!selected" class="px-4 py-3">Category</th>
                                <th v-if="!selected" class="px-4 py-3">Updated</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-body">
                            <tr
                                v-for="ticket in tickets.data"
                                :key="ticket.id"
                                class="cursor-pointer hover:bg-raised"
                                :class="selected?.id === ticket.id ? 'bg-accent-soft' : ''"
                                @click="selectTicket(ticket)"
                            >
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-ink">{{ ticket.reference_id }}</td>
                                <td class="px-4 py-3">
                                    <Link :href="route('tickets.show', ticket.id)" class="hover:text-accent-ink" @click.stop>
                                        {{ ticket.subject }}
                                    </Link>
                                </td>
                                <td class="px-4 py-3">
                                    <div>
                                        <p>{{ ticket.requester_name }}</p>
                                        <p v-if="ticket.requester_email" class="text-xs text-muted">{{ ticket.requester_email }}</p>
                                        <p v-if="ticket.customer" class="text-xs font-medium text-violet">
                                            {{ ticket.customer.name }}
                                        </p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <AppBadge :tone="statusTone(ticket.status)" dot class="capitalize">{{ ticket.status }}</AppBadge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="space-y-1">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :style="priorityTone(ticket.priority)">{{ priorityLabel(ticket.priority) }}</span>
                                        <p v-if="ticket.effective_sla_hours" class="text-[11px] text-muted">SLA {{ ticket.effective_sla_hours }}h</p>
                                        <div v-if="isStaff"><SlaBadge :sla="ticket.sla" /></div>
                                    </div>
                                </td>
                                <td v-if="!selected" class="px-4 py-3">
                                    <div>
                                        <p>{{ ticket.category?.name || 'Uncategorized' }}</p>
                                        <p v-if="ticket.application?.name" class="text-xs text-accent-ink">{{ ticket.application.name }}</p>
                                        <p v-if="ticket.team?.name" class="flex items-center gap-1 text-xs text-muted">
                                            <span class="h-2 w-2 rounded-full" :style="{ backgroundColor: ticket.team.color }"></span>
                                            {{ ticket.team.name }}
                                        </p>
                                    </div>
                                </td>
                                <td v-if="!selected" class="px-4 py-3">{{ new Date(ticket.updated_at).toLocaleString() }}</td>
                            </tr>
                            <tr v-if="!tickets.data.length">
                                <td colspan="7"><EmptyState title="No tickets found" text="Nothing matches the selected filters." /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center gap-2 border-t border-line px-4 py-3">
                    <Link
                        v-for="link in tickets.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        class="rounded-sm border px-3 py-1.5 text-sm"
                        :class="[
                            link.active ? 'border-accent bg-accent-soft text-accent-ink' : 'border-line-strong text-body',
                            !link.url ? 'pointer-events-none opacity-50' : 'hover:bg-raised'
                        ]"
                    >
                        <span v-html="link.label"></span>
                    </Link>
                </div>
            </section>

            <aside v-if="selected" class="rounded-xl border border-line bg-surface p-5 shadow-xs xl:sticky xl:top-4" aria-label="Ticket quick view">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-muted">{{ selected.reference_id }}</p>
                        <h3 class="mt-0.5 text-base font-semibold text-ink">{{ selected.subject }}</h3>
                    </div>
                    <button type="button" class="rounded-md p-1 text-muted hover:bg-raised hover:text-ink" aria-label="Close quick view" @click="selected = null">&times;</button>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <AppBadge :tone="statusTone(selected.status)" dot class="capitalize">{{ selected.status }}</AppBadge>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :style="priorityTone(selected.priority)">{{ priorityLabel(selected.priority) }}</span>
                    <SlaBadge v-if="isStaff" :sla="selected.sla" />
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs uppercase text-muted">Requester</dt>
                        <dd class="mt-0.5 text-body">{{ selected.requester_name }}<span v-if="selected.requester_email" class="block text-xs text-muted">{{ selected.requester_email }}</span></dd>
                    </div>
                    <div v-if="selected.customer">
                        <dt class="text-xs uppercase text-muted">Customer</dt>
                        <dd class="mt-0.5 text-body">{{ selected.customer.name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase text-muted">Category</dt>
                        <dd class="mt-0.5 text-body">{{ selected.category?.name || 'Uncategorized' }}<span v-if="selected.application?.name"> &middot; {{ selected.application.name }}</span></dd>
                    </div>
                    <div v-if="selected.team?.name">
                        <dt class="text-xs uppercase text-muted">Team</dt>
                        <dd class="mt-0.5 text-body">{{ selected.team.name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase text-muted">Updated</dt>
                        <dd class="mt-0.5 text-body">{{ new Date(selected.updated_at).toLocaleString() }}</dd>
                    </div>
                </dl>
                <AppButton :href="route('tickets.show', selected.id)" class="mt-5 w-full">Open ticket</AppButton>
            </aside>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
