<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CreditCard } from '@lucide/vue';
import { nextTick, ref } from 'vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const loginMode = ref('password');
const rfidUid = ref('');
const rfidPin = ref('');
const rfidStage = ref('scan');
const rfidForm = useForm({ rfid_uid: '', pin: '' });
const rfidInput = ref(null);

const switchMode = async (mode) => {
    loginMode.value = mode;
    if (mode === 'rfid') {
        await nextTick();
        rfidInput.value?.focus();
    }
};

const submitRfid = () => {
    rfidForm.rfid_uid = rfidUid.value.trim();
    rfidForm.pin = rfidPin.value;
    rfidForm.post(route('login.rfid'), {
        onFinish: () => rfidForm.reset('pin'),
    });
};

const acceptRfidScan = () => {
    if (rfidUid.value.trim()) {
        rfidStage.value = 'pin';
        nextTick(() => document.getElementById('rfid-pin')?.focus());
    }
};

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk | TOKOKU" />

        <main class="tokoku-auth">
            <section class="auth-shell">
                <aside class="auth-visual">
                    <div class="brand">
                        <div class="brand-icon">T</div>
                        <span>TOKOKU</span>
                    </div>

                    <div class="visual-content">
                        <span class="eyebrow">RETAIL MANAGEMENT SYSTEM</span>
                        <h2>Kelola tokomu.<br>Majukan bisnismu.</h2>
                        <p>
                            Solusi pintar untuk mengelola produk,
                            stok, pelanggan, transaksi, dan laporan
                            penjualan dalam satu dashboard.
                        </p>

                        <div class="features">
                            <div class="feature">
                                <span>✓</span>
                                <p>Manajemen inventaris lebih mudah</p>
                            </div>
                            <div class="feature">
                                <span>✓</span>
                                <p>Transaksi cepat dan praktis</p>
                            </div>
                            <div class="feature">
                                <span>✓</span>
                                <p>Laporan penjualan terintegrasi</p>
                            </div>
                        </div>
                    </div>

                    <div class="visual-footer">
                        TOKOKU · Retail Intelligence
                    </div>

                    <div class="circle circle-one"></div>
                    <div class="circle circle-two"></div>
                </aside>

                <section class="auth-content">
                    <div class="mobile-brand">
                        <div class="brand-icon">T</div>
                        <span>TOKOKU</span>
                    </div>

                    <div class="form-heading">
                        <span class="eyebrow">WELCOME BACK</span>
                        <h1>Selamat datang!</h1>
                        <p>Masuk untuk melanjutkan ke dashboard TOKOKU.</p>
                    </div>

                    <div v-if="status" class="status-message">
                        {{ status }}
                    </div>

                    <div class="mb-3 d-flex gap-2">
                        <button type="button" class="btn-tokoku" :class="loginMode === 'password' ? 'primary' : 'secondary'" @click="switchMode('password')">Login dengan Password</button>
                        <button type="button" class="btn-tokoku" :class="loginMode === 'rfid' ? 'primary' : 'secondary'" @click="switchMode('rfid')">
                            <CreditCard :size="18" :stroke-width="1.8" />
                            Login dengan Kartu RFID
                        </button>
                    </div>

                    <form v-if="loginMode === 'password'" @submit.prevent="submit" class="auth-form">
                        <div class="form-group">
                            <FormLabel for-id="email" icon="bi-envelope">Alamat Email</FormLabel>
                            <div class="input-box">
                                <span class="input-icon">✉</span>
                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    placeholder="nama@email.com"
                                    required
                                    autofocus
                                    autocomplete="username"
                                />
                            </div>
                            <small v-if="form.errors.email" class="error">
                                {{ form.errors.email }}
                            </small>
                        </div>

                        <div class="form-group">
                            <FormLabel for-id="password" icon="bi-lock">Password</FormLabel>
                            <div class="input-box">
                                <span class="input-icon">♙</span>
                                <input
                                    id="password"
                                    v-model="form.password"
                                    type="password"
                                    placeholder="Masukkan password"
                                    required
                                    autocomplete="current-password"
                                />
                            </div>
                            <small v-if="form.errors.password" class="error">
                                {{ form.errors.password }}
                            </small>
                        </div>

                        <div class="form-options">
                            <label class="remember">
                                <input v-model="form.remember" type="checkbox" />
                                <span><i class="bi bi-check2-square" aria-hidden="true"></i> Ingat saya</span>
                            </label>

                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="auth-link"
                            >
                                Lupa password?
                            </Link>
                        </div>

                        <button
                            type="submit"
                            class="submit-button"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Memproses...' : 'Masuk ke TOKOKU' }}
                            <span>→</span>
                        </button>
                    </form>

                    <form v-if="loginMode === 'rfid'" @submit.prevent="submitRfid" class="auth-form">
                        <div v-if="rfidStage === 'scan'" class="form-group">
                            <FormLabel for-id="rfid-login">Tempelkan kartu RFID Anda</FormLabel>
                            <input
                                id="rfid-login"
                                ref="rfidInput"
                                v-model="rfidUid"
                                type="password"
                                class="form-control"
                                autocomplete="off"
                                aria-label="UID kartu RFID"
                                @keydown.enter.prevent="acceptRfidScan"
                            />
                            <small class="text-muted">UID lengkap terbaca otomatis setelah kartu ditempelkan.</small>
                        </div>
                        <div v-else class="form-group">
                            <FormLabel for-id="rfid-pin">Masukkan PIN 4-6 digit</FormLabel>
                            <input
                                id="rfid-pin"
                                v-model="rfidPin"
                                type="password"
                                inputmode="numeric"
                                minlength="4"
                                maxlength="6"
                                pattern="[0-9]{4,6}"
                                class="form-control"
                                required
                            />
                            <small v-if="rfidForm.errors.rfid_uid" class="error">{{ rfidForm.errors.rfid_uid }}</small>
                            <button type="submit" class="submit-button mt-3" :disabled="rfidForm.processing">
                                {{ rfidForm.processing ? 'Memverifikasi...' : 'Masuk dengan RFID' }}
                            </button>
                            <button type="button" class="auth-link mt-2" @click="rfidStage = 'scan'; rfidUid = ''; rfidPin = ''">Scan ulang kartu</button>
                        </div>
                    </form>

                    <div class="divider">
                        <span></span>
                        <small>ATAU</small>
                        <span></span>
                    </div>

                    <p class="register-text">
                        Belum punya akun?
                        <Link :href="route('register')" class="auth-link">
                            Daftar sekarang
                        </Link>
                    </p>

                    <p class="copyright">
                        © 2026 TOKOKU. All rights reserved.
                    </p>
                </section>
            </section>
        </main>
    </GuestLayout>
</template>

<style scoped>
.tokoku-auth,
.tokoku-auth * {
    box-sizing: border-box;
}

.tokoku-auth {
    --primary: var(--tokoku-primary);
    --primary-dark: #304fc4;
    --navy: #252F40;
    --text: #252F40;
    --muted: #788397;

    position: fixed;
    inset: 0;
    z-index: 9999;
    min-height: 100vh;
    width: 100%;

    display: grid;
    place-items: center;
    padding: 30px;
    overflow-y: auto;

    background: #F1F4FC;
    color: var(--text);
    font-family: Inter, Arial, sans-serif;
}

.auth-shell {
    width: min(100%, 1050px);
    min-height: 620px;

    display: grid;
    grid-template-columns: 1fr 1fr;

    background: white;
    border: 1px solid #e8edf6;
    border-radius: 24px;
    overflow: hidden;

    box-shadow: 0 25px 70px rgba(30, 48, 100, .12);
}

.auth-visual {
    position: relative;
    isolation: isolate;
    overflow: hidden;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    padding: 45px;
    color: white;

    background: linear-gradient(
        145deg,
        #2D3443 0%,
        #39445B 50%,
        #3b5bdb 100%
    );
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;

    font-size: 20px;
    font-weight: 800;
    letter-spacing: 2px;
}

.brand-icon {
    width: 43px;
    height: 43px;

    display: grid;
    place-items: center;

    border-radius: 13px;
    background: rgba(255,255,255,.17);
    border: 1px solid rgba(255,255,255,.3);

    font-size: 23px;
    font-weight: 800;
}

.visual-content {
    position: relative;
    z-index: 2;
    max-width: 390px;
    margin: 55px 0;
}

.eyebrow {
    color: #8295f3;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
}

.auth-visual .eyebrow {
    color: #c4ceff;
}

.visual-content h2 {
    margin: 18px 0;
    font-size: 38px;
    line-height: 1.2;
    letter-spacing: -1px;
}

.visual-content > p {
    color: rgba(255,255,255,.75);
    font-size: 14px;
    line-height: 1.9;
}

.features {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-top: 35px;
}

.feature {
    display: flex;
    align-items: center;
    gap: 12px;
}

.feature span {
    width: 23px;
    height: 23px;

    display: grid;
    place-items: center;

    border-radius: 50%;
    background: rgba(255,255,255,.18);
    color: white;
    font-size: 12px;
}

.feature p {
    margin: 0;
    color: rgba(255,255,255,.85);
    font-size: 12px;
}

.visual-footer {
    position: relative;
    z-index: 2;
    color: rgba(255,255,255,.5);
    font-size: 11px;
}

.circle {
    position: absolute;
    z-index: -1;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
}

.circle-one {
    width: 400px;
    height: 400px;
    right: -180px;
    top: 100px;

    box-shadow:
        0 0 0 35px rgba(255,255,255,.03),
        0 0 0 75px rgba(255,255,255,.025);
}

.circle-two {
    width: 120px;
    height: 120px;
    right: 50px;
    bottom: 30px;
    background: rgba(255,255,255,.04);
}

.auth-content {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 65px;
}

.mobile-brand {
    display: none;
}

.form-heading {
    margin-bottom: 35px;
}

.form-heading h1 {
    margin: 12px 0 10px;
    color: var(--navy);
    font-size: 34px;
    font-weight: 800;
    letter-spacing: -1px;
}

.form-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
}

.auth-form {
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 9px;
    color: #34415e;
    font-size: 12px;
    font-weight: 700;
}

.input-box {
    height: 52px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 16px;

    background: #f8faff;
    border: 1px solid #e1e7f1;
    border-radius: 11px;
    transition: .2s ease;
}

.input-box:focus-within {
    background: white;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(59,91,219,.10);
}

.input-icon {
    color: #8996ae;
    font-size: 17px;
}

.input-box input {
    width: 100%;
    border: none;
    outline: none;
    background: transparent;
    color: var(--text);
    font-size: 13px;
}

.input-box input::placeholder {
    color: #aab4c5;
}

.error {
    display: block;
    margin-top: 7px;
    color: #dc4242;
    font-size: 11px;
}

.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: -5px;
}

.remember {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #69758b;
    font-size: 12px;
    cursor: pointer;
}

.remember input {
    width: 15px;
    height: 15px;
    accent-color: var(--primary);
}

.auth-link {
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.auth-link:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

.submit-button {
    width: 100%;
    min-height: 52px;

    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;

    margin-top: 5px;
    padding: 0 20px;

    border: none;
    border-radius: 11px;

    background: linear-gradient(100deg, var(--primary), var(--primary-dark));
    box-shadow: 0 8px 20px rgba(59,91,219,.23);

    color: white;
    font-size: 13px;
    font-weight: 750;

    cursor: pointer;
    transition: .2s ease;
}

.submit-button:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 12px 25px rgba(59,91,219,.30);
}

.submit-button:disabled {
    opacity: .6;
    cursor: wait;
}

.submit-button span {
    font-size: 18px;
}

.divider {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 30px 0 20px;
}

.divider span {
    flex: 1;
    height: 1px;
    background: #e8edf5;
}

.divider small {
    color: #a1aabd;
    font-size: 10px;
}

.register-text {
    margin: 0;
    color: #7b879d;
    text-align: center;
    font-size: 12px;
}

.copyright {
    margin: 35px 0 0;
    color: #a5adbc;
    text-align: center;
    font-size: 10px;
}

.status-message {
    margin-bottom: 20px;
    padding: 12px;
    border-radius: 9px;
    background: #effbf4;
    color: #20784a;
    font-size: 12px;
}

@media (max-width: 760px) {
    .tokoku-auth {
        padding: 15px;
    }

    .auth-shell {
        width: 100%;
        max-width: 460px;
        min-height: auto;
        display: block;
        border-radius: 20px;
    }

    .auth-visual {
        display: none;
    }

    .auth-content {
        padding: 35px 27px;
    }

    .mobile-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 35px;
        color: var(--navy);
        font-size: 19px;
        font-weight: 800;
        letter-spacing: 1.5px;
    }

    .mobile-brand .brand-icon {
        background: var(--primary);
        color: white;
    }

    .form-heading h1 {
        font-size: 29px;
    }
}

@media (max-width: 380px) {
    .auth-content {
        padding: 28px 20px;
    }
}
</style>