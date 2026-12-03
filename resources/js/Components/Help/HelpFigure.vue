<script setup>
import { ref } from 'vue';

defineProps({
	src: { type: String, required: true },
	caption: { type: String, required: true },
});

const enlarged = ref(false);
</script>

<template>
	<figure class="my-5">
		<button
			type="button"
			class="block w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500"
			:title="`Enlarge: ${caption}`"
			@click="enlarged = true"
		>
			<img :src="src" :alt="caption" loading="lazy" width="1280" height="800" class="h-auto w-full" />
		</button>
		<figcaption class="mt-2 text-center text-xs text-slate-500">{{ caption }}</figcaption>

		<Teleport to="body">
			<div
				v-if="enlarged"
				class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/80 p-6"
				role="dialog"
				aria-modal="true"
				:aria-label="caption"
				@click="enlarged = false"
			>
				<img :src="src" :alt="caption" class="max-h-full max-w-full rounded-lg shadow-2xl" />
			</div>
		</Teleport>
	</figure>
</template>
