<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdateAppearanceForm from './Partials/UpdateAppearanceForm.vue';
import UpdateAvailabilityForm from './Partials/UpdateAvailabilityForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const isStaff = computed(() => ['admin', 'agent'].includes(usePage().props.auth?.user?.role));
</script>

<template>
    <Head title="Profile" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-ink"
            >
                Profile
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <div
                    class="bg-surface p-4 shadow-sm sm:rounded-lg sm:p-8"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <div
                    v-if="isStaff"
                    class="bg-surface p-4 shadow-sm sm:rounded-lg sm:p-8"
                >
                    <UpdateAvailabilityForm class="max-w-xl" />
                </div>

                <div
                    v-if="isStaff"
                    class="bg-surface p-4 shadow-sm sm:rounded-lg sm:p-8"
                >
                    <UpdateAppearanceForm class="max-w-xl" />
                </div>

                <div
                    class="bg-surface p-4 shadow-sm sm:rounded-lg sm:p-8"
                >
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <div
                    class="bg-surface p-4 shadow-sm sm:rounded-lg sm:p-8"
                >
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
