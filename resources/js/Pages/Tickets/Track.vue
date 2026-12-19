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
            <h2 class="text-2xl font-bold text-slate-900">Track your ticket</h2>
            <p class="mt-1 text-slate-500 text-sm">Enter your ticket reference and email to check its status</p>
        </div>

        <div
            v-if="flash.success"
            class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
        >
            {{ flash.success }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <label for="reference_id" class="block text-sm font-medium text-slate-700 mb-1.5">Ticket reference</label>
                <input
                    id="reference_id"
                    v-model="form.reference_id"
                    type="text"
                    required
                    autofocus
                    placeholder="TKT-00001"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-xs transition focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    :class="{ 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20': form.errors.reference_id }"
                />
                <InputError :message="form.errors.reference_id" class="mt-1.5" />
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email address</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    placeholder="you@example.com"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-xs transition focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    :class="{ 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20': form.errors.email }"
                />
                <InputError :message="form.errors.email" class="mt-1.5" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-700 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed"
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
                class="text-sm font-medium text-blue-600 hover:underline"
                @click="showResend = true"
            >
                Forgot your reference number?
            </button>

            <form v-else @submit.prevent="submitResend" class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-left">
                <label for="resend_email" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Email us your reference number
                </label>
                <p class="mb-2 text-xs text-slate-500">
                    Enter the email you used when submitting the ticket and we'll send you the reference.
                </p>
                <div class="flex gap-2">
                    <input
                        id="resend_email"
                        v-model="resendForm.email"
                        type="email"
                        required
                        placeholder="you@example.com"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 shadow-xs transition focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    />
                    <button
                        type="submit"
                        :disabled="resendForm.processing"
                        class="shrink-0 rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-60"
                    >
                        Send
                    </button>
                </div>
                <InputError :message="resendForm.errors.email" class="mt-1.5" />
            </form>
        </div>
    </GuestLayout>
</template>
