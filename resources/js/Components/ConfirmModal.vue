<script setup>
import { onBeforeUnmount, watch } from 'vue';
import { useI18n } from '../composables/useI18n';

const { t } = useI18n();

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        required: true,
    },
    message: {
        type: String,
        required: true,
    },
    confirmLabel: {
        type: String,
        default: '',
    },
    cancelLabel: {
        type: String,
        default: '',
    },
    variant: {
        type: String,
        default: 'danger',
        validator: (val) => ['danger', 'warning', 'primary'].includes(val),
    },
    processing: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['confirm', 'cancel']);

function onKeydown(event) {
    if (event.key === 'Escape' && props.open && !props.processing) {
        emit('cancel');
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            window.addEventListener('keydown', onKeydown);
        } else {
            window.removeEventListener('keydown', onKeydown);
        }
    }
);

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/80 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            @click.self="!processing && emit('cancel')"
        >
            <div class="w-full max-w-sm rounded-2xl border border-zinc-800 bg-zinc-900 p-5 shadow-2xl">
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border"
                        :class="[
                            {
                                'border-rose-500/30 bg-rose-500/10 text-rose-400': variant === 'danger',
                                'border-amber-500/30 bg-amber-500/10 text-amber-400': variant === 'warning',
                                'border-emerald-500/30 bg-emerald-500/10 text-emerald-400': variant === 'primary',
                            },
                        ]"
                    >
                        <iconify-icon
                            :icon="
                                variant === 'danger'
                                    ? 'fa7-solid:triangle-exclamation'
                                    : variant === 'warning'
                                      ? 'fa7-solid:circle-exclamation'
                                      : 'fa7-solid:circle-question'
                            "
                            class="text-base"
                        ></iconify-icon>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-white">
                            {{ title }}
                        </h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-zinc-300">
                            {{ message }}
                        </p>
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        :disabled="processing"
                        class="rounded-lg border border-zinc-700 px-3 py-1.5 text-xs font-semibold text-zinc-300 transition hover:bg-zinc-800 disabled:opacity-50"
                        @click="emit('cancel')"
                    >
                        {{ cancelLabel || t('layers.cancel') }}
                    </button>
                    <button
                        type="button"
                        :disabled="processing"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-semibold text-white transition active:scale-[0.98] disabled:opacity-50"
                        :class="[
                            {
                                'bg-rose-600 hover:bg-rose-500': variant === 'danger',
                                'bg-amber-600 hover:bg-amber-500': variant === 'warning',
                                'bg-emerald-600 hover:bg-emerald-500': variant === 'primary',
                            },
                        ]"
                        @click="emit('confirm')"
                    >
                        <iconify-icon
                            v-if="processing"
                            icon="fa7-solid:spinner"
                            class="animate-spin text-xs"
                        ></iconify-icon>
                        {{ confirmLabel || t('layers.confirmAction') }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
