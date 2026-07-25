<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CustomerFormModal from '@/Components/CustomerFormModal.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    customers: { type: Array, required: true },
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
            <h2 class="text-xl font-semibold text-slate-800">Admin • Customers</h2>
        </template>

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Customers</h3>
                    <button @click="openCreate" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Add Customer
                    </button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div v-for="customer in customers" :key="customer.id" class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-2 flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded px-2 py-0.5 text-[10px] font-semibold uppercase" :class="customer.type === 'company' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700'">
                                        {{ customer.type }}
                                    </span>
                                    <p class="font-medium text-slate-800">{{ customer.name }}</p>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ customer.email || 'No email' }} • {{ customer.phone || 'No phone' }}</p>
                            </div>
                            <span class="rounded px-2 py-1 text-xs" :class="customer.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                                {{ customer.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                        <p v-if="customer.type === 'company'" class="mb-1 text-xs text-slate-500">
                            {{ customer.contact_person || 'No contact person' }} • Reg: {{ customer.registration_number || '-' }} • VAT: {{ customer.vat_number || '-' }}
                        </p>
                        <p v-else class="mb-1 text-xs text-slate-500">
                            ID: {{ customer.id_number || '-' }}
                        </p>
                        <p class="mb-3 text-sm text-slate-600">{{ customer.notes || 'No notes' }}</p>

                        <div class="flex gap-2">
                            <button @click="openEdit(customer)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                            <button @click="deleteCustomer(customer.id)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <CustomerFormModal :show="showModal" :customer="editingCustomer" @close="closeModal" />
    </AuthenticatedLayout>
</template>
