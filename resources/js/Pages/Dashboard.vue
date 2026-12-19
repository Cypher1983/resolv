<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: { type: Object, required: true },
    trend: { type: Array, required: true },
    resolvedToday: { type: Number, required: true },
    closedToday: { type: Number, required: true },
    avgReplyHours: { type: Number, default: null },
    recentTickets: { type: Array, required: true },
    topAgents: { type: Array, required: true },
});

const maxTrend = Math.max(...props.trend.map((d) => d.count), 1);

const statusTone = (status) => ({
    open: 'bg-amber-100 text-amber-700',
    pending: 'bg-blue-100 text-blue-700',
    resolved: 'bg-emerald-100 text-emerald-700',
    closed: 'bg-slate-200 text-slate-700',
}[status] ?? 'bg-slate-100 text-slate-700');
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-slate-800">Dashboard</h2>
                <Link
                    :href="route('tickets.create')"
                    class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700"
                >
                    New Ticket
                </Link>
            </div>
        </template>

        <div class="space-y-6 p-6">
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs uppercase tracking-wide text-slate-500">Total</p>
                    <p class="mt-2 text-3xl font-semibold text-slate-900">{{ stats.total }}</p>
                </div>
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 shadow-xs">
                    <p class="text-xs uppercase tracking-wide text-blue-700">Open</p>
                    <p class="mt-2 text-3xl font-semibold text-blue-900">{{ stats.open }}</p>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 shadow-xs">
                    <p class="text-xs uppercase tracking-wide text-amber-700">Pending</p>
                    <p class="mt-2 text-3xl font-semibold text-amber-900">{{ stats.pending }}</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-xs">
                    <p class="text-xs uppercase tracking-wide text-emerald-700">Resolved</p>
                    <p class="mt-2 text-3xl font-semibold text-emerald-900">{{ stats.resolved }}</p>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 shadow-xs">
                    <p class="text-xs uppercase tracking-wide text-rose-700">Closed</p>
                    <p class="mt-2 text-3xl font-semibold text-rose-900">{{ stats.closed }}</p>
                </div>
            </section>

            <section class="grid gap-6 xl:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-800">Ticket Volume (Last 7 Days)</h3>
                        <span class="text-xs text-slate-500">Real-time trend</span>
                    </div>
                    <div class="grid grid-cols-7 gap-3">
                        <div v-for="item in trend" :key="item.date" class="flex flex-col items-center gap-2">
                            <div class="h-36 w-full rounded-md bg-slate-100 p-1">
                                <div
                                    class="w-full rounded-sm bg-blue-500"
                                    :style="{ height: `${Math.max(8, (item.count / maxTrend) * 100)}%`, marginTop: `${100 - Math.max(8, (item.count / maxTrend) * 100)}%` }"
                                ></div>
                            </div>
                            <p class="text-xs font-medium text-slate-700">{{ item.count }}</p>
                            <p class="text-[11px] text-slate-500">{{ item.label }}</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h3 class="text-sm font-semibold text-slate-800">Performance</h3>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                        <p class="text-xs uppercase tracking-wide text-emerald-700">Resolved Today</p>
                        <p class="mt-1 text-2xl font-semibold text-emerald-900">{{ resolvedToday }}</p>
                    </div>
                    <div class="rounded-lg border border-rose-200 bg-rose-50 p-4">
                        <p class="text-xs uppercase tracking-wide text-rose-700">Closed Today</p>
                        <p class="mt-1 text-2xl font-semibold text-rose-900">{{ closedToday }}</p>
                    </div>
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <p class="text-xs uppercase tracking-wide text-blue-700">Avg First Reply</p>
                        <p class="mt-1 text-2xl font-semibold text-blue-900">
                            {{ avgReplyHours === null ? 'N/A' : `${avgReplyHours}h` }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="grid gap-6 xl:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-800">Recent Tickets</h3>
                        <Link :href="route('tickets.index')" class="text-sm font-medium text-blue-700 hover:text-blue-800">View all</Link>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th class="py-2 pr-4">Ref</th>
                                    <th class="py-2 pr-4">Subject</th>
                                    <th class="py-2 pr-4">Status</th>
                                    <th class="py-2 pr-4">Priority</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                <tr v-for="ticket in recentTickets" :key="ticket.id">
                                    <td class="py-3 pr-4 font-medium text-slate-900">{{ ticket.reference_id }}</td>
                                    <td class="py-3 pr-4">
                                        <Link :href="route('tickets.show', ticket.id)" class="hover:text-blue-700">
                                            {{ ticket.subject }}
                                        </Link>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium capitalize" :class="statusTone(ticket.status)">
                                            {{ ticket.status }}
                                        </span>
                                    </td>
                                    <td class="py-3 pr-4 capitalize">{{ ticket.priority }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h3 class="mb-4 text-sm font-semibold text-slate-800">Top Agents</h3>
                    <div v-if="topAgents.length" class="space-y-3">
                        <div v-for="agent in topAgents" :key="agent.id" class="rounded-lg border border-slate-200 p-3">
                            <p class="text-sm font-medium text-slate-900">{{ agent.name }}</p>
                            <p class="text-xs text-slate-500">{{ agent.email }}</p>
                            <div class="mt-2 flex gap-2 text-xs">
                                <span class="rounded-sm bg-blue-100 px-2 py-1 text-blue-700">Open: {{ agent.open_count }}</span>
                                <span class="rounded-sm bg-emerald-100 px-2 py-1 text-emerald-700">Resolved: {{ agent.resolved_count }}</span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-500">No agent analytics available for this role.</p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
