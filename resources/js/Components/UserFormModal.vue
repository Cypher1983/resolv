<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    user: { type: Object, default: null },
    teams: { type: Array, required: true },
});

const emit = defineEmits(['close']);

const emptyForm = {
    name: '',
    email: '',
    role: 'customer',
    team_id: null,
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
        team_id: user.team_id ?? null,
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
            <h3 class="text-lg font-semibold text-slate-800">
                {{ user ? 'Edit User' : 'Add User' }}
            </h3>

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
                <label class="mb-1 block text-sm font-medium text-slate-700">Role</label>
                <select v-model="form.role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="admin">Admin</option>
                    <option value="agent">Agent</option>
                    <option value="customer">Customer</option>
                </select>
                <InputError :message="form.errors.role" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Team</label>
                <select v-model="form.team_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option :value="null">No team</option>
                    <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                </select>
                <InputError :message="form.errors.team_id" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                <input
                    v-model="form.password"
                    type="password"
                    :placeholder="user ? 'New password (leave blank to keep current)' : 'Password'"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                />
                <InputError :message="form.errors.password" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    {{ user ? 'Save' : 'Create' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
