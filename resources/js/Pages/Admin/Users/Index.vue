<script setup>
import { reactive, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserFormModal from '@/Components/UserFormModal.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    users: { type: Object, required: true },
    teams: { type: Array, required: true },
    applications: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
});

const filters = reactive({
    search: props.filters.search ?? '',
    role: props.filters.role ?? '',
    team: props.filters.team ?? '',
});

const showModal = ref(false);
const editingUser = ref(null);

const applyFilters = () => {
    router.get(route('admin.users.index'), filters, { preserveState: true, preserveScroll: true, replace: true });
};

const openCreate = () => {
    editingUser.value = null;
    showModal.value = true;
};

const openEdit = (user) => {
    editingUser.value = user;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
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

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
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
                    <button @click="openCreate" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Add User
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Email</th>
                                <th class="px-3 py-2">Role</th>
                                <th class="px-3 py-2">Teams</th>
                                <th class="px-3 py-2">Customer Tickets</th>
                                <th class="px-3 py-2">Assigned Tickets</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="u in users.data" :key="u.id" class="text-slate-700">
                                <td class="px-3 py-2 font-medium text-slate-900">{{ u.name }}</td>
                                <td class="px-3 py-2">{{ u.email }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-sm bg-slate-100 px-2 py-1 text-xs capitalize">{{ u.role }}</span>
                                    <span v-if="u.role !== 'customer' && !u.is_available" class="ml-1 rounded-sm bg-amber-100 px-2 py-1 text-xs text-amber-800">Away</span>
                                </td>
                                <td class="px-3 py-2">
                                    <div v-if="u.teams?.length" class="flex flex-wrap gap-1">
                                        <span v-for="team in u.teams" :key="team.id" class="inline-flex items-center gap-2 rounded-sm bg-slate-100 px-2 py-1 text-xs text-slate-700">
                                            <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: team.color }"></span>
                                            {{ team.name }}
                                        </span>
                                    </div>
                                    <span v-else class="text-slate-400">—</span>
                                </td>
                                <td class="px-3 py-2">{{ u.customer_tickets_count }}</td>
                                <td class="px-3 py-2">{{ u.assigned_tickets_count }}</td>
                                <td class="w-px whitespace-nowrap px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(u)" class="rounded-sm border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Edit</button>
                                        <button @click="deleteUser(u.id)" class="rounded-sm border border-rose-300 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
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
                        class="rounded-sm border px-3 py-1.5 text-sm"
                        :class="[link.active ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-300 text-slate-700', !link.url ? 'pointer-events-none opacity-50' : 'hover:bg-slate-50']"
                    >
                        <span v-html="link.label"></span>
                    </Link>
                </div>
            </section>
        </div>

        <UserFormModal :show="showModal" :user="editingUser" :teams="teams" :applications="applications" @close="closeModal" />
    </AuthenticatedLayout>
</template>
