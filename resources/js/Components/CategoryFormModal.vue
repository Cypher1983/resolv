<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    category: { type: Object, default: null },
    teams: { type: Array, required: true },
});

const emit = defineEmits(['close']);

const emptyForm = {
    name: '',
    color: '#3B82F6',
    description: '',
    team_id: null,
};

const form = useForm({ ...emptyForm });

const fillFrom = (category) => {
    if (!category) {
        form.defaults({ ...emptyForm });
        form.reset();
        return;
    }

    form.defaults({
        name: category.name,
        color: category.color,
        description: category.description || '',
        team_id: category.team_id ?? null,
    });
    form.reset();
};

watch(
    () => props.show,
    (show) => {
        if (show) {
            form.clearErrors();
            fillFrom(props.category);
        }
    },
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    if (props.category) {
        form.put(route('admin.categories.update', props.category.id), {
            onSuccess: () => close(),
        });
    } else {
        form.post(route('admin.categories.store'), {
            onSuccess: () => close(),
        });
    }
};
</script>

<template>
    <Modal :show="show" max-width="lg" @close="close">
        <form @submit.prevent="submit" class="p-6 space-y-3">
            <h3 class="text-lg font-semibold text-ink">
                {{ category ? 'Edit Category' : 'Add Category' }}
            </h3>

            <div>
                <label class="mb-1 block text-sm font-medium text-body">Name</label>
                <input v-model="form.name" type="text" placeholder="Name" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                <InputError :message="form.errors.name" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-body">Color</label>
                <input v-model="form.color" type="color" class="h-10 w-full rounded-lg border border-line-strong px-2 py-1" />
                <InputError :message="form.errors.color" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-body">Description</label>
                <textarea v-model="form.description" rows="3" placeholder="Description" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm"></textarea>
                <InputError :message="form.errors.description" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-body">Team</label>
                <select v-model="form.team_id" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                    <option :value="null">No team linked</option>
                    <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                </select>
                <InputError :message="form.errors.team_id" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm hover:bg-raised">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                    {{ category ? 'Save' : 'Create' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
