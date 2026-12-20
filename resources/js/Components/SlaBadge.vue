<script setup>
import { computed } from 'vue';
import AppBadge from '@/Components/ui/AppBadge.vue';
import { slaTone } from '@/composables/ticketTones';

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

const label = computed(() => {
    const sla = props.sla;
    const left = formatMinutes(sla?.remaining_minutes);

    switch (sla?.state) {
        case 'running':
        case 'at_risk':
            return `Due in ${left}`;
        case 'breached':
            return `Overdue by ${left}`;
        case 'paused':
            return props.size === 'full' ? `Paused (awaiting customer), ${left} left` : 'Paused';
        case 'met':
            return 'SLA met';
        case 'missed':
            return 'SLA missed';
        default:
            return null;
    }
});

const title = computed(() => (props.sla?.due_at ? `Due ${new Date(props.sla.due_at).toLocaleString()} (business hours only)` : ''));
</script>

<template>
    <AppBadge v-if="label" :tone="slaTone(sla.state)" :title="title">{{ label }}</AppBadge>
</template>
