<script setup>
import { Link } from '@inertiajs/vue3';
import AppFooter from '@/Components/AppFooter.vue';
</script>

<template>
    <div class="relative flex min-h-screen bg-slate-50">
        <!-- Persistent nav (all breakpoints, pinned top-right) -->
        <nav class="absolute right-6 top-6 z-20 flex items-center gap-4 text-sm font-medium lg:right-10 lg:top-8">
            <Link
                v-if="!route().current('home')"
                :href="route('home')"
                class="hidden text-slate-600 transition hover:text-slate-900 sm:inline"
            >
                Submit a ticket
            </Link>
            <Link
                v-if="!route().current('track.create')"
                :href="route('track.create')"
                class="text-slate-600 transition hover:text-slate-900"
            >
                Track ticket
            </Link>
            <Link
                :href="route('help')"
                class="text-slate-600 transition hover:text-slate-900"
            >
                Help
            </Link>
            <Link
                v-if="!route().current('login')"
                :href="route('login')"
                class="rounded-lg bg-slate-900 px-3 py-1.5 text-white shadow-sm transition hover:bg-slate-800"
            >
                Sign in
            </Link>
        </nav>

        <!-- Left brand panel (hidden on mobile) -->
        <div class="hidden lg:flex lg:w-1/2 xl:w-[45%] flex-col justify-between bg-slate-900 p-12 relative overflow-hidden">
            <!-- Decorative gradient blobs -->
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute bottom-0 right-0 w-80 h-80 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Logo -->
            <Link href="/" class="flex items-center gap-3 relative z-10">
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-blue-600 shadow-lg shadow-blue-600/30">
                    <svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-6 h-6">
                        <path d="M4 5h8a3 3 0 0 1 0 6H10.5l3.5 4.5H11L8 11H6.5v4.5H4V5z" fill="white"/>
                    </svg>
                </div>
                <span class="text-xl font-bold text-white tracking-tight">Resolv</span>
            </Link>

            <!-- Hero content -->
            <div class="relative z-10 space-y-8">
                <div>
                    <h1 class="text-4xl font-bold text-white leading-tight">
                        Support made<br>
                        <span class="text-blue-400">simple</span>.
                    </h1>
                    <p class="mt-4 text-slate-400 text-lg leading-relaxed">
                        Manage every customer conversation in one place. Real-time, organised, and always on.
                    </p>
                </div>

                <ul class="space-y-4">
                    <li v-for="item in features" :key="item" class="flex items-center gap-3 text-slate-300">
                        <span class="flex-shrink-0 flex items-center justify-center w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                        {{ item }}
                    </li>
                </ul>
            </div>

            <!-- Stat badges -->
            <div class="flex gap-6 relative z-10">
                <div class="text-center">
                    <div class="text-2xl font-bold text-white">98%</div>
                    <div class="text-xs text-slate-400 mt-0.5">CSAT Score</div>
                </div>
                <div class="w-px bg-slate-700"></div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-white">&lt;2h</div>
                    <div class="text-xs text-slate-400 mt-0.5">Avg Response</div>
                </div>
                <div class="w-px bg-slate-700"></div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-white">24/7</div>
                    <div class="text-xs text-slate-400 mt-0.5">Availability</div>
                </div>
            </div>
        </div>

        <!-- Right form panel -->
        <div class="flex flex-1 flex-col items-center px-6 py-8 lg:justify-center lg:px-16 lg:py-12 xl:px-24">
            <div class="w-full max-w-md">
                <!-- Mobile-only logo (desktop shows it in the brand panel instead) -->
                <Link href="/" class="mb-8 flex items-center gap-2 lg:hidden">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-600">
                        <svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5">
                            <path d="M4 5h8a3 3 0 0 1 0 6H10.5l3.5 4.5H11L8 11H6.5v4.5H4V5z" fill="white"/>
                        </svg>
                    </div>
                    <span class="text-lg font-bold text-slate-800">Resolv</span>
                </Link>

                <slot />

                <AppFooter class="mt-8 text-center" />
            </div>
        </div>
    </div>
</template>

<script>
export default {
    data() {
        return {
            features: [
                'SLA tracking with automatic escalations',
                'Detailed reporting and analytics',
            ],
        };
    },
};
</script>
