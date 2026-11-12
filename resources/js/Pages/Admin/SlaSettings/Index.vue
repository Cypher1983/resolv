<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';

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
        </div>
    </AuthenticatedLayout>
</template>
