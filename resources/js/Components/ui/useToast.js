import { reactive } from 'vue';

const toasts = reactive([]);
let next = 1;

export function useToast() {
    const dismiss = (id) => {
        const i = toasts.findIndex((t) => t.id === id);
        if (i !== -1) toasts.splice(i, 1);
    };

    const push = (message, tone = 'info', timeout = 5000) => {
        const id = next++;
        toasts.push({ id, message, tone });
        if (timeout) setTimeout(() => dismiss(id), timeout);
        return id;
    };

    return {
        toasts,
        dismiss,
        success: (m) => push(m, 'ok'),
        error: (m) => push(m, 'danger', 8000),
        info: (m) => push(m, 'info'),
    };
}
