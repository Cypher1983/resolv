<script setup>
import { watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    ticket: { type: Object, required: true },
    categories: { type: Array, required: true },
    applications: { type: Array, required: true },
    priorities: { type: Array, required: true },
});

const emit = defineEmits(['close']);

const form = useForm({
    subject: '',
    category_id: '',
    application_id: '',
    priority: '',
    tag_ids: [],
});

const fillFrom = (ticket) => {
    form.defaults({
        subject: ticket.subject,
        category_id: ticket.category_id ?? '',
        application_id: ticket.application_id ?? '',
        priority: ticket.priority,
        tag_ids: ticket.tags.map((t) => t.id),
    });
    form.reset();
};

watch(
    () => props.show,
    (show) => {
        if (show) {
            form.clearErrors();
            fillFrom(props.ticket);
        }
    },
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

const submit = () => {
    form.patch(route('tickets.update', props.ticket.id), {
        onSuccess: () => close(),
    });
};
</script>

<template>
    <Modal :show="show" max-width="lg" @close="close">
        <form @submit.prevent="submit" class="p-6 space-y-3">
            <h3 class="text-lg font-semibold text-slate-800">Edit Ticket</h3>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Subject</label>
                <input v-model="form.subject" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <InputError :message="form.errors.subject" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Category</label>
                <select v-model="form.category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Uncategorized</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
                <InputError :message="form.errors.category_id" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">System / Application</label>
                <select v-model="form.application_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">None</option>
                    <option v-for="application in applications" :key="application.id" :value="application.id">{{ application.name }}</option>
                </select>
                <InputError :message="form.errors.application_id" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Priority</label>
                <select v-model="form.priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option v-for="priority in priorities" :key="priority.slug" :value="priority.slug">{{ priority.name }}</option>
                </select>
                <p class="mt-1 text-xs text-slate-500">
                    Resolution target: {{ priorities.find((item) => item.slug === form.priority)?.time_to_resolve ?? '—' }}h
                </p>
                <InputError :message="form.errors.priority" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="close" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                    Cancel
                </button>
                <button :disabled="form.processing" class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                    Save
                </button>
            </div>
        </form>
    </Modal>
</template>
