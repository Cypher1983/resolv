<script setup>
import { computed, nextTick, onMounted } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import HelpFigure from '@/Components/Help/HelpFigure.vue';
import { sections } from './content.js';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const ctx = computed(() => {
	const permissions = user.value?.permissions ?? [];

	return {
		user: user.value,
		isStaff: ['admin', 'agent'].includes(user.value?.role),
		can: (permission) => permissions.includes(permission),
	};
});

const visibleSections = computed(() => sections.filter((section) => section.show(ctx.value)));

const layout = computed(() => (user.value ? AuthenticatedLayout : PublicLayout));

const imageUrl = (file) => `/images/help/${file}`;

// The app layout scrolls an inner panel rather than the window, so the browser does not jump to
// a #section in the URL on load. Do it ourselves, so links like /help#reports open at that section.
onMounted(async () => {
	const id = decodeURIComponent(window.location.hash.slice(1));
	if (!id) return;

	await nextTick();
	document.getElementById(id)?.scrollIntoView();
});
</script>

<template>
	<Head title="Help" />

	<component :is="layout">
		<template #header>Help</template>

		<div class="mx-auto flex max-w-7xl gap-10 px-6 py-8">
			<!-- Section index -->
			<aside class="hidden w-56 shrink-0 lg:block">
				<nav class="sticky top-8 space-y-1 text-sm" aria-label="Help sections">
					<p class="mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-500">On this page</p>
					<a
						v-for="section in visibleSections"
						:key="section.id"
						:href="`#${section.id}`"
						class="block rounded-lg px-3 py-1.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
					>
						{{ section.title }}
					</a>
				</nav>
			</aside>

			<!-- Content -->
			<article class="min-w-0 max-w-3xl flex-1">
				<div v-if="!user" class="mb-8 rounded-xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm text-blue-800">
					You are not signed in, so this page shows help for using Resolv without an account.
					<Link :href="route('login')" class="font-semibold underline">Sign in</Link>
					to see help for your account as well.
				</div>

				<section
					v-for="section in visibleSections"
					:id="section.id"
					:key="section.id"
					class="mb-12 scroll-mt-8"
				>
					<h2 class="mb-4 border-b border-slate-200 pb-2 text-xl font-bold text-slate-900">
						<a :href="`#${section.id}`" class="hover:text-blue-700">{{ section.title }}</a>
					</h2>

					<template v-for="(block, index) in section.blocks" :key="index">
						<h3 v-if="block.h" class="mb-2 mt-6 text-base font-semibold text-slate-800">{{ block.h }}</h3>
						<p v-else-if="block.p" class="mb-3 text-sm leading-relaxed text-slate-700">{{ block.p }}</p>
						<ul v-else-if="block.list" class="mb-3 list-disc space-y-1 pl-5 text-sm leading-relaxed text-slate-700">
							<li v-for="item in block.list" :key="item">{{ item }}</li>
						</ul>
						<ol v-else-if="block.steps" class="mb-3 list-decimal space-y-1 pl-5 text-sm leading-relaxed text-slate-700">
							<li v-for="step in block.steps" :key="step">{{ step }}</li>
						</ol>
						<p v-else-if="block.tip" class="mb-3 rounded-lg border-l-4 border-amber-400 bg-amber-50 px-4 py-3 text-sm text-amber-900">
							{{ block.tip }}
						</p>
						<HelpFigure v-else-if="block.img" :src="imageUrl(block.img)" :caption="block.caption" />
					</template>
				</section>
			</article>
		</div>
	</component>
</template>
