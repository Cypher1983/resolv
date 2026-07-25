<script setup>
import { watch } from 'vue';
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
    <Modal :show="show" max-width="lg" @close="close">
        <form @submit.prevent="submit" class="p-6 space-y-3">
            <h3 class="text-lg font-semibold text-slate-800">
                {{ customer ? 'Edit Customer' : 'Add Customer' }}
            </h3>

            <select v-model="form.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="individual">Individual</option>
                <option value="company">Company</option>
            </select>
            <InputError :message="form.errors.type" />

            <input v-model="form.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            <InputError :message="form.errors.name" />

            <input v-model="form.email" type="email" placeholder="Email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            <InputError :message="form.errors.email" />

            <input v-model="form.phone" type="text" placeholder="Phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            <InputError :message="form.errors.phone" />

            <textarea v-model="form.address" rows="2" placeholder="Address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            <InputError :message="form.errors.address" />

            <template v-if="form.type === 'company'">
                <input v-model="form.contact_person" type="text" placeholder="Contact person" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <InputError :message="form.errors.contact_person" />
                <input v-model="form.registration_number" type="text" placeholder="Registration number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <InputError :message="form.errors.registration_number" />
                <input v-model="form.vat_number" type="text" placeholder="VAT number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <InputError :message="form.errors.vat_number" />
            </template>
            <template v-else>
                <input v-model="form.id_number" type="text" placeholder="ID / passport number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <InputError :message="form.errors.id_number" />
            </template>

            <textarea v-model="form.notes" rows="2" placeholder="Notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            <InputError :message="form.errors.notes" />

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                Active
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    {{ customer ? 'Save' : 'Create' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
