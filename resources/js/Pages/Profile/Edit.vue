<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CreditCard, Trash2 } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    rfid: { type: Object, default: () => ({}) },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
const rfidUid = ref('');
const rfidInput = ref(null);
const rfidForm = useForm({ rfid_uid: '', pin: '', remove_rfid: false });

const saveRfid = () => {
    rfidForm.rfid_uid = rfidUid.value.trim();
    rfidForm.put(route('profile.rfid.update'));
};

const removeRfid = () => {
    rfidForm.remove_rfid = true;
    rfidForm.put(route('profile.rfid.update'), { onSuccess: () => rfidForm.reset() });
};
</script>

<template>
    <Head title="Profil" />

    <AuthenticatedLayout>
        <div class="profile-page">
            <header class="profile-page-heading">
                <span>AKUN</span>
                <h2>Pengaturan Profil</h2>
                <p>Kelola informasi, keamanan, dan foto profil akun Anda.</p>
            </header>

            <div class="profile-page-sections">
                <section v-if="isAdmin" class="section-card profile-page-card">
                    <div class="profile-form-section">
                        <h3><CreditCard :size="19" :stroke-width="1.8" /> Kartu RFID Administrator</h3>
                        <p class="text-soft">
                            {{ props.rfid.masked_uid ? `Kartu terdaftar: ${props.rfid.masked_uid}` : 'Belum ada kartu RFID terdaftar.' }}
                        </p>
                        <form @submit.prevent="saveRfid" class="row g-3">
                            <div class="col-12 col-lg-6">
                                <label for="rfid-uid" class="form-label">UID Kartu</label>
                                <input
                                    id="rfid-uid"
                                    ref="rfidInput"
                                    v-model="rfidUid"
                                    type="text"
                                    class="form-control"
                                    placeholder="Tempelkan kartu, lalu tekan Enter"
                                    @keydown.enter.prevent="saveRfid"
                                    autocomplete="off"
                                />
                            </div>
                            <div class="col-12 col-lg-3">
                                <label for="rfid-pin" class="form-label">PIN 4-6 digit</label>
                                <input id="rfid-pin" v-model="rfidForm.pin" type="password" inputmode="numeric" minlength="4" maxlength="6" pattern="[0-9]{4,6}" class="form-control" />
                            </div>
                            <div class="col-12 col-lg-3 d-flex align-items-end gap-2">
                                <button type="submit" class="btn-tokoku primary w-100" :disabled="rfidForm.processing">Simpan Kartu</button>
                            </div>
                        </form>
                        <button v-if="props.rfid.masked_uid" type="button" class="btn-tokoku danger mt-3" @click="removeRfid">
                            <Trash2 :size="17" :stroke-width="1.8" />
                            Hapus/Ganti Kartu
                        </button>
                    </div>
                </section>
                <section class="section-card profile-page-card">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="profile-form-section"
                    />
                </section>

                <section class="section-card profile-page-card">
                    <UpdatePasswordForm class="profile-form-section" />
                </section>

                <section class="section-card profile-page-card">
                    <DeleteUserForm class="profile-form-section" />
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
