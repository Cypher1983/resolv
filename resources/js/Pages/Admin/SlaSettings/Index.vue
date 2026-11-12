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
            <h2 class="text-xl font-semibold text-slate-800">Admin • Business Hours & Holidays</h2>
        </template>

        <div class="space-y-5 p-6">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <form @submit.prevent="saveHours" class="space-y-4">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">Business hours</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            The SLA clock only runs during these hours. It also stops on holidays and while a ticket is waiting on the customer.
                        </p>
                    </div>

                    <div class="max-w-sm">
                        <label for="timezone" class="mb-1 block text-sm font-medium text-slate-700">Timezone</label>
                        <select id="timezone" v-model="hoursForm.timezone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="zone in timezones" :key="zone" :value="zone">{{ zone }}</option>
                        </select>
                        <InputError :message="hoursForm.errors.timezone" />
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th class="px-3 py-2">Day</th>
                                    <th class="px-3 py-2">Open</th>
                                    <th class="px-3 py-2">Opens</th>
                                    <th class="px-3 py-2">Closes</th>
                                    <th class="w-px whitespace-nowrap px-3 py-2 text-right"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(day, index) in hoursForm.hours" :key="day.weekday" class="text-slate-700">
                                    <td class="px-3 py-2 font-medium text-slate-900">{{ DAY_NAMES[day.weekday] }}</td>
                                    <td class="px-3 py-2">
                                        <input v-model="day.is_open" type="checkbox" class="rounded border-slate-300 text-blue-600" :aria-label="`${DAY_NAMES[day.weekday]} is a working day`" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input v-model="day.opens_at" type="text" inputmode="numeric" placeholder="08:00" :disabled="!day.is_open" class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm disabled:bg-slate-50 disabled:text-slate-400" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input v-model="day.closes_at" type="text" inputmode="numeric" placeholder="16:30" :disabled="!day.is_open" class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm disabled:bg-slate-50 disabled:text-slate-400" />
                                        <InputError :message="hoursError(index)" />
                                    </td>
                                    <td class="w-px whitespace-nowrap px-3 py-2 text-right">
                                        <button type="button" @click="setAllDay(day)" class="text-xs font-medium text-blue-600 hover:text-blue-700">Open 24 hours</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-slate-500">Use 24-hour times (HH:MM). Use 24:00 as the closing time to stay open until midnight. If no day is open, the clock runs 24/7.</p>

                    <div class="flex justify-end">
                        <button :disabled="hoursForm.processing" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">
                            Save business hours
                        </button>
                    </div>
                </form>
            </section>

            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">Public holidays</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Holidays marked "Every year" fall on the same day each year. Holidays that move, like Easter, need a date for each year.
                    </p>
                </div>

                <form @submit.prevent="addHoliday" class="flex flex-wrap items-start gap-2">
                    <div>
                        <input v-model="newHoliday.date" type="date" aria-label="Holiday date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="newHoliday.errors.date" />
                    </div>
                    <div class="min-w-48 flex-1">
                        <input v-model="newHoliday.name" type="text" placeholder="Holiday name" aria-label="Holiday name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="newHoliday.errors.name" />
                    </div>
                    <label class="flex items-center gap-2 py-2 text-sm text-slate-700">
                        <input v-model="newHoliday.repeats_annually" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                        Every year
                    </label>
                    <button :disabled="newHoliday.processing" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">
                        Add holiday
                    </button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-2">Date</th>
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Repeats</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="holiday in holidays" :key="holiday.id" class="text-slate-700">
                                <template v-if="editingId === holiday.id">
                                    <td class="px-3 py-2">
                                        <input v-model="editHoliday.date" type="date" aria-label="Holiday date" class="rounded-lg border border-slate-300 px-2 py-1 text-sm" />
                                        <InputError :message="editHoliday.errors.date" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input v-model="editHoliday.name" type="text" aria-label="Holiday name" class="w-full rounded-lg border border-slate-300 px-2 py-1 text-sm" />
                                        <InputError :message="editHoliday.errors.name" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input v-model="editHoliday.repeats_annually" type="checkbox" aria-label="Every year" class="rounded border-slate-300 text-blue-600" />
                                    </td>
                                    <td class="w-px whitespace-nowrap px-3 py-2">
                                        <div class="flex justify-end gap-2">
                                            <button @click="saveEdit" :disabled="editHoliday.processing" class="rounded border border-blue-300 px-2 py-1 text-xs text-blue-700 hover:bg-blue-50">Save</button>
                                            <button @click="editingId = null" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Cancel</button>
                                        </div>
                                    </td>
                                </template>
                                <template v-else>
                                    <td class="whitespace-nowrap px-3 py-2">{{ formatHoliday(holiday) }}</td>
                                    <td class="px-3 py-2 font-medium text-slate-900">{{ holiday.name }}</td>
                                    <td class="px-3 py-2">{{ holiday.repeats_annually ? 'Every year' : 'Once' }}</td>
                                    <td class="w-px whitespace-nowrap px-3 py-2">
                                        <div class="flex justify-end gap-2">
                                            <button @click="startEdit(holiday)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                                            <button @click="removeHoliday(holiday)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                                        </div>
                                    </td>
                                </template>
                            </tr>
                            <tr v-if="!holidays.length">
                                <td colspan="4" class="px-3 py-6 text-center text-slate-500">No holidays yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
