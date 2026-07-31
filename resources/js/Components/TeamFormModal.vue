<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    team: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const emptyForm = {
    name: '',
    color: '#2563EB',
    description: '',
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
