<script setup>
import { computed } from 'vue';

const props = defineProps({
    sla: { type: Object, default: null },
    // "compact" for table rows, "full" for the ticket page banner text.
    size: { type: String, default: 'compact' },
});

const formatMinutes = (minutes) => {
    const total = Math.abs(minutes ?? 0);
    const days = Math.floor(total / (60 * 24));
    const hours = Math.floor((total % (60 * 24)) / 60);
    const mins = total % 60;

    if (days) return `${days}d ${hours}h`;
    if (hours) return mins ? `${hours}h ${mins}m` : `${hours}h`;

    return `${mins}m`;
};

const meta = computed(() => {
    const sla = props.sla;
    const left = formatMinutes(sla?.remaining_minutes);

    switch (sla?.state) {
        case 'running':
            return { tone: 'bg-emerald-100 text-emerald-800', label: `Due in ${left}` };
        case 'at_risk':
            return { tone: 'bg-amber-100 text-amber-800', label: `Due in ${left}` };
        case 'breached':
            return { tone: 'bg-rose-100 text-rose-800', label: `Overdue by ${left}` };
        case 'paused':
            return { tone: 'bg-sky-100 text-sky-800', label: props.size === 'full' ? `Paused (awaiting customer), ${left} left` : 'Paused' };
        case 'met':
            return { tone: 'bg-emerald-50 text-emerald-700', label: 'SLA met' };
        case 'missed':
            return { tone: 'bg-rose-50 text-rose-700', label: 'SLA missed' };
        default:
            return null;
    }
});

const title = computed(() => (props.sla?.due_at ? `Due ${new Date(props.sla.due_at).toLocaleString()} (business hours only)` : ''));
</script>

<template>
    <span v-if="meta" class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium" :class="meta.tone" :title="title">
        {{ meta.label }}
    </span>
</template>
