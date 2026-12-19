<script setup>
import { computed } from 'vue';

const props = defineProps({
    tone: { type: String, default: 'neutral' }, // neutral | accent | ok | warn | danger | info | violet
    dot: { type: Boolean, default: false },
});

const tones = {
    neutral: 'bg-raised text-body',
    accent: 'bg-accent-soft text-accent-ink',
    ok: 'bg-ok/10 text-ok',
    warn: 'bg-warn/10 text-warn',
    danger: 'bg-danger/10 text-danger',
    info: 'bg-info/10 text-info',
    violet: 'bg-violet/10 text-violet',
};

const toneClass = computed(() => tones[props.tone] ?? tones.neutral);
</script>

<template>
    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium" :class="toneClass">
        <span v-if="dot" class="size-1.5 rounded-full bg-current" aria-hidden="true" />
        <slot />
    </span>
</template>
