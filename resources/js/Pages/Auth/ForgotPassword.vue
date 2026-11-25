<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Kata Sandi" />

        <div class="text-soft mb-4">
            Masukkan alamat email akun Anda. Kami akan mengirim tautan untuk
            membuat kata sandi baru.
        </div>

        <div
            v-if="status"
            class="alert alert-success py-2"
        >
            {{ status }}
        </div>

        <form class="d-grid gap-3" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Alamat email" icon="bi-envelope" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1"
                    :invalid="Boolean(form.errors.email)"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError :message="form.errors.email" />
            </div>

            <div class="d-flex justify-content-end">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Kirim tautan atur ulang
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
