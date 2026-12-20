<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    user: { type: Object, default: null },
    teams: { type: Array, required: true },
    applications: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const emptyForm = {
    name: '',
    email: '',
    role: 'customer',
    team_ids: [],
    application_ids: [],
    is_available: true,
    password: '',
};

const form = useForm({ ...emptyForm });

const fillFrom = (user) => {
    if (!user) {
        form.defaults({ ...emptyForm });
        form.reset();
        return;
    }

    form.defaults({
        name: user.name,
        email: user.email,
        role: user.role,
        team_ids: (user.teams ?? []).map((team) => team.id),
        application_ids: (user.supported_applications ?? []).map((app) => app.id),
        is_available: user.is_available ?? true,
        password: '',
    });
    form.reset();
};

watch(
    () => props.show,
    (show) => {
        if (show) {
            form.clearErrors();
            fillFrom(props.user);
        }
    },
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    if (props.user) {
        form.put(route('admin.users.update', props.user.id), {
            onSuccess: () => close(),
        });
    } else {
        form.post(route('admin.users.store'), {
            onSuccess: () => close(),
        });
    }
};
</script>

<template>
    <Modal :show="show" max-width="lg" @close="close">
        <form @submit.prevent="submit" class="p-6 space-y-3">
            <h3 class="text-lg font-semibold text-ink">
                {{ user ? 'Edit User' : 'Add User' }}
            </h3>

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
                <label class="mb-1 block text-sm font-medium text-body">Role</label>
                <select v-model="form.role" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                    <option value="admin">Admin</option>
                    <option value="agent">Agent</option>
                    <option value="customer">Customer</option>
                </select>
                <InputError :message="form.errors.role" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-body">Teams</label>
                <div class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-line-strong p-2">
                    <label v-for="team in teams" :key="team.id" class="flex items-center gap-2 text-sm text-body">
                        <input type="checkbox" :value="team.id" v-model="form.team_ids" class="rounded-sm border-line-strong text-accent-ink" />
                        {{ team.name }}
                    </label>
                    <p v-if="!teams.length" class="text-sm text-muted">No teams yet.</p>
                </div>
                <InputError :message="form.errors.team_ids" />
            </div>

            <div v-if="form.role !== 'customer'">
                <label class="mb-1 block text-sm font-medium text-body">Supported applications</label>
                <p class="mb-2 text-xs text-muted">New tickets for these systems are routed to this user ahead of other team members.</p>
                <div class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-line-strong p-2">
                    <label v-for="app in applications" :key="app.id" class="flex items-center gap-2 text-sm text-body">
                        <input type="checkbox" :value="app.id" v-model="form.application_ids" class="rounded-sm border-line-strong text-accent-ink" />
                        {{ app.name }}
                    </label>
                    <p v-if="!applications.length" class="text-sm text-muted">No active applications yet.</p>
                </div>
                <InputError :message="form.errors.application_ids" />
            </div>

            <label v-if="form.role !== 'customer'" class="flex items-center gap-2 text-sm text-body">
                <input v-model="form.is_available" type="checkbox" class="rounded-sm border-line-strong text-accent-ink" />
                Available for automatic ticket assignment
            </label>

            <div>
                <label class="mb-1 block text-sm font-medium text-body">Password</label>
                <input
                    v-model="form.password"
                    type="password"
                    :placeholder="user ? 'New password (leave blank to keep current)' : 'Password'"
                    class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm"
                />
                <InputError :message="form.errors.password" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm hover:bg-raised">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                    {{ user ? 'Save' : 'Create' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
