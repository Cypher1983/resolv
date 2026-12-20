<script setup>
import { watch } from 'vue';
import AppModal from '@/Components/ui/AppModal.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import FormField from '@/Components/ui/FormField.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: { type: Boolean, default: false },
    ticket: { type: Object, required: true },
    categories: { type: Array, required: true },
    applications: { type: Array, required: true },
    priorities: { type: Array, required: true },
    tags: { type: Array, default: () => [] },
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
    <AppModal :show="show" title="Edit Ticket" size="md" :closeable="!form.processing" @close="close">
        <form id="ticket-edit-form" class="space-y-4" @submit.prevent="submit">
            <FormField label="Subject" :error="form.errors.subject" v-slot="{ id }">
                <input :id="id" v-model="form.subject" type="text" class="w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink" />
            </FormField>

            <FormField label="Category" :error="form.errors.category_id" v-slot="{ id }">
                <select :id="id" v-model="form.category_id" class="w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink">
                    <option value="">Uncategorized</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
            </FormField>

            <FormField label="System / Application" :error="form.errors.application_id" v-slot="{ id }">
                <select :id="id" v-model="form.application_id" class="w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink">
                    <option value="">None</option>
                    <option v-for="application in applications" :key="application.id" :value="application.id">{{ application.name }}</option>
                </select>
            </FormField>

            <FormField
                label="Priority"
                :hint="`Resolution target: ${priorities.find((item) => item.slug === form.priority)?.time_to_resolve ?? '—'}h`"
                :error="form.errors.priority"
                v-slot="{ id }"
            >
                <select :id="id" v-model="form.priority" class="w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink">
                    <option v-for="priority in priorities" :key="priority.slug" :value="priority.slug">{{ priority.name }}</option>
                </select>
            </FormField>

            <FormField label="Tags" :error="form.errors.tag_ids">
                <p v-if="!tags.length" class="text-sm text-muted">No tags exist yet.</p>
                <div v-else class="flex flex-wrap gap-2">
                    <label
                        v-for="tag in tags"
                        :key="tag.id"
                        class="cursor-pointer rounded-full border px-2.5 py-1 text-xs text-body focus-within:ring-2 focus-within:ring-accent"
                        :class="form.tag_ids.includes(tag.id) ? 'border-transparent font-medium' : 'border-line-strong opacity-70'"
                        :style="form.tag_ids.includes(tag.id) ? { backgroundColor: `${tag.color}33` } : {}"
                    >
                        <input v-model="form.tag_ids" type="checkbox" :value="tag.id" class="sr-only" />
                        {{ tag.name }}
                    </label>
                </div>
            </FormField>
        </form>

        <template #footer>
            <AppButton variant="secondary" @click="close">Cancel</AppButton>
            <AppButton type="submit" form="ticket-edit-form" :loading="form.processing">Save</AppButton>
        </template>
    </AppModal>
</template>
