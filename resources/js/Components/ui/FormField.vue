<script setup>
import { useId } from 'vue';

defineProps({
    label: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
});

const id = useId();
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="mb-1.5 block text-sm font-medium text-ink">
            {{ label }}<span v-if="required" class="text-danger" aria-hidden="true"> *</span>
        </label>
        <slot :id="id" :invalid="!!error" />
        <p v-if="hint && !error" class="mt-1.5 text-xs text-muted">{{ hint }}</p>
        <p v-if="error" class="mt-1.5 text-xs text-danger" role="alert">{{ error }}</p>
    </div>
</template>
