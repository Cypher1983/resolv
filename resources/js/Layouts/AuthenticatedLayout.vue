<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';
import AppFooter from '@/Components/AppFooter.vue';
import NavIcon from '@/Components/NavIcon.vue';
import { useNavigation } from '@/composables/useNavigation';

const page = usePage();
const { user, initials, navigation, adminNavigation } = useNavigation();
const flash = computed(() => page.props.flash);
const testingMode = computed(() => page.props.testingMode);
const sidebarOpen = ref(false);

const logout = () => router.post(route('logout'));
</script>

<template>
	<div class="flex h-screen overflow-hidden bg-slate-50">
		<!-- Mobile overlay -->
		<div v-if="sidebarOpen" class="fixed inset-0 z-20 bg-slate-900/60 lg:hidden" @click="sidebarOpen = false"></div>

		<!-- Sidebar -->
		<aside
			class="fixed inset-y-0 left-0 z-30 flex w-64 flex-col bg-slate-900 transition-transform duration-200 lg:static lg:translate-x-0"
			:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
		>
			<div class="flex h-16 shrink-0 items-center gap-3 px-5 border-b border-slate-800">
				<div class="flex items-center justify-center w-8 h-8 rounded-lg bg-blue-600 shadow-sm shadow-blue-700/50">
					<svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5">
						<path d="M4 5h8a3 3 0 0 1 0 6H10.5l3.5 4.5H11L8 11H6.5v4.5H4V5z" fill="white"/>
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
					:class="item.active ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
				>
					<NavIcon :name="item.icon" />
					{{ item.label }}
				</Link>

				<template v-if="adminNavigation.length">
					<div class="my-3 border-t border-slate-800"></div>
					<p class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-500">Admin</p>
					<Link
						v-for="item in adminNavigation"
						:key="item.label"
						:href="item.href"
						class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
						:class="item.active ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
					>
						<NavIcon :name="item.icon" />
						{{ item.label }}
					</Link>
				</template>
			</nav>

			<div class="border-t border-slate-800 p-3">
				<div class="flex items-center gap-3 rounded-lg px-2 py-2">
					<div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">{{ initials }}</div>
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
			<header class="flex h-16 shrink-0 items-center gap-4 border-b border-slate-200 bg-white px-6">
				<button class="lg:hidden text-slate-500 hover:text-slate-700" @click="sidebarOpen = !sidebarOpen">
					<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
					</svg>
				</button>
				<div class="flex-1 text-slate-800 font-semibold text-base"><slot name="header" /></div>
				<NotificationBell />
				<Link :href="route('profile.edit')" class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white hover:ring-2 hover:ring-blue-400 transition">
					{{ initials }}
				</Link>
			</header>

			<div v-if="testingMode" role="status" class="border-b border-amber-300 bg-amber-100 px-6 py-2 text-sm text-amber-900">
				<strong>Testing mode is on.</strong>
				<template v-if="testingMode.recipients">
					Emails go only to {{ testingMode.recipients.join(', ') || 'nobody (no test addresses set)' }}; in-app notifications are off.
					<Link :href="route('admin.testing.index')" class="font-medium underline">Testing settings</Link>
				</template>
				<template v-else>No user or customer is emailed or notified.</template>
			</div>
			<div v-if="flash?.success || flash?.error" class="px-6 pt-4 space-y-2">
				<div v-if="flash?.success" class="flex items-center gap-2 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
					<svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
					{{ flash.success }}
				</div>
				<div v-if="flash?.error" class="flex items-center gap-2 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
					<svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
					{{ flash.error }}
				</div>
			</div>

			<main class="flex-1 overflow-y-auto"><slot /></main>

			<AppFooter class="border-t border-slate-200 bg-white px-6 py-2 text-right" />
		</div>
	</div>
</template>
