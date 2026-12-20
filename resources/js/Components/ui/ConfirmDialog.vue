<script setup>
import AppModal from './AppModal.vue';
import AppButton from './AppButton.vue';

defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, required: true },
    message: { type: String, default: null },
    confirmLabel: { type: String, default: 'Delete' },
    tone: { type: String, default: 'danger' }, // danger | primary
    loading: { type: Boolean, default: false },
});
defineEmits(['confirm', 'cancel']);
</script>

<template>
    <AppModal :show="show" :title="title" size="sm" @close="$emit('cancel')">
        <p class="text-sm text-body"><slot>{{ message }}</slot></p>
        <template #footer>
            <AppButton variant="secondary" @click="$emit('cancel')">Cancel</AppButton>
            <AppButton :variant="tone" :loading="loading" @click="$emit('confirm')">{{ confirmLabel }}</AppButton>
        </template>
    </AppModal>
</template>
