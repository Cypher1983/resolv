<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    apiKey: { type: Object, default: null },
    applications: { type: Array, required: true },
});

const emit = defineEmits(['close']);

const form = useForm({ name: '', application_id: null });

watch(
    () => props.show,
    (show) => {
        if (!show) {
            return;
        }

        form.clearErrors();
        form.defaults({
            name: props.apiKey?.name ?? '',
            application_id: props.apiKey?.application_id ?? null,
        });
        form.reset();
    },
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    if (props.apiKey) {
        form.transform((data) => ({ name: data.name }))
            .put(route('admin.api-keys.update', props.apiKey.id), { onSuccess: () => close() });
    } else {
        form.transform((data) => data)
            .post(route('admin.api-keys.store'), { onSuccess: () => close() });
    }
};
</script>

<template>
    <Modal :show="show" max-width="lg" @close="close">
        <form @submit.prevent="submit" class="space-y-3 p-6">
            <h3 class="text-lg font-semibold text-slate-800">
                {{ apiKey ? 'Rename API Key' : 'Create API Key' }}
            </h3>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                <input v-model="form.name" type="text" placeholder="e.g. Company website contact form" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <InputError :message="form.errors.name" />
            </div>

            <div v-if="!apiKey">
                <label class="mb-1 block text-sm font-medium text-slate-700">System / Application</label>
                <select v-model="form.application_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option :value="null" disabled>Select a system / application</option>
                    <option v-for="application in applications" :key="application.id" :value="application.id">
                        {{ application.name }}{{ application.is_active ? '' : ' (inactive)' }}
                    </option>
                </select>
                <p class="mt-1 text-xs text-slate-500">Tickets submitted with this key are filed under this system and routed to its team.</p>
                <InputError :message="form.errors.application_id" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    {{ apiKey ? 'Save' : 'Create' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
