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
            <h2 class="text-xl font-semibold text-ink">Admin • Users</h2>
        </template>

        <div class="p-6">
            <section class="space-y-4 rounded-xl border border-line bg-surface p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-2">
                        <input v-model="filters.search" type="text" placeholder="Search users..." class="w-full rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm md:w-72" @keyup.enter="applyFilters" />
                        <select v-model="filters.role" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                            <option value="">All roles</option>
                            <option value="admin">Admin</option>
                            <option value="agent">Agent</option>
                            <option value="customer">Customer</option>
                        </select>
                        <select v-model="filters.team" class="rounded-lg border border-line-strong bg-surface text-ink px-3 py-2 text-sm" @change="applyFilters">
                            <option value="">All teams</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                        </select>
                        <button @click="applyFilters" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent">Apply</button>
                    </div>
                    <button @click="openCreate" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                        Add User
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                <th class="px-3 py-2">Name</th>
                                <th class="hidden px-3 py-2 md:table-cell">Email</th>
                                <th class="hidden px-3 py-2 md:table-cell">Role</th>
                                <th class="hidden px-3 py-2 md:table-cell">Teams</th>
                                <th class="hidden px-3 py-2 md:table-cell">Customer Tickets</th>
                                <th class="hidden px-3 py-2 md:table-cell">Assigned Tickets</th>
                                <th class="sticky right-0 w-px whitespace-nowrap bg-surface px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="u in users.data" :key="u.id" class="text-body">
                                <td class="px-3 py-2 font-medium text-ink">
                                    {{ u.name }}
                                    <div class="break-all text-xs font-normal text-muted md:hidden">{{ u.email }}</div>
                                    <div class="mt-1 md:hidden">
                                        <span class="rounded-sm bg-raised px-2 py-1 text-xs capitalize">{{ u.role }}</span>
                                        <span v-if="u.role !== 'customer' && !u.is_available" class="ml-1 rounded-sm bg-warn/10 px-2 py-1 text-xs text-warn">Away</span>
                                    </div>
                                </td>
                                <td class="hidden px-3 py-2 md:table-cell">{{ u.email }}</td>
                                <td class="hidden px-3 py-2 md:table-cell">
                                    <span class="rounded-sm bg-raised px-2 py-1 text-xs capitalize">{{ u.role }}</span>
                                    <span v-if="u.role !== 'customer' && !u.is_available" class="ml-1 rounded-sm bg-warn/10 px-2 py-1 text-xs text-warn">Away</span>
                                </td>
                                <td class="hidden px-3 py-2 md:table-cell">
                                    <div v-if="u.teams?.length" class="flex flex-wrap gap-1">
                                        <span v-for="team in u.teams" :key="team.id" class="inline-flex items-center gap-2 rounded-sm bg-raised px-2 py-1 text-xs text-body">
                                            <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: team.color }"></span>
                                            {{ team.name }}
                                        </span>
                                    </div>
                                    <span v-else class="text-muted">—</span>
                                </td>
                                <td class="hidden px-3 py-2 md:table-cell">{{ u.customer_tickets_count }}</td>
                                <td class="hidden px-3 py-2 md:table-cell">{{ u.assigned_tickets_count }}</td>
                                <td class="sticky right-0 w-px whitespace-nowrap bg-surface px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(u)" class="rounded-sm border border-line-strong px-2 py-1 text-xs hover:bg-raised">Edit</button>
                                        <button @click="deleteUser(u.id)" class="rounded-sm border border-danger/40 px-2 py-1 text-xs text-danger hover:bg-danger/10">Delete</button>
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
                        :class="[link.active ? 'border-accent bg-accent-soft text-accent-ink' : 'border-line-strong text-body', !link.url ? 'pointer-events-none opacity-50' : 'hover:bg-raised']"
                    >
                        <span v-html="link.label"></span>
                    </Link>
                </div>
            </section>
        </div>

        <UserFormModal :show="showModal" :user="editingUser" :teams="teams" :applications="applications" @close="closeModal" />
    </AuthenticatedLayout>
</template>
