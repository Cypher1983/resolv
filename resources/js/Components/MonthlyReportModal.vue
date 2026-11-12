<script setup>
import { computed, ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import { router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    customer: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const lastMonth = () => {
    const date = new Date();
    date.setDate(1);
    date.setMonth(date.getMonth() - 1);
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
};

const thisMonth = () => {
    const date = new Date();
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
};

const month = ref(lastMonth());
const sending = ref(false);

watch(() => props.show, (show) => {
    if (show) month.value = lastMonth();
});

const canSend = computed(() => (usePage().props.auth?.user?.permissions ?? []).includes('customers.update'));

const recipient = computed(() => {
    const contact = props.customer?.contacts?.find((c) => c.is_default && c.email);
    if (contact) return `${contact.name || contact.email} <${contact.email}>`;
    return props.customer?.email || null;
});

const previewUrl = computed(() => (props.customer ? route('admin.customers.monthly-report.preview', { customer: props.customer.id, month: month.value }) : '#'));

const send = () => {
    if (!confirm(`Email the ${month.value} report to ${recipient.value}?`)) return;

    sending.value = true;
    router.post(route('admin.customers.monthly-report.send', props.customer.id), { month: month.value }, {
        preserveScroll: true,
        onFinish: () => (sending.value = false),
        onSuccess: () => emit('close'),
    });
};

const periodLabel = (period) => new Date(`${String(period).slice(0, 10)}T00:00:00`).toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
const when = (value) => (value ? new Date(value).toLocaleString() : '');
</script>

<template>
    <Modal :show="show" max-width="lg" @close="emit('close')">
        <div v-if="customer" class="space-y-4 p-6">
            <div>
                <h3 class="text-lg font-semibold text-slate-800">Monthly report · {{ customer.name }}</h3>
                <p class="text-sm text-slate-500">
                    <template v-if="customer.monthly_report_enabled">Sent automatically on day {{ customer.monthly_report_day }} of each month.</template>
                    <template v-else>Automatic sending is off for this customer.</template>
                </p>
            </div>

            <div class="rounded-lg border border-slate-200 p-3 text-sm">
                <p class="text-slate-600">
                    Recipient:
                    <span v-if="recipient" class="font-medium text-slate-900">{{ recipient }}</span>
                    <span v-else class="font-medium text-rose-700">No default contact or email address</span>
                </p>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="report-month" class="mb-1 block text-xs font-medium uppercase text-slate-500">Month</label>
                    <input id="report-month" v-model="month" type="month" :max="thisMonth()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <a :href="previewUrl" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Preview PDF</a>
                <button
                    v-if="canSend"
                    type="button"
                    @click="send"
                    :disabled="!recipient || sending"
                    class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                >
                    Send now
                </button>
            </div>

            <div>
                <h4 class="mb-2 text-xs font-medium uppercase text-slate-500">Recent sends</h4>
                <ul v-if="customer.monthly_reports?.length" class="divide-y divide-slate-100 text-sm">
                    <li v-for="entry in customer.monthly_reports" :key="entry.id" class="flex flex-wrap items-baseline justify-between gap-2 py-2">
                        <span class="font-medium text-slate-800">{{ periodLabel(entry.period) }}</span>
                        <span v-if="entry.sent_at" class="text-slate-600">
                            Sent to {{ entry.recipient_email }} · {{ when(entry.sent_at) }}<template v-if="entry.sender"> · by {{ entry.sender.name }}</template>
                        </span>
                        <span v-else-if="entry.failed_at" class="text-rose-700" :title="entry.error">Failed · {{ entry.error }}</span>
                        <span v-else class="text-slate-500">Sending…</span>
                    </li>
                </ul>
                <p v-else class="text-sm text-slate-500">No reports sent yet.</p>
            </div>

            <div class="flex justify-end">
                <button type="button" @click="emit('close')" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">Close</button>
            </div>
        </div>
    </Modal>
</template>
