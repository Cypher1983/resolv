<script setup>
import { ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    customer: { type: Object, default: null },
});

const emit = defineEmits(['close']);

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

const form = useForm({ ...emptyForm });

const activeTab = ref('information');

const fillFrom = (customer) => {
    if (!customer) {
        form.defaults({ ...emptyForm });
        form.reset();
        return;
    }

    form.defaults({
        type: customer.type,
        name: customer.name,
        email: customer.email || '',
        phone: customer.phone || '',
        address: customer.address || '',
        notes: customer.notes || '',
        contact_person: customer.contact_person || '',
        registration_number: customer.registration_number || '',
        vat_number: customer.vat_number || '',
        id_number: customer.id_number || '',
        is_active: !!customer.is_active,
    });
    form.reset();
};

watch(
    () => props.show,
    (show) => {
        if (show) {
            activeTab.value = 'information';
            form.clearErrors();
            fillFrom(props.customer);
        }
    },
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    if (props.customer) {
        form.put(route('admin.customers.update', props.customer.id), {
            onSuccess: () => close(),
        });
    } else {
        form.post(route('admin.customers.store'), {
            onSuccess: () => close(),
        });
    }
};
</script>

<template>
    <Modal :show="show" max-width="2xl" @close="close">
        <form @submit.prevent="submit" class="p-6">
            <h3 class="text-lg font-semibold text-slate-800">
                {{ customer ? 'Edit Customer' : 'Add Customer' }}
            </h3>

            <div class="mt-4 flex gap-4 border-b border-slate-200">
                <button
                    type="button"
                    @click="activeTab = 'information'"
                    class="border-b-2 px-1 pb-2 text-sm font-medium"
                    :class="activeTab === 'information' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                >
                    Information
                </button>
                <button
                    type="button"
                    @click="activeTab = 'notes'"
                    class="border-b-2 px-1 pb-2 text-sm font-medium"
                    :class="activeTab === 'notes' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                >
                    Notes
                </button>
            </div>

            <div v-show="activeTab === 'information'" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Type</label>
                    <select v-model="form.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="individual">Individual</option>
                        <option value="company">Company</option>
                    </select>
                    <InputError :message="form.errors.type" />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                    <input v-model="form.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    <InputError :message="form.errors.name" />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input v-model="form.email" type="email" placeholder="Email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    <InputError :message="form.errors.email" />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Phone</label>
                    <input v-model="form.phone" type="text" placeholder="Phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    <InputError :message="form.errors.phone" />
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Address</label>
                    <textarea v-model="form.address" rows="2" placeholder="Address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <InputError :message="form.errors.address" />
                </div>

                <template v-if="form.type === 'company'">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Contact person</label>
                        <input v-model="form.contact_person" type="text" placeholder="Contact person" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="form.errors.contact_person" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Registration number</label>
                        <input v-model="form.registration_number" type="text" placeholder="Registration number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="form.errors.registration_number" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">VAT number</label>
                        <input v-model="form.vat_number" type="text" placeholder="VAT number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="form.errors.vat_number" />
                    </div>
                </template>
                <template v-else>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">ID / passport number</label>
                        <input v-model="form.id_number" type="text" placeholder="ID / passport number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="form.errors.id_number" />
                    </div>
                </template>
            </div>

            <div v-show="activeTab === 'notes'" class="mt-4">
                <label class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                <textarea v-model="form.notes" rows="8" placeholder="Notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                <InputError :message="form.errors.notes" />
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-slate-200 pt-4">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                    Active
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="close" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                        Cancel
                    </button>
                    <button :disabled="form.processing" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        {{ customer ? 'Save' : 'Create' }}
                    </button>
                </div>
            </div>
        </form>
    </Modal>
</template>
