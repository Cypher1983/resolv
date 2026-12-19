<script setup>
import { computed } from 'vue';

const props = defineProps({
    tone: { type: String, default: 'info' }, // ok | warn | danger | info
    title: { type: String, default: null },
});

const tones = {
    ok: 'border-ok/30 bg-ok/10 text-ok',
    warn: 'border-warn/30 bg-warn/10 text-warn',
    danger: 'border-danger/30 bg-danger/10 text-danger',
    info: 'border-info/30 bg-info/10 text-info',
};
const toneClass = computed(() => tones[props.tone] ?? tones.info);
</script>

<template>
    <div class="rounded-lg border px-4 py-3 text-sm" :class="toneClass" :role="tone === 'danger' ? 'alert' : 'status'">
        <p v-if="title" class="font-semibold">{{ title }}</p>
        <div :class="title ? 'mt-0.5 text-body' : ''"><slot /></div>
    </div>
</template>
