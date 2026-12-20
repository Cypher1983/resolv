<script setup>
import { ref, computed, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';
import AppFooter from '@/Components/AppFooter.vue';
import NavIcon from '@/Components/NavIcon.vue';
import AppAlert from '@/Components/ui/AppAlert.vue';
import CommandPalette from '@/Components/CommandPalette.vue';
import ToastHost from '@/Components/ui/ToastHost.vue';
import { useToast } from '@/Components/ui/useToast';
import { useCommandPalette } from '@/composables/useCommandPalette';
import { useNavigation } from '@/composables/useNavigation';

const page = usePage();
const { user, initials, navigation, adminNavigation } = useNavigation();
const testingMode = computed(() => page.props.testingMode);
const sidebarOpen = ref(false);
const { openPalette } = useCommandPalette();

// Flash messages arrive with the page that follows a save; show them as toasts.
const toast = useToast();
watch(
	() => page.props.flash,
	(flash) => {
		if (flash?.success) toast.success(flash.success);
		if (flash?.error) toast.error(flash.error);
	},
	{ immediate: true },
);

const logout = () => router.post(route('logout'));
</script>

<template>
	<div class="flex h-screen overflow-hidden bg-canvas">
		<!-- Mobile overlay -->
		<div v-if="sidebarOpen" class="fixed inset-0 z-20 bg-slate-900/60 lg:hidden" @click="sidebarOpen = false"></div>

		<!-- Sidebar -->
		<aside
			class="fixed inset-y-0 left-0 z-30 flex w-64 flex-col bg-sidebar transition-transform duration-200 lg:static lg:translate-x-0"
			:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
		>
			<div class="flex h-16 shrink-0 items-center gap-3 px-5 border-b border-white/10">
				<div class="flex items-center justify-center w-8 h-8 rounded-lg bg-accent shadow-sm">
					<svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5">
						<path d="M4 5h8a3 3 0 0 1 0 6H10.5l3.5 4.5H11L8 11H6.5v4.5H4V5z" fill="currentColor" class="text-on-accent"/>
					</svg>
				</div>
				<span class="text-lg font-bold text-white tracking-tight">Resolv</span>
			</div>

			<nav class="flex-1 overflow-y-auto px-3 py-4 space-y-0.5">
				<Link
					v-for="item in navigation"
					:key="item.label"
					:href="item.href"
					class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
					:class="item.active ? 'bg-teal-400/15 text-teal-300' : 'text-slate-400 hover:bg-white/5 hover:text-white'"
				>
					<NavIcon :name="item.icon" />
					{{ item.label }}
				</Link>

				<template v-if="adminNavigation.length">
					<div class="my-3 border-t border-white/10"></div>
					<p class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-500">Admin</p>
					<Link
						v-for="item in adminNavigation"
						:key="item.label"
						:href="item.href"
						class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
						:class="item.active ? 'bg-teal-400/15 text-teal-300' : 'text-slate-400 hover:bg-white/5 hover:text-white'"
					>
						<NavIcon :name="item.icon" />
						{{ item.label }}
					</Link>
				</template>
			</nav>

			<div class="border-t border-white/10 p-3">
				<div class="flex items-center gap-3 rounded-lg px-2 py-2">
					<div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-on-accent">{{ initials }}</div>
					<div class="flex-1 min-w-0">
						<p class="truncate text-sm font-medium text-white">{{ user?.name }}</p>
						<p class="truncate text-xs text-slate-400 capitalize">{{ user?.role }}</p>
					</div>
					<button @click="logout" title="Sign out" class="text-slate-400 hover:text-white transition-colors p-1 rounded-sm">
						<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/>
						</svg>
					</button>
				</div>
			</div>
		</aside>

		<!-- Main area -->
		<div class="flex flex-1 flex-col min-w-0 overflow-hidden">
			<header class="flex min-h-16 shrink-0 items-center gap-4 border-b border-line bg-surface px-6 py-2">
				<button class="lg:hidden text-muted hover:text-ink" aria-label="Open menu" @click="sidebarOpen = !sidebarOpen">
					<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
					</svg>
				</button>
				<div class="min-w-0 flex-1 text-ink font-semibold text-base [&_h2]:text-lg sm:[&_h2]:text-xl"><slot name="header" /></div>
				<button type="button" class="hidden items-center gap-2 rounded-md border border-line bg-raised px-2.5 py-1 text-xs text-muted hover:text-ink sm:flex" @click="openPalette">
					Search pages <kbd class="rounded border border-line-strong px-1 font-sans">Ctrl K</kbd>
				</button>
				<NotificationBell />
				<Link :href="route('profile.edit')" class="flex h-7 w-7 items-center justify-center rounded-full bg-accent text-xs font-bold text-on-accent hover:ring-2 hover:ring-accent/40 transition">
					{{ initials }}
				</Link>
			</header>

			<AppAlert v-if="testingMode" tone="warn" class="mx-6 mt-4">
				<strong>Testing mode is on.</strong>
				<template v-if="testingMode.recipients">
					Emails go only to {{ testingMode.recipients.join(', ') || 'nobody (no test addresses set)' }}; in-app notifications are off.
					<Link :href="route('admin.testing.index')" class="font-medium underline">Testing settings</Link>
				</template>
				<template v-else>No user or customer is emailed or notified.</template>
			</AppAlert>

			<main class="flex-1 overflow-y-auto"><slot /></main>

			<AppFooter class="border-t border-line bg-surface px-6 py-2 text-right" />
		</div>
		<CommandPalette />
		<ToastHost />
	</div>
</template>
