<script setup>
defineProps({
    title: { type: String, required: true },
    text: { type: String, default: null },
});
</script>

<template>
    <div class="flex flex-col items-center px-6 py-12 text-center">
        <div v-if="$slots.icon" class="mb-3 flex size-12 items-center justify-center rounded-full bg-raised text-muted">
            <slot name="icon" />
        </div>
        <h3 class="text-sm font-semibold text-ink">{{ title }}</h3>
        <p v-if="text" class="mt-1 max-w-sm text-sm text-muted">{{ text }}</p>
        <div v-if="$slots.default" class="mt-4"><slot /></div>
    </div>
</template>
