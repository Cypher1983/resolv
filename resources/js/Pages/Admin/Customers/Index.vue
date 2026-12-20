<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CustomerFormModal from '@/Components/CustomerFormModal.vue';
import MonthlyReportModal from '@/Components/MonthlyReportModal.vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    customers: { type: Array, required: true },
    priorities: { type: Array, default: () => [] },
    applications: { type: Array, default: () => [] },
});

const showModal = ref(false);
const editingCustomer = ref(null);

const openCreate = () => {
    editingCustomer.value = null;
    showModal.value = true;
};

const openEdit = (customer) => {
    editingCustomer.value = customer;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
};

// Track by id so the modal shows fresh history after a send reloads the page props.
const reportingId = ref(null);
const reportingCustomer = computed(() => props.customers.find((c) => c.id === reportingId.value) ?? null);

const lastReport = (customer) => customer.monthly_reports?.[0] ?? null;
const shortDate = (value) => new Date(value).toLocaleDateString(undefined, { day: 'numeric', month: 'short' });

const deleteCustomer = (id) => {
    if (confirm('Delete this customer?')) {
        router.delete(route('admin.customers.destroy', id));
    }
};
</script>

<template>
    <Head title="Admin Customers" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-ink">Admin • Customers</h2>
        </template>

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-line bg-surface p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-ink">Customers</h3>
                    <button @click="openCreate" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                        Add Customer
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Type</th>
                                <th class="px-3 py-2">Contact</th>
                                <th class="px-3 py-2">Details</th>
                                <th class="px-3 py-2">Systems</th>
                                <th class="px-3 py-2">Monthly report</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="customer in customers" :key="customer.id" class="text-body">
                                <td class="px-3 py-2 font-medium text-ink">{{ customer.name }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-sm px-2 py-0.5 text-[10px] font-semibold uppercase" :class="customer.type === 'company' ? 'bg-violet/10 text-violet' : 'bg-info/10 text-info'">
                                        {{ customer.type }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">{{ customer.email || 'No email' }} • {{ customer.phone || 'No phone' }}</td>
                                <td class="px-3 py-2 text-xs text-muted">
                                    <span v-if="customer.type === 'company'">
                                        {{ customer.contact_person || 'No contact person' }} • Reg: {{ customer.registration_number || '-' }} • VAT: {{ customer.vat_number || '-' }}
                                    </span>
                                    <span v-else>ID: {{ customer.id_number || '-' }}</span>
                                </td>
                                <td class="px-3 py-2 text-xs text-muted">
                                    {{ customer.applications?.length ? customer.applications.map((a) => a.name).join(', ') : 'None' }}
                                </td>
                                <td class="px-3 py-2 text-xs">
                                    <p :class="customer.monthly_report_enabled ? 'text-body' : 'text-muted'">
                                        {{ customer.monthly_report_enabled ? `Day ${customer.monthly_report_day}` : 'Off' }}
                                    </p>
                                    <p v-if="lastReport(customer)?.sent_at" class="text-muted">Last sent {{ shortDate(lastReport(customer).sent_at) }}</p>
                                    <p v-else-if="lastReport(customer)?.failed_at" class="text-danger">Last send failed</p>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="rounded-sm px-2 py-1 text-xs" :class="customer.is_active ? 'bg-ok/10 text-ok' : 'bg-raised text-body'">
                                        {{ customer.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="w-px whitespace-nowrap px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="reportingId = customer.id" class="rounded-sm border border-line-strong px-2 py-1 text-xs hover:bg-raised">Report</button>
                                        <button @click="openEdit(customer)" class="rounded-sm border border-line-strong px-2 py-1 text-xs hover:bg-raised">Edit</button>
                                        <button @click="deleteCustomer(customer.id)" class="rounded-sm border border-danger/40 px-2 py-1 text-xs text-danger hover:bg-danger/10">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <CustomerFormModal :show="showModal" :customer="editingCustomer" :priorities="priorities" :applications="applications" @close="closeModal" />
        <MonthlyReportModal :show="reportingId !== null" :customer="reportingCustomer" @close="reportingId = null" />
    </AuthenticatedLayout>
</template>
