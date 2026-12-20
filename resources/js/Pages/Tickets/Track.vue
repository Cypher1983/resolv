<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage();
const flash = computed(() => page.props.flash ?? {});

const form = useForm({
    reference_id: '',
    email: '',
});

const submit = () => {
    form.post(route('track.lookup'));
};

const showResend = ref(false);

const resendForm = useForm({
    email: '',
});

const submitResend = () => {
    resendForm.post(route('track.resend'), {
        preserveScroll: true,
        onSuccess: () => resendForm.reset(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Track Your Ticket" />

        <div class="mb-8">
            <h2 class="text-2xl font-bold text-ink">Track your ticket</h2>
            <p class="mt-1 text-muted text-sm">Enter your ticket reference and email to check its status</p>
        </div>

        <div
            v-if="flash.success"
            class="mb-5 rounded-lg border border-ok/30 bg-ok/10 px-4 py-3 text-sm text-ok"
        >
            {{ flash.success }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <label for="reference_id" class="block text-sm font-medium text-body mb-1.5">Ticket reference</label>
                <input
                    id="reference_id"
                    v-model="form.reference_id"
                    type="text"
                    required
                    autofocus
                    placeholder="TKT-00001"
                    class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    :class="{ 'border-danger focus:border-danger focus:ring-danger/20': form.errors.reference_id }"
                />
                <InputError :message="form.errors.reference_id" class="mt-1.5" />
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-body mb-1.5">Email address</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    placeholder="you@example.com"
                    class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    :class="{ 'border-danger focus:border-danger focus:ring-danger/20': form.errors.email }"
                />
                <InputError :message="form.errors.email" class="mt-1.5" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full flex items-center justify-center gap-2 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-on-accent shadow-xs transition hover:bg-accent-strong focus:outline-hidden focus:ring-2 focus:ring-accent focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed"
            >
                <svg v-if="form.processing" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                {{ form.processing ? 'Looking up…' : 'View ticket' }}
            </button>
        </form>

        <div class="mt-6 text-center">
            <button
                v-if="!showResend"
                type="button"
                class="text-sm font-medium text-accent-ink hover:underline"
                @click="showResend = true"
            >
                Forgot your reference number?
            </button>

            <form v-else @submit.prevent="submitResend" class="rounded-lg border border-line bg-raised p-4 text-left">
                <label for="resend_email" class="block text-sm font-medium text-body mb-1.5">
                    Email us your reference number
                </label>
                <p class="mb-2 text-xs text-muted">
                    Enter the email you used when submitting the ticket and we'll send you the reference.
                </p>
                <div class="flex gap-2">
                    <input
                        id="resend_email"
                        v-model="resendForm.email"
                        type="email"
                        required
                        placeholder="you@example.com"
                        class="block w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    />
                    <button
                        type="submit"
                        :disabled="resendForm.processing"
                        class="shrink-0 rounded-lg bg-accent px-4 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong disabled:opacity-60"
                    >
                        Send
                    </button>
                </div>
                <InputError :message="resendForm.errors.email" class="mt-1.5" />
            </form>
        </div>
    </GuestLayout>
</template>
