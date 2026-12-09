<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const version = computed(() => usePage().props.appVersion);
</script>

<template>
	<footer class="text-xs text-slate-400">
		Resolv<span v-if="version"> v{{ version }}</span>
	</footer>
</template>
