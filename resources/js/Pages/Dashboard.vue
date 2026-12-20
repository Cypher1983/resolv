<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppBadge from '@/Components/ui/AppBadge.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import { statusTone } from '@/composables/ticketTones';

const props = defineProps({
    stats: { type: Object, required: true },
    trend: { type: Array, required: true },
    resolvedToday: { type: Number, required: true },
    closedToday: { type: Number, required: true },
    avgReplyHours: { type: Number, default: null },
    recentTickets: { type: Array, required: true },
    topAgents: { type: Array, required: true },
});

const statTiles = computed(() => [
    { label: 'Total', value: props.stats.total, dot: 'bg-muted' },
    { label: 'Open', value: props.stats.open, dot: 'bg-info' },
    { label: 'Pending', value: props.stats.pending, dot: 'bg-warn' },
    { label: 'Resolved', value: props.stats.resolved, dot: 'bg-ok' },
    { label: 'Closed', value: props.stats.closed, dot: 'bg-muted' },
]);

const maxTrend = Math.max(...props.trend.map((d) => d.count), 1);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-ink">Dashboard</h2>
                <AppButton :href="route('tickets.create')">New Ticket</AppButton>
            </div>
        </template>

        <div class="space-y-6 p-6">
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <div v-for="tile in statTiles" :key="tile.label" class="rounded-xl border border-line bg-surface p-4 shadow-xs">
                    <p class="flex items-center gap-2 text-xs uppercase tracking-wide text-muted">
                        <span class="h-2 w-2 rounded-full" :class="tile.dot" aria-hidden="true"></span>
                        {{ tile.label }}
                    </p>
                    <p class="mt-2 text-3xl font-semibold text-ink">{{ tile.value }}</p>
                </div>
            </section>

            <section class="grid gap-6 xl:grid-cols-3">
                <div class="rounded-xl border border-line bg-surface p-5 shadow-xs xl:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-ink">Ticket Volume (Last 7 Days)</h3>
                        <span class="text-xs text-muted">Real-time trend</span>
                    </div>
                    <div class="grid grid-cols-7 gap-3">
                        <div v-for="item in trend" :key="item.date" class="flex flex-col items-center gap-2">
                            <div class="h-36 w-full rounded-md bg-raised p-1">
                                <div
                                    class="w-full rounded-sm bg-chart-1"
                                    :style="{ height: `${Math.max(8, (item.count / maxTrend) * 100)}%`, marginTop: `${100 - Math.max(8, (item.count / maxTrend) * 100)}%` }"
                                ></div>
                            </div>
                            <p class="text-xs font-medium text-body">{{ item.count }}</p>
                            <p class="text-[11px] text-muted">{{ item.label }}</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <h3 class="text-sm font-semibold text-ink">Performance</h3>
                    <div class="rounded-lg border border-ok/30 bg-ok/10 p-4">
                        <p class="text-xs uppercase tracking-wide text-ok">Resolved Today</p>
                        <p class="mt-1 text-2xl font-semibold text-ink">{{ resolvedToday }}</p>
                    </div>
                    <div class="rounded-lg border border-danger/30 bg-danger/10 p-4">
                        <p class="text-xs uppercase tracking-wide text-danger">Closed Today</p>
                        <p class="mt-1 text-2xl font-semibold text-ink">{{ closedToday }}</p>
                    </div>
                    <div class="rounded-lg border border-info/30 bg-info/10 p-4">
                        <p class="text-xs uppercase tracking-wide text-info">Avg First Reply</p>
                        <p class="mt-1 text-2xl font-semibold text-ink">
                            {{ avgReplyHours === null ? 'N/A' : `${avgReplyHours}h` }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="grid gap-6 xl:grid-cols-3">
                <div class="rounded-xl border border-line bg-surface p-5 shadow-xs xl:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-ink">Recent Tickets</h3>
                        <Link :href="route('tickets.index')" class="text-sm font-medium text-accent-ink hover:text-accent-strong">View all</Link>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                    <th class="py-2 pr-4">Ref</th>
                                    <th class="py-2 pr-4">Subject</th>
                                    <th class="py-2 pr-4">Status</th>
                                    <th class="py-2 pr-4">Priority</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line text-body">
                                <tr v-for="ticket in recentTickets" :key="ticket.id">
                                    <td class="py-3 pr-4 font-medium text-ink">{{ ticket.reference_id }}</td>
                                    <td class="py-3 pr-4">
                                        <Link :href="route('tickets.show', ticket.id)" class="hover:text-accent-ink">
                                            {{ ticket.subject }}
                                        </Link>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <AppBadge :tone="statusTone(ticket.status)" dot class="capitalize">{{ ticket.status }}</AppBadge>
                                    </td>
                                    <td class="py-3 pr-4 capitalize">{{ ticket.priority }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                    <h3 class="mb-4 text-sm font-semibold text-ink">Top Agents</h3>
                    <div v-if="topAgents.length" class="space-y-3">
                        <div v-for="agent in topAgents" :key="agent.id" class="rounded-lg border border-line p-3">
                            <p class="text-sm font-medium text-ink">{{ agent.name }}</p>
                            <p class="text-xs text-muted">{{ agent.email }}</p>
                            <div class="mt-2 flex gap-2 text-xs">
                                <AppBadge tone="info">Open: {{ agent.open_count }}</AppBadge>
                                <AppBadge tone="ok">Resolved: {{ agent.resolved_count }}</AppBadge>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted">No agent analytics available for this role.</p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
