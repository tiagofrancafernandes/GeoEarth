<script setup>
import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useToast } from '../composables/useToast';

const page = usePage();
const { toasts, dismiss, success, error } = useToast();

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            success(flash.success);
        }
        if (flash?.error) {
            error(flash.error);
        }
    },
    { immediate: true, deep: true }
);

function iconFor(type) {
    if (type === 'success') return 'fa7-solid:circle-check';
    if (type === 'error') return 'fa7-solid:circle-exclamation';
    if (type === 'warning') return 'fa7-solid:triangle-exclamation';
    return 'fa7-solid:circle-info';
}
</script>

<template>
    <div
        class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2"
        aria-live="polite"
    >
        <TransitionGroup
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 translate-y-2 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-1 scale-95"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto flex items-start gap-2.5 rounded-xl border bg-zinc-900/95 px-3.5 py-2.5 text-xs shadow-2xl backdrop-blur-xl"
                :class="[
                    {
                        'border-emerald-500/40 text-emerald-200': toast.type === 'success',
                        'border-rose-500/40 text-rose-200': toast.type === 'error',
                        'border-amber-500/40 text-amber-200': toast.type === 'warning',
                        'border-sky-500/40 text-sky-200': toast.type === 'info',
                    },
                ]"
            >
                <iconify-icon
                    :icon="iconFor(toast.type)"
                    class="mt-0.5 shrink-0 text-sm"
                    :class="[
                        {
                            'text-emerald-400': toast.type === 'success',
                            'text-rose-400': toast.type === 'error',
                            'text-amber-400': toast.type === 'warning',
                            'text-sky-400': toast.type === 'info',
                        },
                    ]"
                ></iconify-icon>

                <span class="min-w-0 flex-1 font-medium leading-relaxed text-zinc-100">
                    {{ toast.message }}
                </span>

                <button
                    type="button"
                    class="shrink-0 rounded p-0.5 text-zinc-400 transition hover:bg-zinc-800 hover:text-zinc-200"
                    @click="dismiss(toast.id)"
                >
                    <iconify-icon icon="fa7-solid:xmark" class="text-xs"></iconify-icon>
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
