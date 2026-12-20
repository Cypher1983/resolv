<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';
import AppFooter from '@/Components/AppFooter.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isStaff = computed(() => ['admin', 'agent'].includes(user.value?.role));
const permissions = computed(() => user.value?.permissions || []);
const can = (permission) => permissions.value.includes(permission);
const isAdmin = computed(() => (user.value?.roles || []).includes('admin'));
const flash = computed(() => page.props.flash);
const testingMode = computed(() => page.props.testingMode);
const sidebarOpen = ref(false);

const initials = computed(() => {
	if (!user.value?.name) return '?';
	return user.value.name.split(' ').map((n) => n[0]).slice(0, 2).join('').toUpperCase();
});

const navigation = computed(() => {
	const items = [
		{ label: 'Dashboard', href: route('dashboard'), active: route().current('dashboard'), icon: 'grid' },
		{ label: 'All Tickets', href: route('tickets.index'), active: route().current('tickets.*') && !route().current('tickets.create'), icon: 'ticket', staffOnly: true },
		{ label: 'My Tickets', href: route('tickets.index'), active: route().current('tickets.*') && !route().current('tickets.create'), icon: 'ticket', customerOnly: true },
		{ label: 'New Ticket', href: route('tickets.create'), active: route().current('tickets.create'), icon: 'plus' },
		{ label: 'Reports', href: route('reports.index'), active: route().current('reports.*'), icon: 'chart', permission: 'reports.view' },
		{ label: 'Help', href: route('help'), active: route().current('help'), icon: 'help' },
	];
	return items.filter((item) => {
		if (item.staffOnly && !isStaff.value) return false;
		if (item.customerOnly && isStaff.value) return false;
		if (item.permission && !can(item.permission)) return false;
		return true;
	});
});

const adminNavigation = computed(() => {
	const items = [
		{ label: 'Users', href: route('admin.users.index'), active: route().current('admin.users.*'), icon: 'users', permission: 'users.view' },
		{ label: 'Teams', href: route('admin.teams.index'), active: route().current('admin.teams.*'), icon: 'team', permission: 'teams.view' },
		{ label: 'Categories', href: route('admin.categories.index'), active: route().current('admin.categories.*'), icon: 'tag', permission: 'categories.view' },
		{ label: 'Priorities', href: route('admin.priorities.index'), active: route().current('admin.priorities.*'), icon: 'clock', permission: 'priorities.view' },
		{ label: 'SLA & Reminders', href: route('admin.sla-settings.index'), active: route().current('admin.sla-settings.*'), icon: 'clock', permission: 'sla-settings.view' },
		{ label: 'Customers', href: route('admin.customers.index'), active: route().current('admin.customers.*'), icon: 'briefcase', permission: 'customers.view' },
		{ label: 'Systems', href: route('admin.applications.index'), active: route().current('admin.applications.*'), icon: 'stack', permission: 'applications.view' },
		{ label: 'API Keys', href: route('admin.api-keys.index'), active: route().current('admin.api-keys.*'), icon: 'key', permission: 'api-keys.view' },
		{ label: 'Roles & Permissions', href: route('admin.roles.index'), active: route().current('admin.roles.*'), icon: 'shield', permission: 'roles.view' },
		{ label: 'Testing', href: route('admin.testing.index'), active: route().current('admin.testing.*'), icon: 'beaker', adminOnly: true },
	];
	return items.filter((item) => (item.adminOnly ? isAdmin.value : can(item.permission)));
});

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
					<svg v-if="item.icon === 'grid'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
					</svg>
					<svg v-else-if="item.icon === 'ticket'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z"/>
					</svg>
					<svg v-else-if="item.icon === 'plus'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
					</svg>
					<svg v-else-if="item.icon === 'chart'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7.5 15.75v-4.5m4.5 4.5V8.25m4.5 7.5v-3"/>
					</svg>
					<svg v-else-if="item.icon === 'help'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z"/>
					</svg>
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
						<svg v-if="item.icon === 'users'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
						</svg>
						<svg v-else-if="item.icon === 'team'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.75.78 8.966 8.966 0 002.25-.285m-4.5-6.435a3.375 3.375 0 10-6.75 0 3.375 3.375 0 006.75 0zM4.5 19.5a8.962 8.962 0 0115 0M12 12.75a3.375 3.375 0 10-6.75 0 3.375 3.375 0 006.75 0z"/>
						</svg>
						<svg v-else-if="item.icon === 'tag'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/>
					</svg>
					<svg v-else-if="item.icon === 'clock'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2.25M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
					</svg>
					<svg v-else-if="item.icon === 'briefcase'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0M12 12.75h.008v.008H12v-.008z"/>
					</svg>
					<svg v-else-if="item.icon === 'stack'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M12 5.25 3.75 9.75 12 14.25l8.25-4.5L12 5.25Zm-8.25 7.5L12 17.25l8.25-4.5M3.75 15.75 12 20.25l8.25-4.5"/>
						</svg>
						<svg v-else-if="item.icon === 'bolt'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
						</svg>
						<svg v-else-if="item.icon === 'key'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/>
						</svg>
						<svg v-else-if="item.icon === 'shield'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
						</svg>
						<svg v-else-if="item.icon === 'beaker'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8 1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5"/>
						</svg>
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
