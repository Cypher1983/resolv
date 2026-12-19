<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    ticket: { type: Object, required: true },
    submitted: { type: Boolean, default: false },
    rating: { type: Number, default: null },
    trackUrl: { type: String, required: true },
});

const form = useForm({
    rating: 0,
    comment: '',
});

const rate = (value) => {
    form.rating = value;
};

const submit = () => {
    form.post(window.location.pathname + window.location.search);
};
</script>

<template>
    <GuestLayout>
        <Head title="Rate Your Experience" />

        <template v-if="submitted">
            <div class="mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-ok/10 text-emerald-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-ink">Thanks for your feedback</h2>
            <p class="mt-1 text-muted text-sm">
                You rated ticket {{ ticket.reference_id }}
                <span v-if="rating">{{ rating }} out of 5 stars</span>.
            </p>
            <a :href="trackUrl" class="mt-4 inline-block text-sm font-medium text-accent-ink hover:underline">
                Back to your ticket
            </a>
        </template>

        <template v-else>
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-ink">How did we do?</h2>
                <p class="mt-1 text-muted text-sm">
                    Ticket {{ ticket.reference_id }} — {{ ticket.subject }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-body mb-2">Your rating</label>
                    <div class="flex gap-1">
                        <button
                            v-for="star in 5"
                            :key="star"
                            type="button"
                            @click="rate(star)"
                            class="transition"
                            :class="star <= form.rating ? 'text-warn' : 'text-line-strong hover:text-warn/70'"
                        >
                            <svg class="h-9 w-9" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.951.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 00-.363 1.118l1.286 3.957c.3.922-.755 1.688-1.538 1.118l-3.367-2.445a1 1 0 00-1.176 0l-3.367 2.445c-.783.57-1.838-.196-1.538-1.118l1.286-3.957a1 1 0 00-.363-1.118L2.062 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z" />
                            </svg>
                        </button>
                    </div>
                    <p v-if="form.errors.rating" class="mt-1.5 text-sm text-danger">{{ form.errors.rating }}</p>
                </div>

                <div>
                    <label for="comment" class="block text-sm font-medium text-body mb-1.5">
                        Anything you'd like to add? <span class="text-muted">(optional)</span>
                    </label>
                    <textarea
                        id="comment"
                        v-model="form.comment"
                        rows="4"
                        placeholder="Tell us more about your experience..."
                        class="block w-full rounded-lg border border-line-strong bg-surface px-4 py-2.5 text-sm text-ink placeholder-muted shadow-xs transition focus:border-accent focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    ></textarea>
                    <p v-if="form.errors.comment" class="mt-1.5 text-sm text-danger">{{ form.errors.comment }}</p>
                </div>

                <AppButton type="submit" class="w-full" :disabled="!form.rating" :loading="form.processing">
                    {{ form.processing ? 'Submitting…' : 'Submit feedback' }}
                </AppButton>
            </form>

            <a :href="trackUrl" class="mt-4 inline-block text-sm font-medium text-muted hover:text-body hover:underline">
                ← Back to your ticket
            </a>
        </template>
    </GuestLayout>
</template>
