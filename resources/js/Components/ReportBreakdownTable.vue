<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    title: { type: String, required: true },
    rows: { type: Array, required: true },
    exportHref: { type: String, default: null },
    // Returns a URL for a row's tickets, or null when the row has no drill-down.
    linkFor: { type: Function, default: null },
    emptyLabel: { type: String, default: 'No tickets in this period.' },
});

const hours = (minutes) => (minutes === null || minutes === undefined ? '—' : `${(minutes / 60).toFixed(1)} h`);
const percent = (value) => (value === null || value === undefined ? '—' : `${value}%`);
const rating = (value, responses) => (value === null || value === undefined ? '—' : `${Number(value).toFixed(1)} (${responses})`);
</script>

<template>
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-800">{{ title }}</h3>
            <a v-if="exportHref" :href="exportHref" class="text-xs font-medium text-blue-600 hover:text-blue-700">Export CSV</a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-3 py-2">Name</th>
                        <th class="px-3 py-2 text-right">Created</th>
                        <th class="px-3 py-2 text-right">Resolved</th>
                        <th class="px-3 py-2 text-right">Open now</th>
                        <th class="px-3 py-2 text-right">Met / missed</th>
                        <th class="px-3 py-2 text-right">Compliance</th>
                        <th class="px-3 py-2 text-right">Avg resolution</th>
                        <th class="px-3 py-2 text-right">CSAT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <tr v-for="row in rows" :key="row.key ?? 'none'">
                        <td class="px-3 py-2 font-medium text-slate-900">
                            <span class="inline-flex items-center gap-2">
                                <span v-if="row.color" class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: row.color }"></span>
                                <Link v-if="linkFor && linkFor(row)" :href="linkFor(row)" class="hover:text-blue-700 hover:underline">{{ row.name }}</Link>
                                <span v-else>{{ row.name }}</span>
                            </span>
                        </td>
                        <td class="px-3 py-2 text-right">{{ row.created }}</td>
                        <td class="px-3 py-2 text-right">{{ row.resolved }}</td>
                        <td class="px-3 py-2 text-right">{{ row.open }}</td>
                        <td class="px-3 py-2 text-right">{{ row.met }} / {{ row.missed }}</td>
                        <td class="px-3 py-2 text-right font-medium text-slate-900">{{ percent(row.compliance) }}</td>
                        <td class="px-3 py-2 text-right">{{ hours(row.avg_resolution_minutes) }}</td>
                        <td class="px-3 py-2 text-right">{{ rating(row.csat_average, row.csat_responses) }}</td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td colspan="8" class="px-3 py-6 text-center text-slate-500">{{ emptyLabel }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
