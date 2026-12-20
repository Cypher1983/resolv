<script setup>
import { ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    customer: { type: Object, default: null },
    priorities: { type: Array, default: () => [] },
    applications: { type: Array, default: () => [] },
    ticketId: { type: [Number, String], default: null },
    requesterName: { type: String, default: '' },
    requesterEmail: { type: String, default: '' },
    linkedCustomer: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const emptyContact = () => ({
    name: props.requesterName || '',
    email: props.requesterEmail || '',
    phone: '',
    role: '',
    is_default: true,
    can_view_all_tickets: false,
});

const emptyForm = {
    type: 'company',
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
    monthly_report_enabled: true,
    monthly_report_day: 1,
    contacts: [],
    priority_slas: [],
    application_ids: [],
};

const form = useForm({ ...emptyForm });

const activeTab = ref('information');

const buildPrioritySlas = (customer) => {
    const overrides = customer?.priority_slas || [];

    return props.priorities.map((priority) => {
        const override = overrides.find((o) => o.priority_id === priority.id);

        return {
            priority_id: priority.id,
            time_to_resolve: override ? override.time_to_resolve : null,
        };
    });
};

const fillFrom = (customer) => {
    if (!customer) {
        form.defaults({ ...emptyForm, contacts: [emptyContact()], priority_slas: buildPrioritySlas(null), application_ids: [] });
        form.reset();
        return;
    }

    const contacts = (customer.contacts || []).map((contact) => ({
        name: contact.name || '',
        email: contact.email || '',
        phone: contact.phone || '',
        role: contact.role || '',
        is_default: !!contact.is_default,
        can_view_all_tickets: !!contact.can_view_all_tickets,
    }));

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
        monthly_report_enabled: customer.monthly_report_enabled ?? true,
        monthly_report_day: customer.monthly_report_day ?? 1,
        contacts: contacts.length ? contacts : [emptyContact()],
        priority_slas: buildPrioritySlas(customer),
        application_ids: (customer.applications || []).map((application) => application.id),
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

watch(
    () => form.type,
    (type) => {
        form.clearErrors();

        if (type === 'company' && form.contacts.length === 0) {
            form.contacts.push(emptyContact());
        }

        if (type !== 'company' && activeTab.value === 'contacts') {
            activeTab.value = 'information';
        }
    },
);

const addContact = () => {
    form.contacts.push({ name: '', email: '', phone: '', role: '', is_default: false, can_view_all_tickets: false });
};

const removeContact = (index) => {
    const wasDefault = form.contacts[index].is_default;
    form.contacts.splice(index, 1);

    if (wasDefault && form.contacts.length) {
        form.contacts[0].is_default = true;
    }
};

const setDefaultContact = (index) => {
    form.contacts.forEach((contact, i) => {
        contact.is_default = i === index;
    });
};

const toggleApplication = (applicationId) => {
    const index = form.application_ids.indexOf(applicationId);

    if (index === -1) {
        form.application_ids.push(applicationId);
    } else {
        form.application_ids.splice(index, 1);
    }
};

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        priority_slas: data.priority_slas.map((row) => ({
            ...row,
            time_to_resolve: row.time_to_resolve === '' ? null : row.time_to_resolve,
        })),
        ...(props.customer ? {} : { ticket_id: props.ticketId }),
    }));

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
            <h3 class="text-lg font-semibold text-ink">
                {{ customer ? 'Edit Customer' : 'Add Customer' }}
            </h3>

            <p v-if="!customer && linkedCustomer" class="mt-3 rounded-lg border border-warn/30 bg-warn/10 px-3 py-2 text-sm text-warn">
                {{ requesterName || 'This requester' }} is currently linked to customer <strong>{{ linkedCustomer.name }}</strong>. Saving will unlink them from that customer and move them, along with all their previous tickets, to this new customer.
            </p>

            <div class="mt-4 flex gap-4 border-b border-line">
                <button
                    type="button"
                    @click="activeTab = 'information'"
                    class="border-b-2 px-1 pb-2 text-sm font-medium"
                    :class="activeTab === 'information' ? 'border-accent text-accent-ink' : 'border-transparent text-muted hover:text-body'"
                >
                    Information
                </button>
                <button
                    v-if="form.type === 'company'"
                    type="button"
                    @click="activeTab = 'contacts'"
                    class="border-b-2 px-1 pb-2 text-sm font-medium"
                    :class="activeTab === 'contacts' ? 'border-accent text-accent-ink' : 'border-transparent text-muted hover:text-body'"
                >
                    Contacts
                </button>
                <button
                    type="button"
                    @click="activeTab = 'sla'"
                    class="border-b-2 px-1 pb-2 text-sm font-medium"
                    :class="activeTab === 'sla' ? 'border-accent text-accent-ink' : 'border-transparent text-muted hover:text-body'"
                >
                    SLA
                </button>
                <button
                    type="button"
                    @click="activeTab = 'systems'"
                    class="border-b-2 px-1 pb-2 text-sm font-medium"
                    :class="activeTab === 'systems' ? 'border-accent text-accent-ink' : 'border-transparent text-muted hover:text-body'"
                >
                    Systems
                </button>
                <button
                    type="button"
                    @click="activeTab = 'notes'"
                    class="border-b-2 px-1 pb-2 text-sm font-medium"
                    :class="activeTab === 'notes' ? 'border-accent text-accent-ink' : 'border-transparent text-muted hover:text-body'"
                >
                    Notes
                </button>
            </div>

            <div v-show="activeTab === 'information'" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-body">Type</label>
                    <select v-model="form.type" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                        <option value="individual">Individual</option>
                        <option value="company">Company</option>
                    </select>
                    <InputError :message="form.errors.type" />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-body">Name</label>
                    <input v-model="form.name" type="text" placeholder="Name" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                    <InputError :message="form.errors.name" />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-body">Email</label>
                    <input v-model="form.email" type="email" placeholder="Email" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                    <InputError :message="form.errors.email" />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-body">Phone</label>
                    <input v-model="form.phone" type="text" placeholder="Phone" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                    <InputError :message="form.errors.phone" />
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-body">Address</label>
                    <textarea v-model="form.address" rows="2" placeholder="Address" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm"></textarea>
                    <InputError :message="form.errors.address" />
                </div>

                <template v-if="form.type === 'company'">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-body">Contact person</label>
                        <input v-model="form.contact_person" type="text" placeholder="Contact person" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                        <InputError :message="form.errors.contact_person" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-body">Registration number</label>
                        <input v-model="form.registration_number" type="text" placeholder="Registration number" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                        <InputError :message="form.errors.registration_number" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-body">VAT number</label>
                        <input v-model="form.vat_number" type="text" placeholder="VAT number" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                        <InputError :message="form.errors.vat_number" />
                    </div>
                </template>
                <template v-else>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-body">ID / passport number</label>
                        <input v-model="form.id_number" type="text" placeholder="ID / passport number" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                        <InputError :message="form.errors.id_number" />
                    </div>
                </template>
            </div>

            <div v-if="form.type === 'company'" v-show="activeTab === 'contacts'" class="mt-4 space-y-3">
                <div
                    v-for="(contact, index) in form.contacts"
                    :key="index"
                    class="rounded-lg border border-line p-3"
                >
                    <div class="flex items-start justify-between gap-2">
                        <label class="flex items-center gap-2 text-xs font-medium text-body">
                            <input
                                type="radio"
                                name="default_contact"
                                :checked="contact.is_default"
                                @change="setDefaultContact(index)"
                                class="border-line-strong text-accent-ink"
                            />
                            Default contact
                        </label>
                        <button
                            v-if="form.contacts.length > 1"
                            type="button"
                            @click="removeContact(index)"
                            class="text-xs font-medium text-danger hover:text-danger"
                        >
                            Remove
                        </button>
                    </div>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-body">Name</label>
                            <input v-model="contact.name" type="text" placeholder="Name" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                            <InputError :message="form.errors[`contacts.${index}.name`]" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-body">Role</label>
                            <input v-model="contact.role" type="text" placeholder="Role" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                            <InputError :message="form.errors[`contacts.${index}.role`]" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-body">Email</label>
                            <input v-model="contact.email" type="email" placeholder="Email" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                            <InputError :message="form.errors[`contacts.${index}.email`]" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-body">Phone</label>
                            <input v-model="contact.phone" type="text" placeholder="Phone" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                            <InputError :message="form.errors[`contacts.${index}.phone`]" />
                        </div>
                    </div>

                    <label class="mt-3 flex items-center gap-2 text-sm text-body">
                        <input v-model="contact.can_view_all_tickets" type="checkbox" class="rounded-sm border-line-strong text-accent-ink" />
                        Should view all tickets
                    </label>
                    <InputError :message="form.errors[`contacts.${index}.can_view_all_tickets`]" />
                </div>

                <button
                    type="button"
                    @click="addContact"
                    class="rounded-lg border border-dashed border-line-strong bg-surface text-ink px-3 py-2 text-sm font-medium text-body hover:bg-raised"
                >
                    + Add contact
                </button>
            </div>

            <div v-show="activeTab === 'sla'" class="mt-4 space-y-3">
                <p class="text-xs text-muted">Leave blank to inherit the priority's default SLA.</p>
                <div
                    v-for="(slaRow, index) in form.priority_slas"
                    :key="slaRow.priority_id"
                    class="flex items-center justify-between gap-3 rounded-lg border border-line px-3 py-2"
                >
                    <span class="text-sm font-medium text-body">{{ priorities[index]?.name }}</span>
                    <div class="flex items-center gap-2">
                        <input
                            v-model.number="slaRow.time_to_resolve"
                            type="number"
                            min="1"
                            max="8760"
                            :placeholder="`Default: ${priorities[index]?.time_to_resolve}h`"
                            class="w-36 rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm"
                        />
                        <span class="text-xs text-muted">hours</span>
                    </div>
                    <InputError :message="form.errors[`priority_slas.${index}.time_to_resolve`]" />
                </div>
            </div>

            <div v-show="activeTab === 'systems'" class="mt-4 space-y-2">
                <p class="text-xs text-muted">Select the systems this customer uses.</p>
                <label
                    v-for="application in applications"
                    :key="application.id"
                    class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm text-body"
                >
                    <input
                        type="checkbox"
                        :checked="form.application_ids.includes(application.id)"
                        @change="toggleApplication(application.id)"
                        class="rounded-sm border-line-strong text-accent-ink"
                    />
                    {{ application.name }}
                </label>
                <p v-if="!applications.length" class="text-sm text-muted">No systems have been configured yet.</p>
                <InputError :message="form.errors.application_ids" />
            </div>

            <div v-show="activeTab === 'notes'" class="mt-4">
                <label class="mb-1 block text-sm font-medium text-body">Notes</label>
                <textarea v-model="form.notes" rows="8" placeholder="Notes" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm"></textarea>
                <InputError :message="form.errors.notes" />
            </div>

            <div class="mt-4 rounded-lg border border-line p-3">
                <p class="text-sm font-medium text-body">Monthly report</p>
                <p class="mb-2 text-xs text-muted">An SLA summary and PDF of the previous month, emailed to the default contact.</p>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="flex items-center gap-2 text-sm text-body">
                        <input v-model="form.monthly_report_enabled" type="checkbox" class="rounded-sm border-line-strong text-accent-ink" />
                        Send monthly report
                    </label>
                    <label class="flex items-center gap-2 text-sm text-body">
                        Send on day
                        <select v-model.number="form.monthly_report_day" :disabled="!form.monthly_report_enabled" class="rounded-lg border border-line-strong px-2 py-1 text-sm disabled:bg-raised disabled:text-muted">
                            <option v-for="day in 28" :key="day" :value="day">{{ day }}</option>
                        </select>
                        of each month
                    </label>
                </div>
                <InputError :message="form.errors.monthly_report_day" />
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-line pt-4">
                <label class="flex items-center gap-2 text-sm text-body">
                    <input v-model="form.is_active" type="checkbox" class="rounded-sm border-line-strong text-accent-ink" />
                    Active
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="close" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm hover:bg-raised">
                        Cancel
                    </button>
                    <button :disabled="form.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                        {{ customer ? 'Save' : 'Create' }}
                    </button>
                </div>
            </div>
        </form>
    </Modal>
</template>
