<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Trash2 } from '@lucide/vue';

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    itemName: {
        type: String,
        default: '',
    },
    itemType: {
        type: String,
        default: 'data',
    },
    processing: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['close', 'confirm']);
</script>

<template>
    <Modal :show="show" max-width="md" :closeable="!processing" @close="$emit('close')">
        <div class="p-4 p-md-5">
            <div class="d-flex align-items-start gap-3">
                <div class="delete-confirmation-icon" aria-hidden="true">
                    <Trash2 :size="19" :stroke-width="1.8" />
                </div>
                <div>
                    <h2 class="h5 fw-bold mb-2">Konfirmasi Penghapusan</h2>
                    <p class="text-soft mb-0">
                        Apakah Anda yakin ingin menghapus {{ itemType }}
                        <strong class="text-dark">{{ itemName }}</strong>?
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <SecondaryButton type="button" :disabled="processing" @click="$emit('close')">
                    Batal
                </SecondaryButton>
                <DangerButton type="button" :disabled="processing" @click="$emit('confirm')">
                    <Trash2 :size="17" :stroke-width="1.8" aria-hidden="true" />
                    {{ processing ? 'Menghapus...' : 'Hapus' }}
                </DangerButton>
            </div>
        </div>
    </Modal>
</template>

<style scoped>
.delete-confirmation-icon {
    display: grid;
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
    place-items: center;
    border-radius: 14px;
    background: rgba(239, 68, 68, 0.12);
    color: var(--tokoku-danger);
    font-size: 1.15rem;
}
</style>
