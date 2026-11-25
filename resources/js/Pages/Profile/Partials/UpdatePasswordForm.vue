<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="h5 fw-bold mb-1">
                Keamanan Akun
            </h2>

            <p class="text-soft mb-0">
                Gunakan kata sandi yang kuat untuk menjaga keamanan akun Anda.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="profile-form-grid mt-4">
            <div>
                <InputLabel for="current_password" value="Kata sandi saat ini" icon="bi-lock" />

                <TextInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    class="mt-1"
                    :invalid="Boolean(form.errors.current_password)"
                    autocomplete="current-password"
                />

                <InputError
                    :message="form.errors.current_password"
                />
            </div>

            <div>
                <InputLabel for="password" value="Kata sandi baru" icon="bi-key" />

                <TextInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    class="mt-1"
                    :invalid="Boolean(form.errors.password)"
                    autocomplete="new-password"
                />

                <InputError :message="form.errors.password" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Konfirmasi kata sandi"
                    icon="bi-shield-lock"
                />

                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    class="mt-1"
                    :invalid="Boolean(form.errors.password_confirmation)"
                    autocomplete="new-password"
                />

                <InputError
                    :message="form.errors.password_confirmation"
                />
            </div>

            <div class="d-flex align-items-center gap-3 flex-wrap mt-2">
                <PrimaryButton :disabled="form.processing">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    {{ form.processing ? 'Menyimpan...' : 'Simpan kata sandi' }}
                </PrimaryButton>

                <p v-if="form.recentlySuccessful" class="text-soft small mb-0">
                    Perubahan tersimpan.
                </p>
            </div>
        </form>
    </section>
</template>
