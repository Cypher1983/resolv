<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();
const theme = computed(() => page.props.theme ?? 'dark');

const options = [
    { value: 'dark', label: 'Charcoal', note: 'Default' },
    { value: 'light', label: 'Light', note: '' },
];

const choose = (value) => {
    if (value === theme.value) return;
    // Apply straight away; the server saves it and the next page load renders the same class.
    document.documentElement.classList.toggle('dark', value === 'dark');
    router.patch(route('profile.theme'), { theme: value }, { preserveScroll: true });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">Appearance</h2>
            <p class="mt-1 text-sm text-gray-600">
                Choose how Resolv looks for you. Charcoal is the default.
            </p>
        </header>

        <div class="mt-6 grid max-w-md grid-cols-2 gap-3" role="radiogroup" aria-label="Theme">
            <button
                v-for="option in options"
                :key="option.value"
                type="button"
                role="radio"
                :aria-checked="theme === option.value"
                @click="choose(option.value)"
                class="rounded-xl border-2 p-3 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600"
                :class="theme === option.value ? 'border-teal-600' : 'border-slate-300 hover:border-slate-400'"
            >
                <span
                    class="block h-16 rounded-lg"
                    :class="option.value === 'dark' ? 'bg-slate-900' : 'bg-slate-100 ring-1 ring-slate-200'"
                    aria-hidden="true"
                >
                    <span class="ml-[36%] block h-2 w-2/5 translate-y-3 rounded bg-teal-500"></span>
                </span>
                <span class="mt-2 block text-sm font-semibold text-gray-900">
                    {{ option.label }}
                    <span v-if="option.note" class="font-normal text-gray-500">({{ option.note }})</span>
                </span>
            </button>
        </div>
    </section>
</template>
