<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AppModal from '@/Components/ui/AppModal.vue';
import NavIcon from '@/Components/NavIcon.vue';
import { useNavigation } from '@/composables/useNavigation';
import { useCommandPalette } from '@/composables/useCommandPalette';

const { navigation, adminNavigation } = useNavigation();
const { open, closePalette } = useCommandPalette();

const query = ref('');
const index = ref(0);
const input = ref(null);

const results = computed(() => {
    const q = query.value.trim().toLowerCase();
    // Same pages the sidebar shows, so permissions are respected.
    const all = [...navigation.value, ...adminNavigation.value];
    return q ? all.filter((item) => item.label.toLowerCase().includes(q)) : all;
});

watch(query, () => (index.value = 0));
watch(open, async (isOpen) => {
    if (isOpen) {
        query.value = '';
        index.value = 0;
        await nextTick();
        // The modal focuses its first control after this tick; take focus back.
        setTimeout(() => input.value?.focus(), 0);
    }
});

const go = (item) => {
    if (!item) return;
    closePalette();
    router.visit(item.href);
};

const onKey = (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        open.value = !open.value;
    }
};

const onInputKey = (e) => {
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        index.value = Math.min(index.value + 1, results.value.length - 1);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        index.value = Math.max(index.value - 1, 0);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        go(results.value[index.value]);
    }
};

onMounted(() => document.addEventListener('keydown', onKey));
onUnmounted(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <AppModal :show="open" size="md" title="Go to page" @close="closePalette">
        <input
            ref="input"
            v-model="query"
            type="text"
            placeholder="Search pages..."
            role="combobox"
            aria-expanded="true"
            aria-controls="palette-results"
            class="w-full rounded-md border border-line-strong bg-surface text-ink placeholder:text-muted focus:border-accent focus:ring-accent"
            @keydown="onInputKey"
        />
        <ul id="palette-results" role="listbox" class="mt-3 max-h-72 overflow-y-auto">
            <li
                v-for="(item, i) in results"
                :key="item.label"
                role="option"
                :aria-selected="i === index"
                class="flex cursor-pointer items-center gap-3 rounded-md px-3 py-2 text-sm"
                :class="i === index ? 'bg-accent-soft text-accent-ink' : 'text-body hover:bg-raised'"
                @click="go(item)"
                @mousemove="index = i"
            >
                <NavIcon :name="item.icon" />
                {{ item.label }}
            </li>
            <li v-if="!results.length" class="px-3 py-6 text-center text-sm text-muted">No matching pages.</li>
        </ul>
    </AppModal>
</template>
