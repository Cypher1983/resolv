<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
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
            <div class="mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-slate-900">Thanks for your feedback</h2>
            <p class="mt-1 text-slate-500 text-sm">
                You rated ticket {{ ticket.reference_id }}
                <span v-if="rating">{{ rating }} out of 5 stars</span>.
            </p>
            <a :href="trackUrl" class="mt-4 inline-block text-sm font-medium text-blue-600 hover:underline">
                Back to your ticket
            </a>
        </template>

        <template v-else>
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-slate-900">How did we do?</h2>
                <p class="mt-1 text-slate-500 text-sm">
                    Ticket {{ ticket.reference_id }} — {{ ticket.subject }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Your rating</label>
                    <div class="flex gap-1">
                        <button
                            v-for="star in 5"
                            :key="star"
                            type="button"
                            @click="rate(star)"
                            class="transition"
                            :class="star <= form.rating ? 'text-amber-400' : 'text-slate-300 hover:text-amber-300'"
                        >
                            <svg class="h-9 w-9" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.951.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 00-.363 1.118l1.286 3.957c.3.922-.755 1.688-1.538 1.118l-3.367-2.445a1 1 0 00-1.176 0l-3.367 2.445c-.783.57-1.838-.196-1.538-1.118l1.286-3.957a1 1 0 00-.363-1.118L2.062 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z" />
                            </svg>
                        </button>
                    </div>
                    <p v-if="form.errors.rating" class="mt-1.5 text-sm text-rose-600">{{ form.errors.rating }}</p>
                </div>

                <div>
                    <label for="comment" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Anything you'd like to add? <span class="text-slate-400">(optional)</span>
                    </label>
                    <textarea
                        id="comment"
                        v-model="form.comment"
                        rows="4"
                        placeholder="Tell us more about your experience..."
                        class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-xs transition focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    ></textarea>
                    <p v-if="form.errors.comment" class="mt-1.5 text-sm text-rose-600">{{ form.errors.comment }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || !form.rating"
                    class="w-full flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-700 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed"
                >
                    <svg v-if="form.processing" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                    </svg>
                    {{ form.processing ? 'Submitting…' : 'Submit feedback' }}
                </button>
            </form>

            <a :href="trackUrl" class="mt-4 inline-block text-sm font-medium text-slate-500 hover:text-slate-700 hover:underline">
                ← Back to your ticket
            </a>
        </template>
    </GuestLayout>
</template>
