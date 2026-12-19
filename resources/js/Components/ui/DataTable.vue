<script setup>
defineProps({
    // [{ key, label, align?: 'left'|'right', actions?: boolean }]
    columns: { type: Array, required: true },
    rows: { type: Array, default: () => [] },
    rowKey: { type: String, default: 'id' },
});
</script>

<template>
    <div class="overflow-x-auto rounded-lg border border-line bg-surface">
        <table class="min-w-full text-sm">
            <thead class="border-b border-line bg-raised text-left text-xs font-medium uppercase tracking-wide text-muted">
                <tr>
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        scope="col"
                        class="px-4 py-2.5"
                        :class="col.actions ? 'w-px whitespace-nowrap text-right' : col.align === 'right' ? 'text-right' : ''"
                    >
                        {{ col.label }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <tr v-for="row in rows" :key="row[rowKey]" class="hover:bg-raised">
                    <td
                        v-for="col in columns"
                        :key="col.key"
                        class="px-4 py-3 text-body"
                        :class="col.actions ? 'w-px whitespace-nowrap text-right' : col.align === 'right' ? 'text-right' : ''"
                    >
                        <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">{{ row[col.key] }}</slot>
                    </td>
                </tr>
                <tr v-if="!rows.length">
                    <td :colspan="columns.length"><slot name="empty" /></td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
