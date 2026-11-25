<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useReducedMotion } from '@vueuse/motion';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);
const reducedMotion = useReducedMotion();
const dialog = ref();
const showSlot = ref(props.show);

watch(
    () => props.show,
    (show) => {
        if (show) {
            document.body.style.overflow = 'hidden';
            showSlot.value = true;

            if (!dialog.value?.open) {
                dialog.value?.showModal();
            }
        } else {
            document.body.style.overflow = '';

            setTimeout(() => {
                if (props.show) return;

                if (dialog.value?.open) {
                    dialog.value.close();
                }
                showSlot.value = false;
            }, 200);
        }
    },
);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

const closeOnEscape = (e) => {
    if (e.key === 'Escape') {
        e.preventDefault();

        if (props.show) {
            close();
        }
    }
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);

    document.body.style.overflow = '';
});

const maxWidthClass = computed(() => `app-modal-content--${props.maxWidth}`);
</script>

<template>
    <dialog
        class="app-modal-dialog"
        ref="dialog"
        @click.self="close"
    >
        <div class="app-modal-viewport" scroll-region>
            <Transition name="app-modal-fade">
                <div v-show="show" class="app-modal-backdrop" @click="close"></div>
            </Transition>

            <Transition name="app-modal-panel">
                <div
                    v-motion
                    v-show="show"
                    :initial="reducedMotion ? { opacity: 1 } : { opacity: 0, y: 8, scale: 0.98 }"
                    :enter="reducedMotion ? { opacity: 1 } : { opacity: 1, y: 0, scale: 1, transition: { duration: 180 } }"
                    class="app-modal-content"
                    :class="maxWidthClass"
                >
                    <slot v-if="showSlot" />
                </div>
            </Transition>
        </div>
    </dialog>
</template>

<style>
.app-modal-dialog {
    position: fixed;
    inset: 0;
    z-index: 50;
    width: 100vw;
    height: 100vh;
    max-width: none;
    max-height: none;
    margin: 0;
    padding: 0;
    overflow: visible;
    border: 0;
    background: transparent;
    color: inherit;
}

.app-modal-dialog::backdrop {
    background: transparent;
}

.app-modal-viewport {
    position: fixed;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow-y: auto;
    padding: 1.5rem;
}

.app-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.56);
    backdrop-filter: blur(2px);
}

.app-modal-content {
    position: relative;
    z-index: 1;
    width: 100%;
    max-height: calc(100vh - 3rem);
    margin: auto;
    overflow-y: auto;
    border-radius: var(--tokoku-radius, 16px);
    background: var(--tokoku-surface, #fff);
    color: var(--tokoku-text, #1f2937);
    box-shadow: 0 24px 64px rgba(15, 23, 42, 0.24);
}

.app-modal-content--sm {
    max-width: 24rem;
}

.app-modal-content--md {
    max-width: 28rem;
}

.app-modal-content--lg {
    max-width: 32rem;
}

.app-modal-content--xl {
    max-width: 36rem;
}

.app-modal-content--2xl {
    max-width: 42rem;
}

.app-modal-fade-enter-active,
.app-modal-fade-leave-active {
    transition: opacity 180ms ease;
}

.app-modal-fade-enter-from,
.app-modal-fade-leave-to {
    opacity: 0;
}

.app-modal-panel-enter-active,
.app-modal-panel-leave-active {
    transition: opacity 180ms ease, transform 180ms ease;
}

.app-modal-panel-enter-from,
.app-modal-panel-leave-to {
    transform: translateY(8px) scale(0.98);
    opacity: 0;
}

@media (max-width: 575.98px) {
    .app-modal-viewport {
        padding: 1rem;
    }

    .app-modal-content {
        max-height: calc(100vh - 2rem);
    }
}

@media (prefers-reduced-motion: reduce) {
    .app-modal-fade-enter-active,
    .app-modal-fade-leave-active,
    .app-modal-panel-enter-active,
    .app-modal-panel-leave-active {
        transition-duration: 0.01ms;
    }
}
</style>
