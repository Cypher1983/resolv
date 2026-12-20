<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();
const isAvailable = computed(() => page.props.auth?.user?.is_available ?? true);

const toggle = () => {
    router.patch(route('profile.availability'), { is_available: !isAvailable.value }, { preserveScroll: true });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-ink">Availability</h2>
            <p class="mt-1 text-sm text-body">
                While you are away, new tickets are assigned to your teammates instead of you. Tickets you already own stay with you.
            </p>
        </header>

        <div class="mt-6 flex items-center gap-4">
            <span
                class="rounded-full px-3 py-1 text-sm font-medium"
                :class="isAvailable ? 'bg-ok/10 text-ok' : 'bg-warn/10 text-warn'"
            >
                {{ isAvailable ? 'Available' : 'Away' }}
            </span>
            <button
                type="button"
                @click="toggle"
                class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm hover:bg-raised"
            >
                {{ isAvailable ? 'Mark me as away' : 'Mark me as available' }}
            </button>
        </div>
    </section>
</template>
