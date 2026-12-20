<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SlaBadge from '@/Components/SlaBadge.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { reactive, computed } from 'vue';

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
});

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

const statusTone = (status) => ({
    open: 'bg-amber-100 text-amber-700',
    pending: 'bg-blue-100 text-blue-700',
    resolved: 'bg-emerald-100 text-emerald-700',
    closed: 'bg-slate-200 text-slate-700',
}[status] ?? 'bg-slate-100 text-slate-700');

const priorityMeta = computed(() => Object.fromEntries(props.priorities.map((priority) => [priority.slug, priority])));

const priorityTone = (priority) => {
    const color = priorityMeta.value[priority]?.color;

    return color ? { backgroundColor: `${color}20`, color } : {};
};

const priorityLabel = (priority) => priorityMeta.value[priority]?.name ?? priority;
</script>

<template>
    <Head title="Tickets" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-slate-800">Tickets</h2>
                <Link :href="route('tickets.create')" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    New Ticket
                </Link>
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
                    :class="filterForm.queue === queue.key ? 'border-blue-500 bg-blue-600 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                    :aria-pressed="filterForm.queue === queue.key"
                >
                    {{ queue.label }}
                    <span
                        v-if="queue.key && queueCounts[queue.key] !== undefined"
                        class="rounded-full px-1.5 text-xs"
                        :class="filterForm.queue === queue.key ? 'bg-white/20' : 'bg-slate-100 text-slate-600'"
                        :title="`${queueCounts[queue.key]} open or pending`"
                    >{{ queueCounts[queue.key] }}</span>
                </button>
            </nav>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <button @click="filterForm.status = 'all'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'all' ? 'border-blue-300 bg-blue-50' : 'border-slate-200 bg-white'">
                    <p class="text-xs uppercase text-slate-500">All</p>
                    <p class="text-2xl font-semibold text-slate-900">{{ counts.all }}</p>
                </button>
                <button @click="filterForm.status = 'open'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'open' ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-white'">
                    <p class="text-xs uppercase text-slate-500">Open</p>
                    <p class="text-2xl font-semibold text-slate-900">{{ counts.open }}</p>
                </button>
                <button @click="filterForm.status = 'pending'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'pending' ? 'border-blue-300 bg-blue-50' : 'border-slate-200 bg-white'">
                    <p class="text-xs uppercase text-slate-500">Pending</p>
                    <p class="text-2xl font-semibold text-slate-900">{{ counts.pending }}</p>
                </button>
                <button @click="filterForm.status = 'resolved'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'resolved' ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 bg-white'">
                    <p class="text-xs uppercase text-slate-500">Resolved</p>
                    <p class="text-2xl font-semibold text-slate-900">{{ counts.resolved }}</p>
                </button>
                <button @click="filterForm.status = 'closed'; applyFilters();" class="rounded-xl border px-4 py-3 text-left" :class="filterForm.status === 'closed' ? 'border-slate-300 bg-slate-100' : 'border-slate-200 bg-white'">
                    <p class="text-xs uppercase text-slate-500">Closed</p>
                    <p class="text-2xl font-semibold text-slate-900">{{ counts.closed }}</p>
                </button>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-10">
                    <input v-model="filterForm.search" type="text" placeholder="Search by subject or reference..." class="xl:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-hidden" @keyup.enter="applyFilters" />
                    <select v-model="filterForm.priority" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All priorities</option>
                        <option v-for="priority in priorities" :key="priority.slug" :value="priority.slug">{{ priority.name }}</option>
                    </select>
                    <select v-model="filterForm.category_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All categories</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <select v-model="filterForm.application_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All systems</option>
                        <option v-for="application in applications" :key="application.id" :value="application.id">{{ application.name }}</option>
                    </select>
                    <select v-if="isStaff" v-model="filterForm.assigned_to" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All assignees</option>
                        <option v-for="agent in agents" :key="agent.id" :value="agent.id">{{ agent.name }}</option>
                    </select>
                    <select v-if="isStaff" v-model="filterForm.customer_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All customers</option>
                        <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                    </select>
                    <select v-if="isStaff" v-model="filterForm.team_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All teams</option>
                        <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                    </select>
                    <select v-if="isStaff" v-model="filterForm.sort" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Sort tickets" @change="applyFilters">
                        <option value="">Newest first</option>
                        <option value="due">Due soonest</option>
                    </select>
                    <div class="flex gap-2">
                        <button @click="applyFilters" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Apply</button>
                        <button @click="clearFilters" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Clear</button>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-4 py-3">Reference</th>
                                <th class="px-4 py-3">Subject</th>
                                <th class="px-4 py-3">Requester</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Priority</th>
                                <th class="px-4 py-3">Category</th>
                                <th class="px-4 py-3">Updated</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr v-for="ticket in tickets.data" :key="ticket.id">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ ticket.reference_id }}</td>
                                <td class="px-4 py-3">
                                    <Link :href="route('tickets.show', ticket.id)" class="hover:text-blue-700">
                                        {{ ticket.subject }}
                                    </Link>
                                </td>
                                <td class="px-4 py-3">
                                    <div>
                                        <p>{{ ticket.requester_name }}</p>
                                        <p v-if="ticket.requester_email" class="text-xs text-slate-500">{{ ticket.requester_email }}</p>
                                        <p v-if="ticket.customer" class="text-xs font-medium text-indigo-700">
                                            {{ ticket.customer.name }}
                                        </p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium capitalize" :class="statusTone(ticket.status)">{{ ticket.status }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="space-y-1">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :style="priorityTone(ticket.priority)">{{ priorityLabel(ticket.priority) }}</span>
                                        <p v-if="ticket.effective_sla_hours" class="text-[11px] text-slate-500">SLA {{ ticket.effective_sla_hours }}h</p>
                                        <div v-if="isStaff"><SlaBadge :sla="ticket.sla" /></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div>
                                        <p>{{ ticket.category?.name || 'Uncategorized' }}</p>
                                        <p v-if="ticket.application?.name" class="text-xs text-cyan-700">{{ ticket.application.name }}</p>
                                        <p v-if="ticket.team?.name" class="flex items-center gap-1 text-xs text-slate-500">
                                            <span class="h-2 w-2 rounded-full" :style="{ backgroundColor: ticket.team.color }"></span>
                                            {{ ticket.team.name }}
                                        </p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ new Date(ticket.updated_at).toLocaleString() }}</td>
                            </tr>
                            <tr v-if="!tickets.data.length">
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500">No tickets found for selected filters.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center gap-2 border-t border-slate-200 px-4 py-3">
                    <Link
                        v-for="link in tickets.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        class="rounded-sm border px-3 py-1.5 text-sm"
                        :class="[
                            link.active ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-300 text-slate-700',
                            !link.url ? 'pointer-events-none opacity-50' : 'hover:bg-slate-50'
                        ]"
                    >
                        <span v-html="link.label"></span>
                    </Link>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
