<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    users: { type: Object, required: true },
    teams: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const filters = reactive({
    search: props.filters.search ?? '',
    role: props.filters.role ?? '',
    team: props.filters.team ?? '',
});

const createForm = useForm({
    name: '',
    email: '',
    role: 'customer',
    team_id: null,
    password: '',
});

const editForm = useForm({
    id: null,
    name: '',
    email: '',
    role: 'customer',
    team_id: null,
});

const applyFilters = () => {
    router.get(route('admin.users.index'), filters, { preserveState: true, preserveScroll: true, replace: true });
};

const createUser = () => {
    createForm.post(route('admin.users.store'), {
        onSuccess: () => createForm.reset('name', 'email', 'team_id', 'password'),
    });
};

const startEdit = (user) => {
    editForm.id = user.id;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.role = user.role;
    editForm.team_id = user.team_id ?? null;
};

const updateUser = () => {
    editForm.patch(route('admin.users.update', editForm.id));
};

const deleteUser = (id) => {
    if (confirm('Delete this user?')) {
        router.delete(route('admin.users.destroy', id));
    }
};
</script>

<template>
    <Head title="Admin Users" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Admin • Users</h2>
        </template>

        <div class="grid gap-6 p-6 xl:grid-cols-3">
            <section class="space-y-4 xl:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap gap-2">
                    <input v-model="filters.search" type="text" placeholder="Search users..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm md:w-72" @keyup.enter="applyFilters" />
                    <select v-model="filters.role" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All roles</option>
                        <option value="admin">Admin</option>
                        <option value="agent">Agent</option>
                        <option value="customer">Customer</option>
                    </select>
                    <select v-model="filters.team" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="applyFilters">
                        <option value="">All teams</option>
                        <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                    </select>
                    <button @click="applyFilters" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white">Apply</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Email</th>
                                <th class="px-3 py-2">Role</th>
                                <th class="px-3 py-2">Team</th>
                                <th class="px-3 py-2">Customer Tickets</th>
                                <th class="px-3 py-2">Assigned Tickets</th>
                                <th class="px-3 py-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="u in users.data" :key="u.id" class="text-slate-700">
                                <td class="px-3 py-2 font-medium text-slate-900">{{ u.name }}</td>
                                <td class="px-3 py-2">{{ u.email }}</td>
                                <td class="px-3 py-2"><span class="rounded bg-slate-100 px-2 py-1 text-xs capitalize">{{ u.role }}</span></td>
                                <td class="px-3 py-2">
                                    <span v-if="u.team" class="inline-flex items-center gap-2 rounded bg-slate-100 px-2 py-1 text-xs text-slate-700">
                                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: u.team.color }"></span>
                                        {{ u.team.name }}
                                    </span>
                                    <span v-else class="text-slate-400">—</span>
                                </td>
                                <td class="px-3 py-2">{{ u.customer_tickets_count }}</td>
                                <td class="px-3 py-2">{{ u.assigned_tickets_count }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex gap-2">
                                        <button @click="startEdit(u)" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                                        <button @click="deleteUser(u.id)" class="rounded border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link
                        v-for="link in users.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        class="rounded border px-3 py-1.5 text-sm"
                        :class="[link.active ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-300 text-slate-700', !link.url ? 'pointer-events-none opacity-50' : 'hover:bg-slate-50']"
                    >
                        <span v-html="link.label"></span>
                    </Link>
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Create User</h3>
                    <form @submit.prevent="createUser" class="space-y-3">
                        <input v-model="createForm.name" type="text" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.name" />
                        <input v-model="createForm.email" type="email" placeholder="Email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.email" />
                        <select v-model="createForm.role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="admin">Admin</option>
                            <option value="agent">Agent</option>
                            <option value="customer">Customer</option>
                        </select>
                        <select v-model="createForm.team_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option :value="null">No team</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                        </select>
                        <InputError :message="createForm.errors.team_id" />
                        <input v-model="createForm.password" type="password" placeholder="Password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="createForm.errors.password" />
                        <button :disabled="createForm.processing" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Create</button>
                    </form>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-800">Edit User</h3>
                    <form v-if="editForm.id" @submit.prevent="updateUser" class="space-y-3">
                        <input v-model="editForm.name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.name" />
                        <input v-model="editForm.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <InputError :message="editForm.errors.email" />
                        <select v-model="editForm.role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="admin">Admin</option>
                            <option value="agent">Agent</option>
                            <option value="customer">Customer</option>
                        </select>
                        <select v-model="editForm.team_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option :value="null">No team</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                        </select>
                        <InputError :message="editForm.errors.team_id" />
                        <button :disabled="editForm.processing" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Save</button>
                    </form>
                    <p v-else class="text-sm text-slate-500">Select a user from the table to edit.</p>
                </section>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
