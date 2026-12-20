<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: { type: Boolean },
    status: { type: String },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Sign In" />

        <div class="mb-8">
            <h2 class="text-2xl font-bold text-ink">Welcome back</h2>
            <p class="mt-1 text-muted text-sm">Sign in to your support portal</p>
        </div>

        <div
            v-if="status"
            class="mb-4 rounded-lg bg-ok/10 border border-ok/30 px-4 py-3 text-sm text-ok"
        >
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-body mb-1.5">
                    Email address
                </label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="username"
                    required
                    autofocus
                    placeholder="you@example.com"
                    class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    :class="{ 'border-danger focus:border-danger focus:ring-danger/20': form.errors.email }"
                />
                <InputError :message="form.errors.email" class="mt-1.5" />
            </div>

            <!-- Password -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-sm font-medium text-body">
                        Password
                    </label>
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs text-accent-ink hover:text-accent-ink font-medium"
                    >
                        Forgot password?
                    </Link>
                </div>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    required
                    placeholder="••••••••"
                    class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-accent/20"
                    :class="{ 'border-danger focus:border-danger focus:ring-danger/20': form.errors.password }"
                />
                <InputError :message="form.errors.password" class="mt-1.5" />
            </div>

            <!-- Remember me -->
            <div class="flex items-center gap-2">
                <input
                    id="remember"
                    v-model="form.remember"
                    type="checkbox"
                    class="h-4 w-4 rounded-sm border-line-strong text-accent-ink focus:ring-accent"
                />
                <label for="remember" class="text-sm text-body select-none cursor-pointer">
                    Keep me signed in
                </label>
            </div>

            <!-- Submit -->
            <button
                type="submit"
                :disabled="form.processing"
                class="w-full flex items-center justify-center gap-2 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-on-accent shadow-xs transition hover:bg-accent-strong focus:outline-hidden focus:ring-2 focus:ring-accent focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed"
            >
                <svg v-if="form.processing" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                {{ form.processing ? 'Signing in…' : 'Sign in' }}
            </button>
        </form>

        <p class="mt-8 text-center text-xs text-muted">
            Don't have an account?
            <Link :href="route('register')" class="text-accent-ink hover:underline font-medium">
                Create one
            </Link>
        </p>
    </GuestLayout>
</template>

