<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Atur Ulang Kata Sandi" />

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

            <div>
                <InputLabel for="password" value="Kata sandi" icon="bi-lock" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1"
                    :invalid="Boolean(form.errors.password)"
                    v-model="form.password"
                    required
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
                    type="password"
                    class="mt-1"
                    :invalid="Boolean(form.errors.password_confirmation)"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                />

                <InputError :message="form.errors.password_confirmation" />
            </div>

            <div class="d-flex justify-content-end">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Simpan kata sandi baru
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
