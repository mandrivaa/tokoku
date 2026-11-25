<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi Email" />

        <div class="text-soft mb-4">
            Sebelum menggunakan aplikasi, verifikasi alamat email melalui
            tautan yang telah kami kirim. Jika belum menerima email, kirim ulang
            tautan verifikasi.
        </div>

        <div
            class="alert alert-success py-2"
            v-if="verificationLinkSent"
        >
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </div>

        <form @submit.prevent="submit">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Kirim ulang tautan verifikasi
                </PrimaryButton>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="btn btn-link btn-sm"
                >
                    Keluar
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
