<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';

const open = ref(false);
const notifications = ref([]);
const unreadCount = ref(0);
const container = ref(null);
let pollTimer = null;

const timeAgo = (isoDate) => {
    const seconds = Math.floor((Date.now() - new Date(isoDate).getTime()) / 1000);
    if (seconds < 60) return 'just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}m ago`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h ago`;
    return `${Math.floor(hours / 24)}d ago`;
};

const fetchNotifications = async () => {
    try {
        const { data } = await window.axios.get(route('notifications.index'));
        notifications.value = data.notifications;
        unreadCount.value = data.unread_count;
    } catch {
        // Silently ignore — the bell just stays stale until the next poll.
    }
};

const toggle = () => {
    open.value = !open.value;
    if (open.value) fetchNotifications();
};

const openNotification = async (notification) => {
    open.value = false;

    if (!notification.read_at) {
        try {
            const { data } = await window.axios.post(route('notifications.read', notification.id));
            unreadCount.value = data.unread_count;
        } catch {
            // Ignore — worst case it stays marked unread until the next poll.
        }
    }

    router.visit(notification.data.url);
};

const markAllRead = async () => {
    try {
        await window.axios.post(route('notifications.read-all'));
        notifications.value = notifications.value.map((n) => ({ ...n, read_at: n.read_at ?? new Date().toISOString() }));
        unreadCount.value = 0;
    } catch {
        // Ignore — next poll will reconcile.
    }
};

const closeOnOutsideClick = (event) => {
    if (open.value && container.value && !container.value.contains(event.target)) {
        open.value = false;
    }
};

onMounted(() => {
    fetchNotifications();
    pollTimer = setInterval(fetchNotifications, 30000);
    document.addEventListener('click', closeOnOutsideClick);
});

onUnmounted(() => {
    clearInterval(pollTimer);
    document.removeEventListener('click', closeOnOutsideClick);
});
</script>

<template>
    <div ref="container" class="relative">
        <button @click="toggle" class="relative flex h-8 w-8 items-center justify-center rounded-full text-muted hover:bg-raised hover:text-ink transition" title="Notifications" aria-label="Notifications">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
            </svg>
            <span v-if="unreadCount > 0" class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[10px] font-semibold text-white">
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <div v-if="open" class="absolute right-0 z-40 mt-2 w-80 rounded-xl border border-line bg-surface shadow-lg">
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <p class="text-sm font-semibold text-ink">Notifications</p>
                <button v-if="unreadCount > 0" @click="markAllRead" class="text-xs font-medium text-accent-ink hover:underline">Mark all as read</button>
            </div>

            <div class="max-h-96 overflow-y-auto">
                <p v-if="!notifications.length" class="px-4 py-6 text-center text-sm text-muted">You're all caught up.</p>

                <button
                    v-for="notification in notifications"
                    :key="notification.id"
                    @click="openNotification(notification)"
                    class="flex w-full items-start gap-2 border-b border-line px-4 py-3 text-left text-sm transition hover:bg-raised"
                    :class="notification.read_at ? 'text-muted' : 'text-ink'"
                >
                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full" :class="notification.read_at ? 'bg-transparent' : 'bg-accent'"></span>
                    <span class="flex-1">
                        <span class="block leading-snug">{{ notification.data.message }}</span>
                        <span class="mt-0.5 block text-xs text-muted">{{ timeAgo(notification.created_at) }}</span>
                    </span>
                </button>
            </div>
        </div>
    </div>
</template>
