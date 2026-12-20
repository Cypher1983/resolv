<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import GroupedBarChart from '@/Components/Charts/GroupedBarChart.vue';
import PercentLineChart from '@/Components/Charts/PercentLineChart.vue';
import ReportBreakdownTable from '@/Components/ReportBreakdownTable.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    summary: { type: Object, required: true },
    trend: { type: Array, required: true },
    byPriority: { type: Array, required: true },
    byCustomer: { type: Array, required: true },
    byTeam: { type: Array, required: true },
    byAgent: { type: Array, required: true },
    breachedOpen: { type: Array, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
    isTeamScoped: { type: Boolean, default: false },
});

const filterForm = reactive({
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    customer_id: props.filters.customer_id ?? '',
    team_id: props.filters.team_id ?? '',
    agent_id: props.filters.agent_id ?? '',
    priority: props.filters.priority ?? '',
});

const activeFilters = () => Object.fromEntries(Object.entries(filterForm).filter(([, value]) => value !== '' && value !== null));

const applyFilters = () => {
    router.get(route('reports.index'), activeFilters(), { preserveState: true, preserveScroll: true, replace: true });
};

const isoDate = (date) => date.toISOString().slice(0, 10);

const setPeriod = (period) => {
    const today = new Date();
    const start = new Date(today);

    if (period === 'this-month') {
        start.setDate(1);
    } else if (period === 'last-month') {
        start.setMonth(start.getMonth() - 1, 1);
        today.setDate(0);
    } else if (period === 'last-90') {
        start.setDate(start.getDate() - 89);
    }

    filterForm.from = isoDate(start);
    filterForm.to = isoDate(today);
    applyFilters();
};

// Teal and orange: validated for colour-blind separation on both the light and dark surfaces.
// The values live in app.css (--chart-1, --chart-2) and switch with the theme.
const VOLUME_SERIES = [
    { key: 'created', label: 'Created', color: 'var(--chart-1)' },
    { key: 'resolved', label: 'Resolved', color: 'var(--chart-2)' },
];

const complianceRows = computed(() => props.trend.map((bucket) => ({
    label: bucket.label,
    value: bucket.compliance,
    detail: `${bucket.met} met, ${bucket.missed} missed`,
})));

const showTrendTable = ref(false);

const exportHref = (section) => route('reports.export', { section, ...activeFilters() });

// Drill down into the ticket list, limited to tickets created in the report's period so the
// list matches the "Created" count. "No customer/team/agent" rows have no filter to link to.
const ticketsLink = (param) => (row) => (row.key === null
    ? null
    : route('tickets.index', { [param]: row.key, created_from: props.filters.from, created_to: props.filters.to }));

const hours = (minutes) => (minutes === null || minutes === undefined ? '—' : `${(minutes / 60).toFixed(1)} h`);
const percent = (value) => (value === null || value === undefined ? '—' : `${value}%`);
const rating = (value) => (value === null || value === undefined ? '—' : `${Number(value).toFixed(1)} / 5`);
</script>

<template>
    <Head title="Reports" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xl font-semibold text-ink">Reports</h2>
                <p v-if="isTeamScoped" class="text-sm text-muted">Showing tickets owned by your teams.</p>
            </div>
        </template>

        <div class="space-y-5 p-6">
            <section class="rounded-xl border border-line bg-surface p-4 shadow-xs">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="from" class="mb-1 block text-xs font-medium uppercase text-muted">From</label>
                        <input id="from" v-model="filterForm.from" type="date" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters" />
                    </div>
                    <div>
                        <label for="to" class="mb-1 block text-xs font-medium uppercase text-muted">To</label>
                        <input id="to" v-model="filterForm.to" type="date" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters" />
                    </div>
                    <div class="flex gap-1">
                        <AppButton type="button" variant="secondary" size="sm" @click="setPeriod('this-month')">This month</AppButton>
                        <AppButton type="button" variant="secondary" size="sm" @click="setPeriod('last-month')">Last month</AppButton>
                        <AppButton type="button" variant="secondary" size="sm" @click="setPeriod('last-90')">Last 90 days</AppButton>
                    </div>
                    <select v-model="filterForm.customer_id" aria-label="Customer" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All customers</option>
                        <option v-for="customer in options.customers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                    </select>
                    <select v-model="filterForm.team_id" aria-label="Team" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">{{ isTeamScoped ? 'All my teams' : 'All teams' }}</option>
                        <option v-for="team in options.teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                    </select>
                    <select v-model="filterForm.agent_id" aria-label="Agent" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All agents</option>
                        <option v-for="agent in options.agents" :key="agent.id" :value="agent.id">{{ agent.name }}</option>
                    </select>
                    <select v-model="filterForm.priority" aria-label="Priority" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All priorities</option>
                        <option v-for="priority in options.priorities" :key="priority.slug" :value="priority.slug">{{ priority.name }}</option>
                    </select>
                </div>
            </section>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6" aria-label="Summary">
                <div class="rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
                    <p class="text-xs uppercase text-muted">Created</p>
                    <p class="text-2xl font-semibold text-ink">{{ summary.created }}</p>
                </div>
                <div class="rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
                    <p class="text-xs uppercase text-muted">Resolved</p>
                    <p class="text-2xl font-semibold text-ink">{{ summary.resolved }}</p>
                </div>
                <div class="rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
                    <p class="text-xs uppercase text-muted">Open now</p>
                    <p class="text-2xl font-semibold text-ink">{{ summary.open }}</p>
                    <p v-if="summary.breached_open" class="text-xs text-danger">{{ summary.breached_open }} past deadline</p>
                </div>
                <div class="rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
                    <p class="text-xs uppercase text-muted">SLA compliance</p>
                    <p class="text-2xl font-semibold text-ink">{{ percent(summary.compliance) }}</p>
                    <p class="text-xs text-muted">{{ summary.met }} met · {{ summary.missed }} missed</p>
                </div>
                <div class="rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
                    <p class="text-xs uppercase text-muted">Avg resolution</p>
                    <p class="text-2xl font-semibold text-ink">{{ hours(summary.avg_resolution_minutes) }}</p>
                    <p class="text-xs text-muted">business hours</p>
                </div>
                <div class="rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
                    <p class="text-xs uppercase text-muted">Satisfaction</p>
                    <p class="text-2xl font-semibold text-ink">{{ rating(summary.csat_average) }}</p>
                    <p class="text-xs text-muted">{{ summary.csat_responses }} response(s)</p>
                </div>
            </section>

            <section class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-ink">Trend</h3>
                    <button type="button" @click="showTrendTable = !showTrendTable" class="text-xs font-medium text-accent-ink hover:text-accent-ink" :aria-pressed="showTrendTable">
                        {{ showTrendTable ? 'Show charts' : 'Show table' }}
                    </button>
                </div>

                <div v-if="!showTrendTable" class="grid gap-6 lg:grid-cols-2">
                    <div>
                        <h4 class="mb-1 text-xs font-medium uppercase text-muted">Tickets created vs resolved</h4>
                        <GroupedBarChart :rows="trend" :series="VOLUME_SERIES" aria-label="Tickets created and resolved per period" />
                    </div>
                    <div>
                        <h4 class="mb-1 text-xs font-medium uppercase text-muted">SLA compliance</h4>
                        <PercentLineChart :rows="complianceRows" aria-label="SLA compliance per period" empty-label="No SLA results in this period" />
                    </div>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                <th class="px-3 py-2">Period starting</th>
                                <th class="px-3 py-2 text-right">Created</th>
                                <th class="px-3 py-2 text-right">Resolved</th>
                                <th class="px-3 py-2 text-right">SLA met</th>
                                <th class="px-3 py-2 text-right">SLA missed</th>
                                <th class="px-3 py-2 text-right">Compliance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-body">
                            <tr v-for="bucket in trend" :key="bucket.start">
                                <td class="px-3 py-2">{{ bucket.label }}</td>
                                <td class="px-3 py-2 text-right">{{ bucket.created }}</td>
                                <td class="px-3 py-2 text-right">{{ bucket.resolved }}</td>
                                <td class="px-3 py-2 text-right">{{ bucket.met }}</td>
                                <td class="px-3 py-2 text-right">{{ bucket.missed }}</td>
                                <td class="px-3 py-2 text-right">{{ percent(bucket.compliance) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <ReportBreakdownTable title="SLA by priority" :rows="byPriority" :export-href="exportHref('priorities')" :link-for="ticketsLink('priority')" />

            <ReportBreakdownTable title="By customer" :rows="byCustomer" :export-href="exportHref('customers')" :link-for="ticketsLink('customer_id')" />

            <div class="grid gap-5 2xl:grid-cols-2">
                <ReportBreakdownTable title="By team" :rows="byTeam" :export-href="exportHref('teams')" :link-for="ticketsLink('team_id')" />
                <ReportBreakdownTable title="By agent" :rows="byAgent" :export-href="exportHref('agents')" :link-for="ticketsLink('assigned_to')" />
            </div>

            <section class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-ink">Open tickets past their deadline</h3>
                    <a :href="exportHref('breached')" class="text-xs font-medium text-accent-ink hover:text-accent-ink">Export CSV</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                <th class="px-3 py-2">Ticket</th>
                                <th class="px-3 py-2">Customer</th>
                                <th class="px-3 py-2">Team</th>
                                <th class="px-3 py-2">Assignee</th>
                                <th class="px-3 py-2">Was due</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-body">
                            <tr v-for="ticket in breachedOpen" :key="ticket.id">
                                <td class="px-3 py-2">
                                    <Link :href="route('tickets.show', ticket.id)" class="font-medium text-ink hover:text-accent-ink hover:underline">{{ ticket.reference_id }}</Link>
                                    <p class="text-xs text-muted">{{ ticket.subject }}</p>
                                </td>
                                <td class="px-3 py-2">{{ ticket.customer || '—' }}</td>
                                <td class="px-3 py-2">{{ ticket.team || '—' }}</td>
                                <td class="px-3 py-2">{{ ticket.assignee || 'Unassigned' }}</td>
                                <td class="whitespace-nowrap px-3 py-2">{{ ticket.due_at ? new Date(ticket.due_at).toLocaleString() : '—' }}</td>
                            </tr>
                            <tr v-if="!breachedOpen.length">
                                <td colspan="5"><EmptyState title="Nothing overdue" text="No open tickets are past their deadline." /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
