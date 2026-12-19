<script setup>
import AppAlert from './AppAlert.vue';
import { useToast } from './useToast';

const { toasts, dismiss } = useToast();
</script>

<template>
    <div class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2" aria-live="polite">
        <TransitionGroup enter-active-class="duration-200 ease-out" enter-from-class="translate-y-2 opacity-0" leave-active-class="duration-150 ease-in" leave-to-class="opacity-0">
            <div v-for="t in toasts" :key="t.id" class="pointer-events-auto cursor-pointer bg-surface rounded-lg shadow-lg" @click="dismiss(t.id)">
                <AppAlert :tone="t.tone">{{ t.message }}</AppAlert>
            </div>
        </TransitionGroup>
    </div>
</template>
