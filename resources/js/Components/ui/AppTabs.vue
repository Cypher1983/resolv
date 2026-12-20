<script setup>
defineProps({
    // [{ key, label, count? }]
    tabs: { type: Array, required: true },
});
const model = defineModel({ type: String });
</script>

<template>
    <div class="flex gap-1 overflow-x-auto border-b border-line" role="tablist">
        <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="model === tab.key"
            class="-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent"
            :class="model === tab.key ? 'border-accent text-accent-ink' : 'border-transparent text-muted hover:text-ink'"
            @click="model = tab.key"
        >
            {{ tab.label }}
            <span v-if="tab.count !== undefined" class="rounded-full bg-raised px-1.5 text-xs text-body">{{ tab.count }}</span>
        </button>
    </div>
</template>
