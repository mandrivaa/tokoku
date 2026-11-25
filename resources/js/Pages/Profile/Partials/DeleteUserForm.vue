<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section>
        <header>
            <h2 class="h5 fw-bold mb-1">
                Hapus Akun
            </h2>

            <p class="text-soft mb-3">
                Akun dan seluruh data terkait akan dihapus permanen. Pastikan
                Anda sudah menyimpan informasi yang masih diperlukan.
            </p>
        </header>

        <DangerButton @click="confirmUserDeletion">
            <i class="bi bi-trash3 me-2" aria-hidden="true"></i>
            Hapus akun
        </DangerButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-4 p-md-5">
                <h2 class="h5 fw-bold mb-2">
                    Yakin ingin menghapus akun?
                </h2>

                <p class="text-soft mb-0">
                    Tindakan ini tidak dapat dibatalkan. Masukkan kata sandi
                    untuk mengonfirmasi penghapusan akun.
                </p>

                <div class="mt-4">
                    <InputLabel
                        for="password"
                        value="Kata sandi"
                        icon="bi-lock"
                        class="visually-hidden"
                    />

                    <TextInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="mt-1"
                        :invalid="Boolean(form.errors.password)"
                        placeholder="Masukkan kata sandi"
                        @keyup.enter="deleteUser"
                    />

                    <InputError :message="form.errors.password" />
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <SecondaryButton @click="closeModal">
                        <i class="bi bi-x-lg me-2" aria-hidden="true"></i>
                        Batal
                    </SecondaryButton>

                    <DangerButton
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        <i class="bi bi-trash3 me-2" aria-hidden="true"></i>
                        Hapus akun
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
