<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    variant: { type: String, default: 'primary' }, // primary | secondary | danger | ghost
    size: { type: String, default: 'md' }, // sm | md
    type: { type: String, default: 'button' },
    href: { type: String, default: null },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const variants = {
    primary: 'bg-accent text-on-accent hover:bg-accent-strong border-transparent',
    secondary: 'bg-surface text-body border-line-strong hover:bg-raised',
    danger: 'bg-danger text-white dark:text-[#2a0a10] border-transparent hover:opacity-90',
    ghost: 'bg-transparent text-body border-transparent hover:bg-raised',
};
const sizes = { sm: 'px-2.5 py-1 text-xs', md: 'px-3.5 py-2 text-sm' };

const classes = computed(() => [
    'inline-flex items-center justify-center gap-2 rounded-md border font-medium transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas',
    variants[props.variant] ?? variants.primary,
    sizes[props.size] ?? sizes.md,
    (props.disabled || props.loading) && 'opacity-60 pointer-events-none',
]);
</script>

<template>
    <Link v-if="href" :href="href" :class="classes"><slot /></Link>
    <button v-else :type="type" :class="classes" :disabled="disabled || loading" :aria-busy="loading || undefined">
        <svg v-if="loading" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
        </svg>
        <slot />
    </button>
</template>
