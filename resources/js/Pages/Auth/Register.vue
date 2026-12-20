<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Create Account" />

        <div class="mb-8">
            <h2 class="text-2xl font-bold text-ink">Create your account</h2>
            <p class="mt-1 text-muted text-sm">Start resolving customer issues today</p>
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <label for="name" class="block text-sm font-medium text-body mb-1.5">Full name</label>
                <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    autocomplete="name"
                    required
                    autofocus
                    placeholder="Jane Smith"
                    class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    :class="{ 'border-danger': form.errors.name }"
                />
                <InputError :message="form.errors.name" class="mt-1.5" />
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-body mb-1.5">Email address</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="username"
                    required
                    placeholder="you@example.com"
                    class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    :class="{ 'border-danger': form.errors.email }"
                />
                <InputError :message="form.errors.email" class="mt-1.5" />
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-body mb-1.5">Password</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    required
                    placeholder="Min. 8 characters"
                    class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    :class="{ 'border-danger': form.errors.password }"
                />
                <InputError :message="form.errors.password" class="mt-1.5" />
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-body mb-1.5">Confirm password</label>
                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                    placeholder="Repeat your password"
                    class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    :class="{ 'border-danger': form.errors.password_confirmation }"
                />
                <InputError :message="form.errors.password_confirmation" class="mt-1.5" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full flex items-center justify-center gap-2 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-on-accent shadow-xs transition hover:bg-accent-strong focus:outline-hidden focus:ring-2 focus:ring-accent focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed"
            >
                <svg v-if="form.processing" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                {{ form.processing ? 'Creating account…' : 'Create account' }}
            </button>
        </form>

        <p class="mt-8 text-center text-xs text-muted">
            Already have an account?
            <Link :href="route('login')" class="text-accent-ink hover:underline font-medium">Sign in</Link>
        </p>
    </GuestLayout>
</template>
