<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    hours: { type: Array, required: true },
    timezone: { type: String, required: true },
    timezones: { type: Array, required: true },
    holidays: { type: Array, required: true },
    reminders: { type: Object, required: true },
});

const DAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// Show Monday first, the way people read a working week.
const ordered = [1, 2, 3, 4, 5, 6, 0].map((weekday) => {
    const day = props.hours.find((hour) => hour.weekday === weekday) ?? {};

    return {
        weekday,
        is_open: Boolean(day.is_open),
        opens_at: day.opens_at ?? '08:00',
        closes_at: day.closes_at ?? '16:30',
    };
});

const hoursForm = useForm({
    timezone: props.timezone,
    hours: ordered,
});

const setAllDay = (day) => {
    day.is_open = true;
    day.opens_at = '00:00';
    day.closes_at = '24:00';
};

const hoursError = (index) => hoursForm.errors[`hours.${index}.opens_at`] || hoursForm.errors[`hours.${index}.closes_at`];

const saveHours = () => hoursForm.put(route('admin.sla-settings.update'), { preserveScroll: true });

const REMINDER_GROUPS = [
    {
        title: 'Reminders',
        fields: [
            { name: 'agent_reminder_days', label: 'Remind agents after', unit: 'days', max: 365, help: 'An open ticket with no reply from support.' },
            { name: 'customer_reminder_days', label: 'Remind customers after', unit: 'days', max: 365, help: 'A pending ticket waiting on the customer.' },
        ],
    },
    {
        title: 'Escalation to team leads',
        fields: [
            { name: 'escalate_ignored_reminder_days', label: 'Reminder ignored for', unit: 'days', max: 365, help: 'Still no reply from support after the agent reminder.' },
            { name: 'escalate_unassigned_hours', label: 'Unassigned for', unit: 'business hours', max: 720, help: 'Counted with the business hours and holidays above.' },
        ],
    },
    {
        title: 'Automatic closing',
        fields: [
            { name: 'resolve_pending_days', label: 'Resolve unanswered tickets after', unit: 'days', max: 365, help: 'Days after the customer reminder with still no reply. The customer is told.' },
            { name: 'close_resolved_days', label: 'Close resolved tickets after', unit: 'days', max: 365, help: 'Days after resolving, unless the customer reopens it.' },
        ],
    },
];

const remindersForm = useForm({ ...props.reminders });

const saveReminders = () => remindersForm.put(route('admin.reminder-settings.update'), { preserveScroll: true });

const dateOnly = (value) => String(value ?? '').slice(0, 10);

const formatHoliday = (holiday) => {
    const date = new Date(`${dateOnly(holiday.date)}T00:00:00`);

    return holiday.repeats_annually
        ? date.toLocaleDateString(undefined, { day: 'numeric', month: 'long' })
        : date.toLocaleDateString(undefined, { day: 'numeric', month: 'long', year: 'numeric' });
};

const newHoliday = useForm({ date: '', name: '', repeats_annually: false });

const addHoliday = () => newHoliday.post(route('admin.holidays.store'), {
    preserveScroll: true,
    onSuccess: () => newHoliday.reset(),
});

const editingId = ref(null);
const editHoliday = useForm({ date: '', name: '', repeats_annually: false });

const startEdit = (holiday) => {
    editingId.value = holiday.id;
    editHoliday.clearErrors();
    editHoliday.date = dateOnly(holiday.date);
    editHoliday.name = holiday.name;
    editHoliday.repeats_annually = holiday.repeats_annually;
};

const saveEdit = () => editHoliday.patch(route('admin.holidays.update', editingId.value), {
    preserveScroll: true,
    onSuccess: () => (editingId.value = null),
});

const removeHoliday = (holiday) => {
    if (confirm(`Remove ${holiday.name}?`)) {
        router.delete(route('admin.holidays.destroy', holiday.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Admin SLA Settings" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-ink">Admin • Business Hours, Holidays & Reminders</h2>
        </template>

        <div class="space-y-5 p-6">
            <section class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                <form @submit.prevent="saveHours" class="space-y-4">
                    <div>
                        <h3 class="text-sm font-semibold text-ink">Business hours</h3>
                        <p class="mt-1 text-sm text-muted">
                            The SLA clock only runs during these hours. It also stops on holidays and while a ticket is waiting on the customer.
                        </p>
                    </div>

                    <div class="max-w-sm">
                        <label for="timezone" class="mb-1 block text-sm font-medium text-body">Timezone</label>
                        <select id="timezone" v-model="hoursForm.timezone" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm">
                            <option v-for="zone in timezones" :key="zone" :value="zone">{{ zone }}</option>
                        </select>
                        <InputError :message="hoursForm.errors.timezone" />
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                    <th class="px-3 py-2">Day</th>
                                    <th class="hidden px-3 py-2 md:table-cell">Open</th>
                                    <th class="px-3 py-2">Opens</th>
                                    <th class="px-3 py-2">Closes</th>
                                    <th class="hidden w-px whitespace-nowrap px-3 py-2 text-right md:table-cell"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="(day, index) in hoursForm.hours" :key="day.weekday" class="text-body">
                                    <td class="px-2 py-2 md:px-3 font-medium text-ink">
                                        <div class="flex items-center gap-2">
                                            <input v-model="day.is_open" type="checkbox" class="rounded-sm border-line-strong text-accent-ink md:hidden" :aria-label="`${DAY_NAMES[day.weekday]} is a working day`" />
                                            {{ DAY_NAMES[day.weekday] }}
                                        </div>
                                    </td>
                                    <td class="hidden px-2 py-2 md:table-cell md:px-3">
                                        <input v-model="day.is_open" type="checkbox" class="rounded-sm border-line-strong text-accent-ink" :aria-label="`${DAY_NAMES[day.weekday]} is a working day`" />
                                    </td>
                                    <td class="px-2 py-2 md:px-3">
                                        <input v-model="day.opens_at" type="text" inputmode="numeric" placeholder="08:00" :disabled="!day.is_open" class="w-[4.5rem] rounded-lg md:w-24 border border-line-strong px-2 py-1 text-sm disabled:bg-raised disabled:text-muted" />
                                    </td>
                                    <td class="px-2 py-2 md:px-3">
                                        <input v-model="day.closes_at" type="text" inputmode="numeric" placeholder="16:30" :disabled="!day.is_open" class="w-[4.5rem] rounded-lg md:w-24 border border-line-strong px-2 py-1 text-sm disabled:bg-raised disabled:text-muted" />
                                        <InputError :message="hoursError(index)" />
                                        <button type="button" class="mt-1 block text-xs font-medium text-accent-ink md:hidden" @click="setAllDay(day)">Open 24 hours</button>
                                    </td>
                                    <td class="hidden w-px whitespace-nowrap px-3 py-2 text-right md:table-cell">
                                        <button type="button" @click="setAllDay(day)" class="text-xs font-medium text-accent-ink hover:text-accent-ink">Open 24 hours</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-muted">Use 24-hour times (HH:MM). Use 24:00 as the closing time to stay open until midnight. If no day is open, the clock runs 24/7.</p>

                    <div class="flex justify-end">
                        <button :disabled="hoursForm.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong disabled:opacity-50">
                            Save business hours
                        </button>
                    </div>
                </form>
            </section>

            <section class="rounded-xl border border-line bg-surface p-5 shadow-xs">
                <form @submit.prevent="saveReminders" class="space-y-4">
                    <div>
                        <h3 class="text-sm font-semibold text-ink">Reminders &amp; escalation</h3>
                        <p class="mt-1 text-sm text-muted">
                            Reminders go to the assignee, or to the ticket's team when nobody is assigned. Escalations go to the team leads, or to admins when a team has none. Set a value to 0 to turn that step off.
                        </p>
                    </div>

                    <div v-for="group in REMINDER_GROUPS" :key="group.title">
                        <h4 class="mb-2 text-xs font-medium uppercase text-muted">{{ group.title }}</h4>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div v-for="field in group.fields" :key="field.name">
                                <label :for="field.name" class="mb-1 block text-sm font-medium text-body">{{ field.label }}</label>
                                <div class="flex items-center gap-2">
                                    <input :id="field.name" v-model.number="remindersForm[field.name]" type="number" min="0" :max="field.max" class="w-24 rounded-lg border border-line-strong px-2 py-1 text-sm" />
                                    <span class="text-sm text-muted">{{ field.unit }}</span>
                                    <span v-if="remindersForm[field.name] === 0" class="rounded-sm bg-raised px-2 py-0.5 text-xs text-body">Off</span>
                                </div>
                                <p class="mt-1 text-xs text-muted">{{ field.help }}</p>
                                <InputError :message="remindersForm.errors[field.name]" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button :disabled="remindersForm.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong disabled:opacity-50">
                            Save reminder settings
                        </button>
                    </div>
                </form>
            </section>

            <section class="space-y-4 rounded-xl border border-line bg-surface p-5 shadow-xs">
                <div>
                    <h3 class="text-sm font-semibold text-ink">Public holidays</h3>
                    <p class="mt-1 text-sm text-muted">
                        Holidays marked "Every year" fall on the same day each year. Holidays that move, like Easter, need a date for each year.
                    </p>
                </div>

                <form @submit.prevent="addHoliday" class="flex flex-wrap items-start gap-2">
                    <div>
                        <input v-model="newHoliday.date" type="date" aria-label="Holiday date" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                        <InputError :message="newHoliday.errors.date" />
                    </div>
                    <div class="min-w-48 flex-1">
                        <input v-model="newHoliday.name" type="text" placeholder="Holiday name" aria-label="Holiday name" class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" />
                        <InputError :message="newHoliday.errors.name" />
                    </div>
                    <label class="flex items-center gap-2 py-2 text-sm text-body">
                        <input v-model="newHoliday.repeats_annually" type="checkbox" class="rounded-sm border-line-strong text-accent-ink" />
                        Every year
                    </label>
                    <button :disabled="newHoliday.processing" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong disabled:opacity-50">
                        Add holiday
                    </button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                <th class="px-3 py-2">Date</th>
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Repeats</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="holiday in holidays" :key="holiday.id" class="text-body">
                                <template v-if="editingId === holiday.id">
                                    <td class="px-3 py-2">
                                        <input v-model="editHoliday.date" type="date" aria-label="Holiday date" class="rounded-lg border border-line-strong px-2 py-1 text-sm" />
                                        <InputError :message="editHoliday.errors.date" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input v-model="editHoliday.name" type="text" aria-label="Holiday name" class="w-full rounded-lg border border-line-strong px-2 py-1 text-sm" />
                                        <InputError :message="editHoliday.errors.name" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input v-model="editHoliday.repeats_annually" type="checkbox" aria-label="Every year" class="rounded-sm border-line-strong text-accent-ink" />
                                    </td>
                                    <td class="w-px whitespace-nowrap px-3 py-2">
                                        <div class="flex justify-end gap-2">
                                            <button @click="saveEdit" :disabled="editHoliday.processing" class="rounded-sm border border-accent/40 px-2 py-1 text-xs text-accent-ink hover:bg-accent-soft">Save</button>
                                            <button @click="editingId = null" class="rounded-sm border border-line-strong px-2 py-1 text-xs hover:bg-raised">Cancel</button>
                                        </div>
                                    </td>
                                </template>
                                <template v-else>
                                    <td class="whitespace-nowrap px-3 py-2">{{ formatHoliday(holiday) }}</td>
                                    <td class="px-3 py-2 font-medium text-ink">{{ holiday.name }}</td>
                                    <td class="px-3 py-2">{{ holiday.repeats_annually ? 'Every year' : 'Once' }}</td>
                                    <td class="w-px whitespace-nowrap px-3 py-2">
                                        <div class="flex justify-end gap-2">
                                            <button @click="startEdit(holiday)" class="rounded-sm border border-line-strong px-2 py-1 text-xs hover:bg-raised">Edit</button>
                                            <button @click="removeHoliday(holiday)" class="rounded-sm border border-danger/40 px-2 py-1 text-xs text-danger hover:bg-danger/10">Delete</button>
                                        </div>
                                    </td>
                                </template>
                            </tr>
                            <tr v-if="!holidays.length">
                                <td colspan="4" class="px-3 py-6 text-center text-muted">No holidays yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
