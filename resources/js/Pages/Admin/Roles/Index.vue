<script setup>
import { reactive } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    roles: { type: Array, required: true },
    groups: { type: Array, required: true },
});

const state = reactive(
    Object.fromEntries(
        props.roles.map((role) => [role.id, { permissions: new Set(role.permissions), saving: false }]),
    ),
);

const isChecked = (roleId, permission) => state[roleId].permissions.has(permission);

const toggle = (roleId, permission) => {
    const set = state[roleId].permissions;
    if (set.has(permission)) {
        set.delete(permission);
    } else {
        set.add(permission);
    }
};

const toggleAllForResource = (roleId, permissions, checked) => {
    const set = state[roleId].permissions;
    permissions.forEach((permission) => {
        if (checked) {
            set.add(permission);
        } else {
            set.delete(permission);
        }
    });
};

const save = (role) => {
    state[role.id].saving = true;
    router.patch(
        route('admin.roles.update', role.id),
        { permissions: Array.from(state[role.id].permissions) },
        { preserveScroll: true, onFinish: () => (state[role.id].saving = false) },
    );
};
</script>

<template>
    <Head title="Admin Roles" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Roles & Permissions</h2>
        </template>

        <div class="space-y-6 p-6">
            <section
                v-for="role in roles"
                :key="role.id"
                class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold capitalize text-slate-800">{{ role.name }}</h3>
                        <p v-if="role.locked" class="text-xs text-slate-500">Full access to every permission. This role cannot be changed.</p>
                    </div>
                    <button
                        v-if="!role.locked"
                        :disabled="state[role.id].saving"
                        @click="save(role)"
                        class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        Save
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="group in groups" :key="group.resource" class="rounded-lg border border-slate-200 p-3">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ group.resource }}</span>
                            <input
                                v-if="!role.locked"
                                type="checkbox"
                                title="Toggle all"
                                :checked="group.permissions.every((p) => isChecked(role.id, p))"
                                @change="toggleAllForResource(role.id, group.permissions, $event.target.checked)"
                                class="rounded-sm border-slate-300 text-blue-600"
                            />
                        </div>
                        <div class="space-y-1">
                            <label
                                v-for="permission in group.permissions"
                                :key="permission"
                                class="flex items-center gap-2 text-sm text-slate-700"
                            >
                                <input
                                    type="checkbox"
                                    :checked="isChecked(role.id, permission)"
                                    :disabled="role.locked"
                                    @change="toggle(role.id, permission)"
                                    class="rounded-sm border-slate-300 text-blue-600 disabled:opacity-50"
                                />
                                {{ permission.split('.')[1] }}
                            </label>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
