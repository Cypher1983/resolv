<script setup>
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: null },
    size: { type: String, default: 'md' }, // sm | md | lg | xl
    closeable: { type: Boolean, default: true },
});
const emit = defineEmits(['close']);

const panel = ref(null);
let opener = null;

const widths = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl', xl: 'max-w-4xl' };
const widthClass = computed(() => widths[props.size] ?? widths.md);

const focusables = () =>
    [...(panel.value?.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select,textarea,[tabindex]:not([tabindex="-1"])') ?? [])];

const onKeydown = (e) => {
    if (e.key === 'Escape' && props.closeable) {
        e.preventDefault();
        emit('close');
    } else if (e.key === 'Tab') {
        const items = focusables();
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }
};

watch(
    () => props.show,
    async (open) => {
        document.body.style.overflow = open ? 'hidden' : '';
        if (open) {
            opener = document.activeElement;
            document.addEventListener('keydown', onKeydown);
            await nextTick();
            (focusables()[0] ?? panel.value)?.focus();
        } else {
            document.removeEventListener('keydown', onKeydown);
            opener?.focus?.();
        }
    },
);

onUnmounted(() => {
    document.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <Transition enter-active-class="duration-150 ease-out" enter-from-class="opacity-0" leave-active-class="duration-100 ease-in" leave-to-class="opacity-0">
            <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto">
                <div class="fixed inset-0 bg-black/60" @click="closeable && emit('close')" />
                <div class="relative flex min-h-full items-start justify-center p-4 sm:items-center">
                    <div
                        ref="panel"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="title"
                        tabindex="-1"
                        class="relative w-full overflow-hidden rounded-xl border border-line bg-surface shadow-xl focus:outline-hidden"
                        :class="widthClass"
                    >
                        <div v-if="title || $slots.header" class="flex items-center justify-between border-b border-line px-5 py-4">
                            <slot name="header"><h2 class="text-base font-semibold text-ink">{{ title }}</h2></slot>
                            <button v-if="closeable" type="button" class="rounded-md p-1 text-muted hover:bg-raised hover:text-ink" aria-label="Close" @click="emit('close')">
                                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 5.3a1 1 0 0 1 1.4 0L10 8.6l3.3-3.3a1 1 0 1 1 1.4 1.4L11.4 10l3.3 3.3a1 1 0 0 1-1.4 1.4L10 11.4l-3.3 3.3a1 1 0 0 1-1.4-1.4L8.6 10 5.3 6.7a1 1 0 0 1 0-1.4Z" /></svg>
                            </button>
                        </div>
                        <div class="px-5 py-4"><slot /></div>
                        <div v-if="$slots.footer" class="flex justify-end gap-2 border-t border-line bg-raised px-5 py-3"><slot name="footer" /></div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
