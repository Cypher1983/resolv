<script setup>
import { Link } from '@inertiajs/vue3';
import AppFooter from '@/Components/AppFooter.vue';
</script>

<template>
	<div class="min-h-screen bg-slate-50">
		<header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur-sm">
			<div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
				<Link :href="route('home')" class="flex items-center gap-3">
					<div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600 shadow-sm shadow-blue-700/50">
						<svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5">
							<path d="M4 5h8a3 3 0 0 1 0 6H10.5l3.5 4.5H11L8 11H6.5v4.5H4V5z" fill="white" />
						</svg>
					</div>
					<span class="text-lg font-bold tracking-tight text-slate-900">Resolv</span>
				</Link>

				<nav class="flex items-center gap-4 text-sm font-medium">
					<Link :href="route('home')" class="hidden text-slate-600 transition hover:text-slate-900 sm:inline">Submit a ticket</Link>
					<Link :href="route('track.create')" class="text-slate-600 transition hover:text-slate-900">Track ticket</Link>
					<Link :href="route('help')" class="text-slate-600 transition hover:text-slate-900">Help</Link>
					<Link :href="route('login')" class="rounded-lg bg-slate-900 px-3 py-1.5 text-white shadow-xs transition hover:bg-slate-800">Sign in</Link>
				</nav>
			</div>
		</header>

		<div v-if="$slots.header" class="border-b border-slate-200 bg-white">
			<div class="mx-auto max-w-7xl px-6 py-4 text-base font-semibold text-slate-800">
				<slot name="header" />
			</div>
		</div>

		<main><slot /></main>

		<AppFooter class="mx-auto max-w-7xl px-6 py-6 text-center" />
	</div>
</template>
