<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    priority: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const form = useForm({
    name: '',
    color: '#64748B',
    description: '',
    time_to_resolve: 24,
});

const emptyForm = {
    name: '',
    color: '#64748B',
    description: '',
    time_to_resolve: 24,
};

const fillFrom = (priority) => {
    if (!priority) {
        form.defaults({ ...emptyForm });
        form.reset();
        return;
    }

    form.defaults({
        name: priority.name,
        color: priority.color,
        description: priority.description || '',
        time_to_resolve: priority.time_to_resolve,
    });
    form.reset();
};

watch(
    () => props.show,
    (show) => {
        if (show) {
            form.clearErrors();
            fillFrom(props.priority);
        }
    },
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    if (props.priority) {
        form.patch(route('admin.priorities.update', props.priority.slug), {
            onSuccess: () => close(),
        });
    } else {
        form.post(route('admin.priorities.store'), {
            onSuccess: () => close(),
        });
    }
};
</script>

<template>
    <Modal :show="show" max-width="lg" @close="close">
        <form @submit.prevent="submit" class="p-6 space-y-3">
            <h3 class="text-lg font-semibold text-ink">
                {{ priority ? 'Edit Priority' : 'Add Priority' }}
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
                <label class="mb-1 block text-sm font-medium text-body">Resolution target (hours)</label>
                <input v-model="form.time_to_resolve" type="number" min="1" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                <InputError :message="form.errors.time_to_resolve" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm hover:bg-raised">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                    {{ priority ? 'Save' : 'Create' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
