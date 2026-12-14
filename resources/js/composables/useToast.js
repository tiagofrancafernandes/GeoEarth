import { ref } from 'vue';

const toasts = ref([]);
let nextId = 1;

export function useToast() {
    function dismiss(id) {
        toasts.value = toasts.value.filter((t) => t.id !== id);
    }

    function show(message, type = 'info', duration = 4000) {
        if (!message) return null;

        const id = nextId++;
        toasts.value.push({ id, message, type });

        if (duration > 0) {
            setTimeout(() => {
                dismiss(id);
            }, duration);
        }

        return id;
    }

    return {
        toasts,
        show,
        dismiss,
        success: (msg, duration = 4000) => show(msg, 'success', duration),
        error: (msg, duration = 5000) => show(msg, 'error', duration),
        warning: (msg, duration = 4500) => show(msg, 'warning', duration),
        info: (msg, duration = 4000) => show(msg, 'info', duration),
    };
}
