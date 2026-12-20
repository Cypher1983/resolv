<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    ticket: { type: Object, required: true },
    trackUrl: { type: String, required: true },
});
</script>

<template>
    <GuestLayout>
        <Head title="Ticket Submitted" />

        <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-full bg-ok/10 text-ok">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>

        <h2 class="text-2xl font-bold text-ink">Your ticket has been received</h2>
        <p class="mt-1 text-sm text-muted">
            We'll be in touch as soon as an agent picks this up. A copy of your reference has also been emailed to you.
        </p>

        <div class="mt-6 rounded-xl border border-line bg-surface p-5 shadow-xs">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Reference</p>
            <p class="mt-0.5 text-lg font-bold text-ink">{{ ticket.reference_id }}</p>
            <p class="mt-3 text-xs font-medium uppercase tracking-wide text-muted">Subject</p>
            <p class="mt-0.5 text-sm text-body">{{ ticket.subject }}</p>
        </div>

        <a
            :href="trackUrl"
            class="mt-6 block w-full rounded-lg bg-accent px-4 py-2.5 text-center text-sm font-medium text-on-accent hover:bg-accent-strong"
        >
            Track this ticket
        </a>

        <p class="mt-4 text-center text-xs text-muted">
            Need help with something else?
            <Link :href="route('home')" class="font-medium text-accent-ink hover:underline">Submit another ticket</Link>
        </p>
    </GuestLayout>
</template>
