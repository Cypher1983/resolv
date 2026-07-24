<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, router } from '@inertiajs/vue3';

defineProps({
    customers: { type: Array, required: true },
});

const emptyForm = {
    type: 'individual',
    name: '',
    email: '',
    phone: '',
    address: '',
    notes: '',
    contact_person: '',
    registration_number: '',
    vat_number: '',
    id_number: '',
    is_active: true,
};

const createForm = useForm({ ...emptyForm });

const editForm = useForm({ id: null, ...emptyForm });

const createCustomer = () => {
    createForm.post(route('admin.customers.store'), {
        onSuccess: () => createForm.reset(),
    });
};

const startEdit = (customer) => {
    editForm.id = customer.id;
    editForm.type = customer.type;
    editForm.name = customer.name;
    editForm.email = customer.email || '';
    editForm.phone = customer.phone || '';
    editForm.address = customer.address || '';
    editForm.notes = customer.notes || '';
    editForm.contact_person = customer.contact_person || '';
    editForm.registration_number = customer.registration_number || '';
    editForm.vat_number = customer.vat_number || '';
    editForm.id_number = customer.id_number || '';
    editForm.is_active = !!customer.is_active;
};

const updateCustomer = () => {
    editForm.put(route('admin.customers.update', editForm.id));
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

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-4 xl:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-800">Customers</h3>
                <div class="grid gap-3 sm:grid-cols-2">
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
                            <button @click="startEdit(customer)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                            <button @click="deleteCustomer(customer.id)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Add Customer</h3>
                    <form @submit.prevent="createCustomer" class="space-y-3">
                        <select v-model="createForm.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="individual">Individual</option>
                            <option value="company">Company</option>
                        </select>
                        <InputError :message="createForm.errors.type" />
                        <input v-model="createForm.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.name" />
                        <input v-model="createForm.email" type="email" placeholder="Email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.email" />
                        <input v-model="createForm.phone" type="text" placeholder="Phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.phone" />
                        <textarea v-model="createForm.address" rows="2" placeholder="Address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="createForm.errors.address" />

                        <template v-if="createForm.type === 'company'">
                            <input v-model="createForm.contact_person" type="text" placeholder="Contact person" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="createForm.errors.contact_person" />
                            <input v-model="createForm.registration_number" type="text" placeholder="Registration number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="createForm.errors.registration_number" />
                            <input v-model="createForm.vat_number" type="text" placeholder="VAT number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="createForm.errors.vat_number" />
                        </template>
                        <template v-else>
                            <input v-model="createForm.id_number" type="text" placeholder="ID / passport number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="createForm.errors.id_number" />
                        </template>

                        <textarea v-model="createForm.notes" rows="2" placeholder="Notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="createForm.errors.notes" />
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input v-model="createForm.is_active" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                            Active
                        </label>
                        <button :disabled="createForm.processing" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Create</button>
                    </form>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Edit Selected</h3>
                    <form v-if="editForm.id" @submit.prevent="updateCustomer" class="space-y-3">
                        <select v-model="editForm.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="individual">Individual</option>
                            <option value="company">Company</option>
                        </select>
                        <InputError :message="editForm.errors.type" />
                        <input v-model="editForm.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.name" />
                        <input v-model="editForm.email" type="email" placeholder="Email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.email" />
                        <input v-model="editForm.phone" type="text" placeholder="Phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.phone" />
                        <textarea v-model="editForm.address" rows="2" placeholder="Address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="editForm.errors.address" />

                        <template v-if="editForm.type === 'company'">
                            <input v-model="editForm.contact_person" type="text" placeholder="Contact person" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="editForm.errors.contact_person" />
                            <input v-model="editForm.registration_number" type="text" placeholder="Registration number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="editForm.errors.registration_number" />
                            <input v-model="editForm.vat_number" type="text" placeholder="VAT number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="editForm.errors.vat_number" />
                        </template>
                        <template v-else>
                            <input v-model="editForm.id_number" type="text" placeholder="ID / passport number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                            <InputError :message="editForm.errors.id_number" />
                        </template>

                        <textarea v-model="editForm.notes" rows="2" placeholder="Notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <InputError :message="editForm.errors.notes" />
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input v-model="editForm.is_active" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                            Active
                        </label>
                        <button :disabled="editForm.processing" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Save</button>
                    </form>
                    <p v-else class="text-sm text-slate-500">Select an entry to edit.</p>
                </section>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
