<script setup>
import { Link } from '@inertiajs/vue3';
import AppFooter from '@/Components/AppFooter.vue';
</script>

<template>
	<div class="min-h-screen bg-canvas">
		<header class="sticky top-0 z-20 border-b border-line bg-surface/90 backdrop-blur-sm">
			<div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
				<Link :href="route('home')" class="flex items-center gap-3">
					<div class="flex h-8 w-8 items-center justify-center rounded-lg bg-accent shadow-sm">
						<svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5">
							<path d="M4 5h8a3 3 0 0 1 0 6H10.5l3.5 4.5H11L8 11H6.5v4.5H4V5z" fill="currentColor" class="text-on-accent" />
						</svg>
					</div>
					<span class="text-lg font-bold tracking-tight text-ink">Resolv</span>
				</Link>

				<nav class="flex items-center gap-4 text-sm font-medium">
					<Link :href="route('home')" class="hidden text-muted transition hover:text-ink sm:inline">Submit a ticket</Link>
					<Link :href="route('track.create')" class="text-muted transition hover:text-ink">Track ticket</Link>
					<Link :href="route('help')" class="text-muted transition hover:text-ink">Help</Link>
					<Link :href="route('login')" class="rounded-lg bg-accent px-3 py-1.5 text-on-accent shadow-xs transition hover:bg-accent-strong">Sign in</Link>
				</nav>
			</div>
		</header>

		<div v-if="$slots.header" class="border-b border-line bg-surface">
			<div class="mx-auto max-w-7xl px-6 py-4 text-base font-semibold text-ink">
				<slot name="header" />
			</div>
		</div>

		<main><slot /></main>

		<AppFooter class="mx-auto max-w-7xl px-6 py-6 text-center" />
	</div>
</template>
