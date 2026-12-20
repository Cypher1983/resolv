<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    apiKey: { type: Object, default: null },
    applications: { type: Array, required: true },
    scopes: { type: Array, required: true },
});

const scopeDescriptions = {
    'tickets:read': 'List tickets and read a ticket with its replies',
    'tickets:read-internal': 'Also read internal notes on a ticket',
    'summary:read': 'Read ticket counts per system',
    'feedback:read': 'Read client feedback ratings and comments',
    'tickets:write': 'Open tickets on any system and add events to them',
    'tickets:manage': 'Assign tickets and change their status and priority, on behalf of a staff member',
};

const emit = defineEmits(['close']);

const form = useForm({ type: 'application', name: '', application_id: null, scopes: [] });

watch(
    () => props.show,
    (show) => {
        if (!show) {
            return;
        }

        form.clearErrors();
        form.defaults({
            type: 'application',
            name: props.apiKey?.name ?? '',
            application_id: props.apiKey?.application_id ?? null,
            scopes: [],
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
            <h3 class="text-lg font-semibold text-ink">
                {{ apiKey ? 'Rename API Key' : 'Create API Key' }}
            </h3>

            <div>
                <label class="mb-1 block text-sm font-medium text-body">Name</label>
                <input v-model="form.name" type="text" placeholder="e.g. Company website contact form" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                <InputError :message="form.errors.name" />
            </div>

            <div v-if="!apiKey">
                <span class="mb-1 block text-sm font-medium text-body">Key type</span>
                <div class="flex gap-4 text-sm text-body">
                    <label class="inline-flex items-center gap-2">
                        <input v-model="form.type" type="radio" value="application" class="border-line-strong" />
                        Application key
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input v-model="form.type" type="radio" value="integration" class="border-line-strong" />
                        Integration key
                    </label>
                </div>
                <InputError :message="form.errors.type" />
            </div>

            <div v-if="!apiKey && form.type === 'application'">
                <label class="mb-1 block text-sm font-medium text-body">System / Application</label>
                <select v-model="form.application_id" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                    <option :value="null" disabled>Select a system / application</option>
                    <option v-for="application in applications" :key="application.id" :value="application.id">
                        {{ application.name }}{{ application.is_active ? '' : ' (inactive)' }}
                    </option>
                </select>
                <p class="mt-1 text-xs text-muted">Tickets submitted with this key are filed under this system and routed to its team.</p>
                <InputError :message="form.errors.application_id" />
            </div>

            <div v-if="!apiKey && form.type === 'integration'">
                <span class="mb-1 block text-sm font-medium text-body">Scopes</span>
                <div class="space-y-2">
                    <label v-for="scope in scopes" :key="scope" class="flex items-start gap-2 text-sm">
                        <input v-model="form.scopes" type="checkbox" :value="scope" class="mt-0.5 rounded-sm border-line-strong" />
                        <span>
                            <code class="text-ink">{{ scope }}</code>
                            <span class="block text-xs text-muted">{{ scopeDescriptions[scope] }}</span>
                        </span>
                    </label>
                </div>
                <p class="mt-1 text-xs text-muted">Integration keys are not tied to one system. They can only do what their scopes allow.</p>
                <InputError :message="form.errors.scopes" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm hover:bg-raised">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                    {{ apiKey ? 'Save' : 'Create' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
