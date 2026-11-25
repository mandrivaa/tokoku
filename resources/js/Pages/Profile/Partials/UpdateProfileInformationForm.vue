<script setup>
import ProfileAvatar from '@/Components/ProfileAvatar.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const photoInput = ref(null);
const photoPreviewUrl = ref('');

const form = useForm({
    name: user.value.name,
    email: user.value.email,
    profile_photo: null,
});

const profilePhotoUrl = computed(() =>
    photoPreviewUrl.value || user.value.profile_photo_url || '',
);

const clearPhotoPreview = () => {
    if (photoPreviewUrl.value) {
        URL.revokeObjectURL(photoPreviewUrl.value);
        photoPreviewUrl.value = '';
    }
};

const selectProfilePhoto = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    clearPhotoPreview();
    form.profile_photo = file;
    photoPreviewUrl.value = URL.createObjectURL(file);
};

const resetProfilePhoto = () => {
    form.profile_photo = null;
    clearPhotoPreview();

    if (photoInput.value) {
        photoInput.value.value = '';
    }
};

const submit = () => {
    const options = {
        onSuccess: resetProfilePhoto,
    };

    if (!form.profile_photo) {
        form.patch(route('profile.update'), options);
        return;
    }

    form.transform((data) => ({ ...data, _method: 'patch' })).post(route('profile.update'), {
        ...options,
        forceFormData: true,
        onFinish: () => form.transform((data) => data),
    });
};

onBeforeUnmount(clearPhotoPreview);
</script>

<template>
    <section>
        <header>
            <h2 class="h5 fw-bold mb-1">
                Informasi Profil
            </h2>

            <p class="text-soft mb-0">
                Perbarui foto, nama, dan alamat email akun Anda.
            </p>
        </header>

        <form
            @submit.prevent="submit"
            class="profile-form-grid mt-4"
        >
            <div class="profile-photo-editor">
                <ProfileAvatar :src="profilePhotoUrl" :name="user.name" size="profile" />
                <div class="profile-photo-copy">
                    <h3>Foto profil</h3>
                    <p>Gunakan gambar JPG, PNG, atau WEBP hingga 2 MB.</p>
                    <div class="profile-photo-actions">
                        <label class="btn-tokoku secondary profile-photo-button">
                            <i class="bi bi-camera" aria-hidden="true"></i>
                            Pilih gambar
                            <input
                                id="profile-photo"
                                ref="photoInput"
                                class="profile-photo-input"
                                :class="{ 'is-invalid': form.errors.profile_photo }"
                                type="file"
                                :aria-invalid="form.errors.profile_photo ? 'true' : undefined"
                                accept="image/jpeg,image/png,image/webp"
                                @change="selectProfilePhoto"
                            />
                        </label>
                        <button
                            v-if="form.profile_photo"
                            type="button"
                            class="btn-tokoku outline profile-photo-button"
                            @click="resetProfilePhoto"
                        >
                            Batal
                        </button>
                    </div>
                    <small v-if="form.profile_photo" class="profile-photo-filename">
                        {{ form.profile_photo.name }}
                    </small>
                    <InputError :message="form.errors.profile_photo" />
                </div>
            </div>

            <div>
                <InputLabel for="name" value="Nama" icon="bi-person" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1"
                    :invalid="Boolean(form.errors.name)"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Alamat email" icon="bi-envelope" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1"
                    :invalid="Boolean(form.errors.email)"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="text-soft mb-2">
                    Alamat email Anda belum diverifikasi.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="btn btn-link btn-sm p-0 align-baseline"
                    >
                        Kirim ulang email verifikasi.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="alert alert-success py-2 mt-2 mb-0"
                >
                    Tautan verifikasi baru telah dikirim ke alamat email Anda.
                </div>
            </div>

            <div class="d-flex align-items-center gap-3 flex-wrap mt-2">
                <PrimaryButton :disabled="form.processing">
                    <i class="bi bi-check2-circle me-2" aria-hidden="true"></i>
                    {{ form.processing ? 'Menyimpan...' : 'Simpan profil' }}
                </PrimaryButton>

                <p v-if="form.recentlySuccessful" class="text-soft small mb-0">
                    Profil berhasil disimpan.
                </p>
            </div>
        </form>
    </section>
</template>
