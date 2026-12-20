<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ApiKeyFormModal from '@/Components/ApiKeyFormModal.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    apiKeys: { type: Array, required: true },
    applications: { type: Array, required: true },
    scopes: { type: Array, required: true },
    issuedKey: { type: Object, default: null },
});

const showModal = ref(false);
const editingKey = ref(null);
const copied = ref(false);

const openCreate = () => {
    editingKey.value = null;
    showModal.value = true;
};

const openEdit = (apiKey) => {
    editingKey.value = apiKey;
    showModal.value = true;
};

const revokeKey = (apiKey) => {
    if (confirm(`Revoke "${apiKey.name}"? Anything using it will stop working.`)) {
        router.post(route('admin.api-keys.revoke', apiKey.id));
    }
};

const deleteKey = (apiKey) => {
    if (confirm(`Delete "${apiKey.name}"? This cannot be undone.`)) {
        router.delete(route('admin.api-keys.destroy', apiKey.id));
    }
};

const copyKey = async (key) => {
    try {
        await navigator.clipboard.writeText(key);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        copied.value = false;
    }
};

const formatDate = (value) => (value ? new Date(value).toLocaleString() : 'Never');
</script>

<template>
    <Head title="Admin API Keys" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-ink">Admin • API Keys</h2>
        </template>

        <div class="space-y-4 p-6">
            <section v-if="issuedKey" class="space-y-2 rounded-xl border border-warn/30 bg-warn/10 p-5">
                <h3 class="text-sm font-semibold text-warn">New key for "{{ issuedKey.name }}"</h3>
                <p class="text-sm text-warn">Copy this key now and store it securely. It will not be shown again.</p>
                <div class="flex flex-wrap items-center gap-2">
                    <code class="break-all rounded-sm bg-surface px-3 py-2 font-mono text-sm text-ink ring-1 ring-warn/30">{{ issuedKey.key }}</code>
                    <button @click="copyKey(issuedKey.key)" class="rounded-sm border border-warn/50 px-2 py-1 text-xs text-warn hover:bg-warn/10">
                        {{ copied ? 'Copied' : 'Copy' }}
                    </button>
                </div>
            </section>

            <section class="space-y-4 rounded-xl border border-line bg-surface p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-ink">Ticket API Keys</h3>
                        <p class="text-xs text-muted">Application keys let external websites create tickets through <code>POST /api/v1/tickets</code>. Integration keys give other systems scoped access across all systems.</p>
                    </div>
                    <button @click="openCreate" class="rounded-lg bg-accent px-3 py-2 text-sm font-medium text-on-accent hover:bg-accent-strong">
                        Create API Key
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">System</th>
                                <th class="px-3 py-2">Key</th>
                                <th class="px-3 py-2">Last used</th>
                                <th class="px-3 py-2">Created</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="w-px whitespace-nowrap px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-if="apiKeys.length === 0">
                                <td colspan="7" class="px-3 py-6 text-center text-muted">No API keys yet.</td>
                            </tr>
                            <tr v-for="apiKey in apiKeys" :key="apiKey.id" class="text-body">
                                <td class="px-3 py-2 font-medium text-ink">{{ apiKey.name }}</td>
                                <td v-if="!apiKey.application_id" class="px-3 py-2">
                                    <span class="font-medium text-ink">Integration</span>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <span v-for="scope in apiKey.scopes ?? []" :key="scope" class="rounded-sm bg-raised px-1.5 py-0.5 font-mono text-xs text-body">{{ scope }}</span>
                                    </div>
                                </td>
                                <td v-else class="px-3 py-2">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: apiKey.application?.color }"></span>
                                        {{ apiKey.application?.name ?? 'Deleted system' }}
                                    </span>
                                    <span v-if="apiKey.application && !apiKey.application.is_active" class="ml-1 text-xs text-muted">(inactive)</span>
                                </td>
                                <td class="px-3 py-2 font-mono text-xs">{{ apiKey.key_prefix }}…</td>
                                <td class="px-3 py-2">{{ formatDate(apiKey.last_used_at) }}</td>
                                <td class="px-3 py-2">
                                    {{ formatDate(apiKey.created_at) }}
                                    <div v-if="apiKey.creator" class="text-xs text-muted">by {{ apiKey.creator.name }}</div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="rounded-sm px-2 py-1 text-xs" :class="apiKey.revoked_at ? 'bg-danger/10 text-danger' : 'bg-ok/10 text-ok'">
                                        {{ apiKey.revoked_at ? 'Revoked' : 'Active' }}
                                    </span>
                                </td>
                                <td class="w-px whitespace-nowrap px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(apiKey)" class="rounded-sm border border-line-strong px-2 py-1 text-xs hover:bg-raised">Rename</button>
                                        <button v-if="!apiKey.revoked_at" @click="revokeKey(apiKey)" class="rounded-sm border border-warn/30 px-2 py-1 text-xs text-warn hover:bg-warn/10">Revoke</button>
                                        <button @click="deleteKey(apiKey)" class="rounded-sm border border-danger/40 px-2 py-1 text-xs text-danger hover:bg-danger/10">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <ApiKeyFormModal :show="showModal" :api-key="editingKey" :applications="applications" :scopes="scopes" @close="showModal = false" />
    </AuthenticatedLayout>
</template>
