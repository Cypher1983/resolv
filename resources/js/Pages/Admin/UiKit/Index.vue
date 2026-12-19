<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppButton from '@/Components/ui/AppButton.vue';
import AppBadge from '@/Components/ui/AppBadge.vue';
import AppAlert from '@/Components/ui/AppAlert.vue';
import AppTabs from '@/Components/ui/AppTabs.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import ConfirmDialog from '@/Components/ui/ConfirmDialog.vue';
import DataTable from '@/Components/ui/DataTable.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import FormField from '@/Components/ui/FormField.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import ToastHost from '@/Components/ui/ToastHost.vue';
import { useToast } from '@/Components/ui/useToast';

const toast = useToast();
const tab = ref('open');
const tabs = [
    { key: 'open', label: 'Open', count: 12 },
    { key: 'waiting', label: 'Waiting', count: 3 },
    { key: 'closed', label: 'Closed' },
];
const showModal = ref(false);
const showConfirm = ref(false);
const columns = [
    { key: 'ref', label: 'Ref' },
    { key: 'subject', label: 'Subject' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', actions: true },
];
const rows = [
    { id: 1, ref: 'TKT-00284', subject: 'Cannot export the monthly report', status: 'Open' },
    { id: 2, ref: 'TKT-00283', subject: 'Password reset email not arriving', status: 'Waiting' },
];
const tones = ['neutral', 'accent', 'ok', 'warn', 'danger', 'info', 'violet'];
</script>

<template>
    <Head title="UI kit" />
    <AuthenticatedLayout>
        <template #header><h2 class="text-xl font-semibold leading-tight">UI kit</h2></template>
        <div class="mx-auto max-w-5xl space-y-8 p-6 text-body">
            <PageHeader title="Page header" subtitle="Title, subtitle and an actions slot.">
                <AppButton variant="secondary">Export</AppButton>
                <AppButton>New ticket</AppButton>
            </PageHeader>

            <section class="space-y-3">
                <h3 class="text-sm font-semibold text-ink">Buttons</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <AppButton>Primary</AppButton>
                    <AppButton variant="secondary">Secondary</AppButton>
                    <AppButton variant="danger">Danger</AppButton>
                    <AppButton variant="ghost">Ghost</AppButton>
                    <AppButton size="sm">Small</AppButton>
                    <AppButton loading>Saving</AppButton>
                    <AppButton disabled>Disabled</AppButton>
                </div>
            </section>

            <section class="space-y-3">
                <h3 class="text-sm font-semibold text-ink">Badges</h3>
                <div class="flex flex-wrap gap-2">
                    <AppBadge v-for="t in tones" :key="t" :tone="t" dot>{{ t }}</AppBadge>
                </div>
            </section>

            <section class="space-y-3">
                <h3 class="text-sm font-semibold text-ink">Alerts and toasts</h3>
                <AppAlert tone="ok" title="Saved">Your changes were saved.</AppAlert>
                <AppAlert tone="warn">SLA is at risk on 3 tickets.</AppAlert>
                <AppAlert tone="danger" title="Something went wrong">Try again in a moment.</AppAlert>
                <AppAlert>Plain information.</AppAlert>
                <div class="flex gap-2">
                    <AppButton variant="secondary" @click="toast.success('Ticket updated')">Success toast</AppButton>
                    <AppButton variant="secondary" @click="toast.error('Could not save')">Error toast</AppButton>
                </div>
            </section>

            <section class="space-y-3">
                <h3 class="text-sm font-semibold text-ink">Form field</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField label="Subject" hint="A short summary." required v-slot="{ id }">
                        <input :id="id" class="w-full rounded-md border border-line-strong bg-surface text-ink" />
                    </FormField>
                    <FormField label="Email" error="Enter a valid email." v-slot="{ id, invalid }">
                        <input :id="id" :aria-invalid="invalid" class="w-full rounded-md border border-danger bg-surface text-ink" />
                    </FormField>
                </div>
            </section>

            <section class="space-y-3">
                <h3 class="text-sm font-semibold text-ink">Tabs and table</h3>
                <AppTabs v-model="tab" :tabs="tabs" />
                <DataTable :columns="columns" :rows="rows">
                    <template #cell-status="{ value }"><AppBadge :tone="value === 'Open' ? 'info' : 'warn'" dot>{{ value }}</AppBadge></template>
                    <template #cell-actions><AppButton size="sm" variant="secondary">Edit</AppButton></template>
                </DataTable>
                <DataTable :columns="columns" :rows="[]">
                    <template #empty><EmptyState title="No tickets" text="Tickets that match your filters appear here."><AppButton size="sm">Clear filters</AppButton></EmptyState></template>
                </DataTable>
            </section>

            <section class="space-y-3">
                <h3 class="text-sm font-semibold text-ink">Dialogs</h3>
                <div class="flex gap-2">
                    <AppButton variant="secondary" @click="showModal = true">Open modal</AppButton>
                    <AppButton variant="danger" @click="showConfirm = true">Confirm delete</AppButton>
                </div>
            </section>

            <AppModal :show="showModal" title="Example modal" @close="showModal = false">
                <p class="text-sm">Press Escape, click outside or use the close button.</p>
                <template #footer>
                    <AppButton variant="secondary" @click="showModal = false">Cancel</AppButton>
                    <AppButton @click="showModal = false">Save</AppButton>
                </template>
            </AppModal>
            <ConfirmDialog :show="showConfirm" title="Delete this team?" message="This cannot be undone." @cancel="showConfirm = false" @confirm="showConfirm = false" />
            <ToastHost />
        </div>
    </AuthenticatedLayout>
</template>
