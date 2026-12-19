<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    team: { type: Object, default: null },
    customers: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const emptyForm = {
    name: '',
    color: '#2563EB',
    description: '',
    customer_ids: [],
    lead_ids: [],
};

const form = useForm({ ...emptyForm });

const fillFrom = (team) => {
    if (!team) {
        form.defaults({ ...emptyForm });
        form.reset();
        return;
    }

    form.defaults({
        name: team.name,
        color: team.color,
        description: team.description || '',
        customer_ids: (team.customers || []).map((customer) => customer.id),
        lead_ids: (team.users || []).filter((member) => member.pivot?.is_lead).map((member) => member.id),
    });
    form.reset();
};

watch(
    () => props.show,
    (show) => {
        if (show) {
            form.clearErrors();
            fillFrom(props.team);
        }
    },
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    if (props.team) {
        form.put(route('admin.teams.update', props.team.id), {
            onSuccess: () => close(),
        });
    } else {
        form.post(route('admin.teams.store'), {
            onSuccess: () => close(),
        });
    }
};
</script>

<template>
    <Modal :show="show" max-width="lg" @close="close">
        <form @submit.prevent="submit" class="p-6 space-y-3">
            <h3 class="text-lg font-semibold text-slate-800">
                {{ team ? 'Edit Team' : 'Add Team' }}
            </h3>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                <input v-model="form.name" type="text" placeholder="Team name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <InputError :message="form.errors.name" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Color</label>
                <input v-model="form.color" type="color" class="h-10 w-full rounded-lg border border-slate-300 px-2 py-1" />
                <InputError :message="form.errors.color" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Description</label>
                <textarea v-model="form.description" rows="3" placeholder="What this team handles" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                <InputError :message="form.errors.description" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Linked customers</label>
                <p class="mb-2 text-xs text-slate-500">When a ticket is linked to one of these customers, every user on this team is notified by email.</p>
                <div class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-slate-300 p-2">
                    <label v-for="customer in customers" :key="customer.id" class="flex items-center gap-2 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            :value="customer.id"
                            v-model="form.customer_ids"
                            class="rounded-sm border-slate-300 text-blue-600"
                        />
                        {{ customer.name }}
                    </label>
                    <p v-if="!customers.length" class="text-sm text-slate-500">No customers yet.</p>
                </div>
                <InputError :message="form.errors.customer_ids" />
            </div>

            <div v-if="team">
                <label class="mb-1 block text-sm font-medium text-slate-700">Team leads</label>
                <p class="mb-2 text-xs text-slate-500">Leads are told when a ticket breaches its SLA, a reminder is ignored or a ticket stays unassigned. Without a lead, admins are told.</p>
                <div v-if="team.users?.length" class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-slate-300 p-2">
                    <label v-for="member in team.users" :key="member.id" class="flex items-center gap-2 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            :value="member.id"
                            v-model="form.lead_ids"
                            class="rounded-sm border-slate-300 text-blue-600"
                        />
                        {{ member.name }}
                    </label>
                </div>
                <p v-else class="text-sm text-slate-500">Add members on the Users page first.</p>
                <InputError :message="form.errors.lead_ids || form.errors['lead_ids.0']" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    {{ team ? 'Save' : 'Create' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
